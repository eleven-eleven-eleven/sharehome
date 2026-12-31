<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

//管理画面：資料の登録リクエスト（管理できるハウスかどうかはEnsureHouseSelectedで確認済み）
class StoreHouseDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            //中身が本当に読めるかどうかは、文字を取り出すときに確認する（10240KB＝10MB）
            'file' => ['required', 'file', 'extensions:pdf,txt', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.extensions' => __('app.admin.rules.invalid_type'),
            'file.max' => __('app.admin.rules.too_large'),
            'file.uploaded' => __('app.admin.rules.too_large'),
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'file' => __('app.admin.rules.label_file'),
        ];
    }
}
