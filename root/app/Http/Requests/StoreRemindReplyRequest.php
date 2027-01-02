<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

//リマインドへの返信のバリデーション
class StoreRemindReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => 'required|string|max:500',
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return ['body' => __('app.reminds.replies.label')];
    }
}
