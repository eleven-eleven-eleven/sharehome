<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

//管理画面での住民登録バリデーション
//ユーザー側(App\Http\Requests\StoreResidentRequest)と異なり、room_numberは管理者が設定する
class StoreResidentRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name'        => 'required|string|max:100',
            'job'         => 'nullable|string|max:100',
            'likes'       => 'required|string|max:255',
            'cant_eat'    => 'required|string|max:255',
            'birthplace'  => 'nullable|string|max:100',
            'room_number' => 'required|integer|min:1|max:9999',
            'image'       => 'required|image|max:2048',
            'bio'         => 'required|string|max:500',
            'photos'      => 'nullable|array|max:3',
            'photos.*'    => 'image|max:2048',
        ];
    }
}
