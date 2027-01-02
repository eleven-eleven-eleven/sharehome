<?php

namespace App\Services\Remind;

use App\Models\RemindCategory;
use Illuminate\Support\Collection;

//カテゴリ（リマインドとルールで共用）に関する処理を切り分けたサービスクラス
class RemindCategoryService
{
    /**
     * 登録画面で選べるカテゴリを追加した順に取得する
     * ハウスに所属していないユーザーには、最初から用意しているカテゴリを返す
     */
    public function getSelectable(?int $houseId): Collection
    {
        if ($houseId === null) {
            return collect(RemindCategory::DEFAULTS)->map(fn ($name) => new RemindCategory(['name' => $name]));
        }

        return RemindCategory::where('house_id', $houseId)->orderBy('id')->get();
    }

    public function create(int $houseId, string $name): RemindCategory
    {
        //同時に同じ名前が送信されても、エラーにせず1件だけ登録する
        return RemindCategory::createOrFirst(['house_id' => $houseId, 'name' => $name]);
    }

    public function delete(RemindCategory $category): void
    {
        $category->delete();
    }
}
