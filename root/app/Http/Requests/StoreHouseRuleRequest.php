<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
        return [
            'category' => 'required|string|max:50',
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
