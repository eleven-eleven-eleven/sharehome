<?php

namespace App\Services\Workspace;

use App\Models\House;
use App\Models\HouseDocument;
use App\Models\HouseRule;
use App\Models\Remind;
use App\Models\Resident;
use App\Models\ResidentImage;
use App\Models\Schedule;
use App\Models\User;
use App\Services\HouseDocument\HouseDocumentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

//ワークスペース（＝ハウス）の作成処理を切り分けたサービスクラス
class WorkspaceService
{
    /**
     * 招待コードを再発行し、有効期限も発行時点から数え直す（古いコードでは登録できなくなる。登録済みの住民には影響しない）
     */
    public function reissueInviteCode(House $house): void
    {
        $house->update([
            'invite_code' => House::generateInviteCode(),
            'invite_code_expires_at' => now()->addDays(House::INVITE_CODE_VALID_DAYS),
        ]);
    }

    /**
     * LINE通知の設定を保存する
     * グループIDが空なら設定を解除し、トークンだけが空なら保存済みのトークンを使い続ける
     */
    public function updateLineSettings(House $house, ?string $token, ?string $groupId): void
    {
        $house->update([
            'line_group_id' => $groupId,
            'line_channel_access_token' => $groupId ? ($token ?: $house->line_channel_access_token) : null,
        ]);
    }

    /**
     * ハウス名を変更する
     */
    public function rename(House $house, string $name): void
    {
        $house->update(['name' => $name]);
    }

    /**
     * ハウスを、所属するアカウント（管理者を含む）・住民・リマインド・予定・ルール・資料ごと削除する
     * 所属ハウスが空の全体管理者と、他にも自分が作成したハウスを持つ管理者のアカウントは削除しない
     */
    public function delete(House $house): void
    {
        $residents = Resident::where('house_id', $house->id)->get(['id', 'image_path']);

        //画像の保存先は、DBのデータを消すと分からなくなるため先に控えておく
        $imagePaths = $residents->pluck('image_path')
            ->concat(ResidentImage::whereIn('resident_id', $residents->pluck('id'))->pluck('image_path'))
            ->concat(Remind::where('house_id', $house->id)->pluck('image_path'))
            ->filter()
            ->all();
        $documentPaths = HouseDocument::where('house_id', $house->id)->pluck('file_path')->all();

        //housesを参照しているデータを先に消してから、最後にハウス本体を消す
        DB::transaction(function () use ($house) {
            $this->moveOwnersToAnotherHouse($house);

            foreach ([Resident::class, Remind::class, Schedule::class, HouseRule::class, HouseDocument::class, User::class] as $model) {
                $model::where('house_id', $house->id)->delete();
            }
            $house->delete();
        });

        //画像ファイルは取り消しができないため、DBの削除が確定してから消す
        Storage::disk('public')->delete($imagePaths);
        Storage::disk(HouseDocumentService::DISK)->delete($documentPaths);
    }

    /**
     * ハウスを作成する
     * $owner: 登録済みの管理者。nullの場合は、そのハウスを管理する管理ユーザーも同時に作成する
     */
    public function create(array $data, ?User $owner = null): House
    {
        //transaction()：片方だけ作成された状態にならないようにする
        return DB::transaction(function () use ($data, $owner) {
            $house = House::create([
                'name' => $data['workspace_name'],
                //デモアカウントで作ったハウスは、デモと同じ期限で削除する
                'demo_expires_at' => $owner?->house?->demo_expires_at,
            ]);

            $owner ??= User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'admin',
                'house_id' => $house->id,
            ]);
            $house->owner()->associate($owner)->save();

            return $house;
        });
    }

    /**
     * 削除するハウスに所属する管理者のうち、他にも自分が作成したハウスを持つ人の所属先を移す
     * （所属先を空にすると全ハウスを管理できる状態になるため、必ず別のハウスを入れる）
     */
    private function moveOwnersToAnotherHouse(House $house): void
    {
        foreach (User::where('house_id', $house->id)->where('role', 'admin')->get() as $admin) {
            $nextHouseId = House::where('owner_id', $admin->id)->whereKeyNot($house->id)->orderBy('id')->value('id');

            if ($nextHouseId) {
                $admin->update(['house_id' => $nextHouseId]);
            }
        }
    }
}
