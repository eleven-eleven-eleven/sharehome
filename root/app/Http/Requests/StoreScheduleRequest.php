<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

//予定登録時のバリデーションをまとめたFormRequestクラス
class StoreScheduleRequest extends FormRequest
{
    //ログイン済みなら誰でも登録できる（authミドルウェアで確認済み）
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'      => 'required|string|max:100',
            'date'       => 'required|date_format:Y-m-d',
            //終了時刻だけの入力は不可。どちらも空なら終日の予定になる
            'start_time' => 'nullable|required_with:end_time|date_format:H:i',
            'end_time'   => 'nullable|date_format:H:i|after:start_time',
            'memo'       => 'nullable|string|max:500',
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'title'      => __('app.schedules.label_title'),
            'date'       => __('app.schedules.label_date'),
            'start_time' => __('app.schedules.label_start_time'),
            'end_time'   => __('app.schedules.label_end_time'),
            'memo'       => __('app.schedules.label_memo'),
        ];
    }
}
