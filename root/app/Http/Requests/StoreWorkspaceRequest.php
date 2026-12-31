<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

//新規ワークスペース作成時のバリデーションをまとめたFormRequestクラス
class StoreWorkspaceRequest extends FormRequest
{
    //ログイン前の画面から誰でも作成できる（guestミドルウェアを通している）
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'workspace_name' => ['required', 'string', 'max:100'],
            'name'           => ['required', 'string', 'max:255'],
            'email'          => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password'       => ['required', 'string', Password::defaults()],
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'workspace_name' => __('app.workspace.label_workspace_name'),
            'name'           => __('app.workspace.label_name'),
            'email'          => __('app.workspace.label_email'),
            'password'       => __('app.workspace.label_password'),
        ];
    }
}
