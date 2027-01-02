<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRemindCategoryRequest;
use App\Models\RemindCategory;
use App\Services\Remind\RemindCategoryService;

//カテゴリ（リマインドとルールで共用）の追加・削除（登録画面のJSから呼ばれ、JSONやステータスコードだけを返す）
class RemindCategoryController extends Controller
{
    public function __construct(
        private RemindCategoryService $categoryService
    ) {}

    //追加したカテゴリのボタンをHTMLで返し、画面側でそのまま並べる
    public function store(StoreRemindCategoryRequest $request)
    {
        $category = $this->categoryService->create($request->user()->house_id, $request->validated('name'));

        return response()->json([
            'html' => view('user.reminds._category', ['category' => $category, 'checked' => true])->render(),
        ], 201);
    }

    //カテゴリを削除する（登録済みのリマインドとルールはそのまま残る）
    public function destroy(RemindCategory $category)
    {
        //自分が所属するハウスのカテゴリでなければ処理を中断する
        if ($category->house_id !== auth()->user()->house_id) {
            abort(403);
        }

        $this->categoryService->delete($category);

        return response()->noContent();
    }
}
