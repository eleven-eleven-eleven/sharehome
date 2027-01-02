<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

//管理画面：住民の部屋番号の変更リクエスト（選択中のハウスの住民だけが対象）
class UpdateRoomNumberRequest extends FormRequest
{
    //同じ画面にある「新規住民の作成」のエラーと混ざらないよう、別の入れ物に分ける
    protected $errorBag = 'room';

    public function authorize(): bool
    {
        return $this->route('resident')->house_id === session('selected_house_id');
    }

    public function rules(): array
    {
        return [
            //空で保存すると未設定に戻る。相部屋があるため、他の住民との重複は認める
            'room_number' => ['present', 'nullable', 'integer', 'between:1,9999'],
        ];
    }

    //エラーメッセージに表示する項目名
    public function attributes(): array
    {
        return [
            'room_number' => __('app.admin.residents.room_number'),
        ];
    }
}
