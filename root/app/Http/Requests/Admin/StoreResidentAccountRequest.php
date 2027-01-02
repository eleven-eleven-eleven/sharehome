<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

//管理画面：新規住民の作成リクエスト（管理者かどうかはルートのadminミドルウェアで確認済み）
class StoreResidentAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', Password::defaults()],
            'room_number' => ['nullable', 'integer', 'between:1,9999'],
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'name'     => __('app.admin.new_resident.label_name'),
            'email'    => __('app.admin.new_resident.label_email'),
            'password' => __('app.admin.new_resident.label_password'),
            'room_number' => __('app.admin.residents.room_number'),
        ];
    }
}
