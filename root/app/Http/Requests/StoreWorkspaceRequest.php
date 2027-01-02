<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

//新規ワークスペース作成時のバリデーションをまとめたFormRequestクラス
//管理者の指定は3通り：ログイン中の管理者 / 登録済みの管理者（メールアドレスとパスワードで確認） / 新しい管理者
class StoreWorkspaceRequest extends FormRequest
{
    //登録済みの管理者（ログイン中、またはメールアドレスとパスワードが正しい人）。新しい管理者を作る場合はnull
    private ?User $owner = null;

    //ログイン前なら誰でも作成できる。ログイン中の場合は管理ユーザーだけが作成できる
    public function authorize(): bool
    {
        return ! $this->user() || $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $rules = ['workspace_name' => ['required', 'string', 'max:100']];

        if ($this->user()) {
            return $rules;
        }

        if ($this->usesExistingAccount()) {
            return $rules + [
                'email'    => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
            ];
        }

        return $rules + [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', Password::defaults()],
        ];
    }

    //入力の形式に問題がなければ、登録済みの管理者本人かどうかを確認する
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->user()) {
                $this->owner = $this->user();

                return;
            }
            if (! $this->usesExistingAccount() || $validator->errors()->isNotEmpty()) {
                return;
            }

            $user = User::where('email', $this->input('email'))->first();

            if (! $user || ! Hash::check($this->input('password'), $user->password)) {
                $validator->errors()->add('email', __('auth.failed'));
            } elseif (! $user->isAdmin()) {
                //パスワードまで正しい本人にだけ、アカウントの種類が違うことを伝える
                $validator->errors()->add('email', __('app.workspace.not_admin'));
            } else {
                $this->owner = $user;
            }
        }];
    }

    public function owner(): ?User
    {
        return $this->owner;
    }

    private function usesExistingAccount(): bool
    {
        return $this->input('account_type') === 'existing';
    }

    public function messages(): array
    {
        return [
            'email.unique' => __('app.workspace.email_taken'),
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
