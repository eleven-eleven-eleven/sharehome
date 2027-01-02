<?php

namespace App\Services\Remind;

use App\Models\Remind;
use App\Models\User;
use App\Services\Line\LineNotifyService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

//リマインドに対するCRUD処理を切り分けたサービスクラス
//配置場所: app/Services/Remind/RemindService.php
class RemindService
{
    //LineNotifyServiceもコンストラクタDIで受け取る
    //元コードの「new LineNotifyService()」を直接書く方式だと
    //RemindServiceがLineNotifyServiceの生成方法を知ってしまい密結合になる
    //DIにしておくとテスト時にモックへ差し替えられる
    public function __construct(
        private LineNotifyService $lineNotifyService
    ) {}

    //一覧取得(remind_dateの昇順)。新着5件ずつページング表示する
    //$keyword: タイトル or コメントとの部分一致検索
    //$houseId: 絞り込み対象のハウス。常に適用する
    public function getList(?string $category = null, ?string $keyword = null, ?int $houseId = null)
    {
        return Remind::query()
            ->where('house_id', $houseId)
            ->when($category, fn($q) => $q->where('category', $category))
            ->when($keyword, fn($q) => $q->where(function ($q2) use ($keyword) {
                $q2->where('title', 'like', "%{$keyword}%")
                    ->orWhere('comment', 'like', "%{$keyword}%");
            }))
            ->orderBy('remind_date', 'asc')
            ->paginate(5)
            ->withQueryString();
    }

    //指定した月のリマインドを新しい順に取得（ユーザー画面の月別履歴用）
    //$houseId: 絞り込み対象のハウス。常に適用する
    public function getMonthly(Carbon $month, ?string $category, ?int $houseId)
    {
        return Remind::query()
            ->with('replies')
            ->where('house_id', $houseId)
            ->whereBetween('remind_date', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ])
            ->when($category, fn($q) => $q->where('category', $category))
            ->orderByDesc('remind_date')
            ->orderByDesc('id')
            ->get();
    }

    //登録処理
    //$data: バリデーション済みデータ(imageを除いたもの)
    //$image: アップロードされた画像ファイル(なければnull)
    public function create(array $data, ?UploadedFile $image): Remind
    {
        //画像があればstorage/app/public/remindsに保存してパスを取得
        $imagePath = null;
        if ($image) {
            $imagePath = $image->store('reminds', 'public');
        }

        $remind = Remind::create(array_merge($data, [
            'image_path' => $imagePath,
        ]));

        //カテゴリの件数チェック → 5件以上でLINE通知
        $this->notifyIfCategoryFull($remind);

        return $remind;
    }

    //削除処理(画像ファイルも一緒に消す)
    public function delete(Remind $remind): void
    {
        if ($remind->image_path) {
            Storage::disk('public')->delete($remind->image_path);
        }

        $remind->delete();
    }

    //一覧テーブルに実際に存在するカテゴリ一覧を取得（絞り込みの選択肢用）
    public function getCategories(?int $houseId = null)
    {
        return Remind::query()
            ->where('house_id', $houseId)
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }

    //Home画面向け：本人がまだ確認していない新着リマインドを新しい順に取得
    //新しい住民に過去の分がすべて出ないよう、アカウント登録の30日前より古いものは含めない
    public function getRecentUnchecked(User $user, int $limit = 5)
    {
        return Remind::with('replies')
            ->where('house_id', $user->house_id)
            ->whereDoesntHave('checkedUsers', fn ($q) => $q->whereKey($user->id))
            ->when($user->created_at, fn ($q, $joinedAt) => $q->where('created_at', '>=', $joinedAt->copy()->subDays(30)))
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    //確認済みにする（本人のHome画面にだけ出なくなる。リマインド自体は削除しない）
    public function markChecked(Remind $remind, User $user): void
    {
        //syncWithoutDetaching()：すでに確認済みでも重複登録にならない
        $remind->checkedUsers()->syncWithoutDetaching([$user->id]);
    }

    //匿名の返信を登録する（匿名性を守るため、投稿者は受け取らず保存もしない）
    public function addReply(Remind $remind, string $body): void
    {
        $remind->replies()->create(['body' => $body]);
    }

    //登録画面のLINE通知確認モーダルで「はい」を選んだ場合に送る通知
    public function notifyManually(Remind $remind): void
    {
        $this->lineNotifyService->queueMessage(
            $remind->house,
            "新しいリマインドが登録されました：{$remind->title}（{$remind->category}）"
        );
    }

    //カテゴリの登録件数が閾値以上ならLINE通知を送る
    //「登録後の副作用」なのでprivateメソッドに分離して意図を名前で表現
    private function notifyIfCategoryFull(Remind $remind): void
    {
        //通知先はハウスごとに違うため、件数も同じハウスの中だけで数える
        $category = $remind->category;
        $count = Remind::where('house_id', $remind->house_id)->where('category', $category)->count();

        if ($count > 5) {
            $this->lineNotifyService->queueMessage(
                $remind->house,
                "{$category}のリマインドが{$count}件になりました。"
            );
        }
    }
}