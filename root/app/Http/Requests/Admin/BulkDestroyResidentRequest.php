<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

//管理画面：住民の一括削除リクエスト（管理者かどうかはルートのadminミドルウェアで確認済み）
class BulkDestroyResidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            //チェックされた住民のIDが配列で送られてくる
            'resident_ids'   => 'required|array',
            'resident_ids.*' => 'integer',
        ];
    }

    public function messages(): array
    {
        return [
            'resident_ids.required' => __('app.admin.residents.bulk_none_selected'),
        ];
    }
}
