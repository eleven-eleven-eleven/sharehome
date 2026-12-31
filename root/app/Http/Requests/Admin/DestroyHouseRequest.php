<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

//管理画面：ハウスの削除リクエスト（誤操作を防ぐため、ハウス名の入力を必須にする）
class DestroyHouseRequest extends FormRequest
{
    //自分が管理できるハウスだけ削除できる
    public function authorize(): bool
    {
        return $this->user()->canManageHouse($this->route('house')->id);
    }

    public function rules(): array
    {
        return [
            'house_name' => ['required', 'string', Rule::in([$this->route('house')->name])],
        ];
    }

    public function messages(): array
    {
        return [
            'house_name.*' => __('app.admin.houses.delete_name_mismatch'),
        ];
    }
}
