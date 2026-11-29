<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\House;

//管理者がどのハウスを操作するか選ぶ画面（管理画面の入口）
class HouseController extends Controller
{
    //ハウス選択画面をかえす
    public function select()
    {
        $houses = House::orderBy('id')->get();
        return view('admin.houses.select', compact('houses'));
    }

    //選んだハウスをセッションに保存し、住民一覧へ進む
    public function choose(House $house)
    {
        session(['selected_house_id' => $house->id]);
        return redirect()->route('admin.residents.index');
    }
}
