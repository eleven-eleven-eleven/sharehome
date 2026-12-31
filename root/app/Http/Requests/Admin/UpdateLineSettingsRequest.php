<?php

namespace App\Http\Requests\Admin;

use App\Models\House;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

//管理画面：選択中のハウスのLINE通知設定（管理できるハウスかどうかはEnsureHouseSelectedで確認済み）
class UpdateLineSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hasToken = (bool) House::find(session('selected_house_id'))?->line_channel_access_token;

        return [
            //両方とも空なら「設定の解除」として扱う
            'line_group_id' => ['nullable', 'required_with:line_channel_access_token', 'string', 'max:100'],
            //保存済みのトークンがあれば、空欄のままでも今のトークンを使い続ける
            'line_channel_access_token' => ['nullable', Rule::requiredIf(! $hasToken && $this->filled('line_group_id')), 'string', 'max:1000'],
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'line_group_id' => __('app.admin.line.label_group_id'),
            'line_channel_access_token' => __('app.admin.line.label_token'),
        ];
    }
}
