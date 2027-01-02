<?php

namespace App\Services\HouseRule;

use App\Models\HouseRule;
use App\Models\User;
use Illuminate\Support\Collection;

//ハウスルールに対する処理を切り分けたサービスクラス
class HouseRuleService
{
    /**
     * ルールをカテゴリごとにまとめて登録順に取得する（キーがカテゴリ名）
     * $houseId: 絞り込み対象のハウス。常に適用する
     */
    public function getGrouped(?int $houseId): Collection
    {
        return HouseRule::where('house_id', $houseId)
            ->orderBy('id')
            ->get()
            ->groupBy('category');
    }

    /**
     * Home画面向け：直近30日以内に追加され、本人がまだチェックしていないルールを新しい順に取得
     */
    public function getRecentUnchecked(User $user, int $limit = 5): Collection
    {
        return HouseRule::where('house_id', $user->house_id)
            ->whereDoesntHave('checkedUsers', fn ($q) => $q->whereKey($user->id))
            ->where('created_at', '>=', now()->subDays(30))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * チェック済みにする（本人のHome画面にだけ出なくなる。ルール自体は削除しない）
     */
    public function markChecked(HouseRule $rule, User $user): void
    {
        //syncWithoutDetaching()：すでにチェック済みでも重複登録にならない
        $rule->checkedUsers()->syncWithoutDetaching([$user->id]);
    }

    public function create(array $data): HouseRule
    {
        return HouseRule::create($data);
    }

    public function delete(HouseRule $rule): void
    {
        $rule->delete();
    }

    /**
     * AIに渡すためのテキストに変換する
     */
    public function toText(?int $houseId): string
    {
        $text = $this->getGrouped($houseId)
            ->map(fn ($rules, $category) => "【{$category}】\n".$rules->map(fn ($rule) => "- {$rule->content}")->implode("\n"))
            ->implode("\n\n");

        return $text !== '' ? $text : 'ホームルールが見つかりません';
    }
}
