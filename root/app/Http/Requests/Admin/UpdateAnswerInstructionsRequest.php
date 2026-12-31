<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

//管理画面：LLM質問機能の回答のしかたの保存（管理できるハウスかどうかはEnsureHouseSelectedで確認済み）
class UpdateAnswerInstructionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            //空で保存すると、指定なし（標準の答え方）に戻る
            'answer_instructions' => ['nullable', 'string', 'max:1000'],
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'answer_instructions' => __('app.admin.rules.instructions_title'),
        ];
    }
}
