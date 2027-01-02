<?php

namespace App\Http\Requests;

use App\Services\Remind\RemindCategoryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

//ハウスルール登録時のバリデーションをまとめたFormRequestクラス
class StoreHouseRuleRequest extends FormRequest
{
    //ログイン済みなら誰でも登録できる（authミドルウェアで確認済み）
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        //選べるのは、自分のハウスに登録されているカテゴリだけ（リマインドと共用）
        $categories = app(RemindCategoryService::class)->getSelectable($this->user()->house_id)->pluck('name');

        return [
            'category' => ['required', 'string', Rule::in($categories)],
            'content'  => 'required|string|max:500',
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'category' => __('app.house_rules.label_category'),
            'content'  => __('app.house_rules.label_content'),
        ];
    }
}
