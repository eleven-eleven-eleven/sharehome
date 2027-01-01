<?php

namespace App\Services\Resident;

use App\Models\Resident;
use App\Models\ResidentImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ResidentService
{
    /**
     * 現住民（退去日が空の住民）の一覧取得（階数フィルタ・ハウス絞り込み）
     * $floor: 部屋番号の百の位（3桁目）で判断する階数。例）106→1階、205→2階
     * $houseId: nullの場合は該当なし（house_id IS NULLの行のみ）になる想定で、常に絞り込みを適用する
     */
    public function getList(?int $floor = null, ?int $houseId = null)
    {
        return Resident::query()
            ->with('user')
            ->where('house_id', $houseId)
            ->whereNull('moved_out_at')
            //moved_out_at IS NULL
            //when()：条件付きでクエリ組み立て処理を実行するか決める分岐
            ->when($floor !== null, fn ($q) => $q->whereBetween('room_number', [$floor * 100, $floor * 100 + 99]))
            ->get();
    }

    /**
     * 現住民の部屋番号から、存在する階数の一覧を取得する（絞り込みUI用）
     */
    public function getFloors(?int $houseId = null)
    {
        return Resident::where('house_id', $houseId)
            ->whereNull('moved_out_at')
            ->whereNotNull('room_number')
            ->get()
            ->map(fn ($resident) => intdiv($resident->room_number, 100))
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * アカウント登録直後の、名前だけが入ったプロフィールを作成する（残りは本人が編集画面で入力する）
     */
    public function createForUser(User $user): Resident
    {
        return Resident::create([
            'user_id' => $user->id,
            'house_id' => $user->house_id,
            'name' => $user->name,
            'likes' => '',
            'cant_eat' => '',
            'bio' => '',
            'image_path' => '',
        ]);
    }

    /**
     * 新規登録
     * 引数の?はNULL許容という意味
     * UploadedFileはユーザーがアップロードしたファイルに限定する型指定
     * $photosはユーザーがアップロードしたファイルが複数枚格納されたリストが変数化しているから型指定はarrayにしている
     * $data には呼び出し側で user_id / house_id を含めて渡す
     */
    public function create(array $data, ?UploadedFile $image, array $photos = []): Resident
    {
        $imagePath = $image ? $image->store('admin.residents', 'public') : null;
      //$imagePath = 条件 ? 真のときの値 :　偽のときの値
      //store():第一引数は保存先ディレクトリ　第二引数はディスク名
      //アップロード後のがいるはサーバの一次領域/tmpに置かれる。それをディスクへ移動する関数がstore()

      //...$date：スプレッド演算子。$dataの中身を展開する。

        $resident = Resident::create([
            ...$data,
            'image_path' => $imagePath,
        ]);

        $this->storePhotos($resident, $photos);

        return $resident;
    }

    /**
     * 更新
     * アイコン写真は既存のものがあれば消える仕様。ただ追加写真はただ増えていく。
     */
    public function update(Resident $resident, array $data, ?UploadedFile $image, array $photos = []): Resident
    {
        $imagePath = $resident->image_path;

        if ($image) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $image->store('residents', 'public');
        }

        $resident->update([
            ...$data,
            'image_path' => $imagePath,
        ]);

        $this->storePhotos($resident, $photos);

        return $resident;
    }

    /**
     * 削除
     */
    public function delete(Resident $resident): void
    {
        $imagePaths = $this->imagePaths(collect([$resident]));
        $resident->delete();
        Storage::disk('public')->delete($imagePaths);
    }

    /**
     * 本人によるアカウント削除。住民データはDBの設定（cascade）でアカウントと一緒に消える
     */
    public function deleteAccount(User $user): void
    {
        $imagePaths = $this->imagePaths(Resident::where('user_id', $user->id)->get());
        $user->delete();
        Storage::disk('public')->delete($imagePaths);
    }

    /**
     * 管理者による削除（削除した人数を返す）。住民データと一緒にログインアカウントも削除する
     * $houseIdで絞り込み、他のハウスの住民IDが送られてきても削除しない
     */
    public function deleteMany(array $residentIds, int $houseId): int
    {
        $residents = Resident::where('house_id', $houseId)->whereIn('id', $residentIds)->get();
        $imagePaths = $this->imagePaths($residents);

        //transaction()：途中で失敗したら全員分の削除を取り消す
        DB::transaction(function () use ($residents) {
            $residents->each->delete();
            //管理ユーザーのアカウントは、管理画面に入れなくなるのを防ぐため削除しない
            User::whereIn('id', $residents->pluck('user_id')->filter())->where('role', '!=', 'admin')->delete();
        });

        //画像ファイルは取り消しができないため、DBの削除が確定してから消す
        Storage::disk('public')->delete($imagePaths);

        return $residents->count();
    }

    /**
     * アイコンと追加写真の保存先の一覧。DBのデータを消すと分からなくなるため、削除の前に呼び出して控えておく
     */
    private function imagePaths(Collection $residents): array
    {
        return $residents->pluck('image_path')
            ->concat(ResidentImage::whereIn('resident_id', $residents->pluck('id'))->pluck('image_path'))
            ->filter()
            ->all();
    }

    /**
     * 追加写真の保存（store/updateで共通）
     */
    private function storePhotos(Resident $resident, array $photos): void
    {
        foreach ($photos as $photo) {
            $path = $photo->store('resident_photos', 'public');
            $resident->images()->create(['image_path' => $path]);
        }
    }
}