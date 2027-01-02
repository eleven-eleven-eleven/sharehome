<?php

namespace App\Http\Requests;

use App\Models\ScheduleReaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

//予定へのリアクションのバリデーション
class ReactScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            //用意した種類以外は受け付けない
            'reaction' => ['required', 'string', Rule::in(array_keys(ScheduleReaction::TYPES))],
        ];
    }
}
