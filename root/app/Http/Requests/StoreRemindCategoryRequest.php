<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

//リマインドのカテゴリ追加時のバリデーション
class StoreRemindCategoryRequest extends FormRequest
{
    //ハウスに所属しているユーザーだけが追加できる
    public function authorize(): bool
    {
        return $this->user()->house_id !== null;
    }

    public function rules(): array
    {
        return [
            //同じハウスの中で、同じ名前のカテゴリは作れない
            'name' => ['required', 'string', 'max:50', Rule::unique('remind_categories')->where('house_id', $this->user()->house_id)],
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return ['name' => __('app.reminds.create.label_category')];
    }
}
