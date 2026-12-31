<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

//管理画面：ハウス名の変更リクエスト
class UpdateHouseRequest extends FormRequest
{
    //自分が管理できるハウスだけ変更できる
    public function authorize(): bool
    {
        return $this->user()->canManageHouse($this->route('house')->id);
    }

    public function rules(): array
    {
        return [
            //上限はワークスペース作成時と同じ
            'house_name' => ['required', 'string', 'max:100'],
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'house_name' => __('app.workspace.label_workspace_name'),
        ];
    }
}
