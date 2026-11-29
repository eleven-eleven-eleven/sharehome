<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\House;
use App\Services\Remind\RemindService;
use Illuminate\Http\Request;

//管理画面：選択中のハウスのリマインドを一覧する（作成・削除は無し）
class RemindController extends Controller
{
    public function __construct(
        private RemindService $remindService
    ) {}

    public function index(Request $request)
    {
        $category = $request->query('category');
        $keyword = $request->query('keyword');
        $houseId = session('selected_house_id');

        $reminds = $this->remindService->getList($category, $keyword, $houseId);
        $categories = $this->remindService->getCategories($houseId);
        $house = House::find($houseId);

        return view('admin.reminds.index', compact('reminds', 'categories', 'category', 'keyword', 'house'));
    }
}
