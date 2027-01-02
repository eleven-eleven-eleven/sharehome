<?php

namespace App\Http\Requests;

use App\Services\Remind\RemindCategoryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

//リマインド登録時のバリデーションをまとめたFormRequestクラス
//作成コマンド: php artisan make:request StoreRemindRequest
class StoreRemindRequest extends FormRequest
{
    //このリクエストの実行を許可するか(認可)
    //ルート側でauthミドルウェアを通しているなら基本trueでOK
    public function authorize(): bool
    {
        return true;
    }

    //バリデーションルール
    //元々コントローラのstore()内にあった$request->validate()の中身をそのまま移動
    public function rules(): array
    {
        //選べるのは、自分のハウスに登録されているカテゴリだけ
        $categories = app(RemindCategoryService::class)->getSelectable($this->user()->house_id)->pluck('name');

        return [
            'title'       => 'required|string|max:100',
            'category'    => ['required', 'string', Rule::in($categories)],
            'comment'     => 'required|string|max:1000',
            'image'       => 'nullable|image|max:2048',
            'notify_line' => 'nullable|boolean',
        ];
    }
}