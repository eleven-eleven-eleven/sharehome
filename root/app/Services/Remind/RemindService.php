<?php

namespace App\Services\Remind;

use App\Models\Remind;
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

    //Home画面向け：未チェックの新着リマインドを新しい順に取得
    public function getRecentUnchecked(?int $houseId = null, int $limit = 5)
    {
        return Remind::where('house_id', $houseId)
            ->where('is_checked', false)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    //チェック済みにする（Home画面のチェックボタン用）
    public function markChecked(Remind $remind): void
    {
        $remind->update(['is_checked' => true]);
    }

    //登録画面のLINE通知確認モーダルで「はい」を選んだ場合に送る通知
    public function notifyManually(Remind $remind): void
    {
        $this->lineNotifyService->sendMessage(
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
            $this->lineNotifyService->sendMessage(
                $remind->house,
                "{$category}のリマインドが{$count}件になりました。"
            );
        }
    }
}