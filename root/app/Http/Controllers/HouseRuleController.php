<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHouseRuleRequest;
use App\Models\HouseRule;
use App\Services\HouseRule\HouseRuleService;
use App\Services\Remind\RemindCategoryService;

//ハウスルールの閲覧・追加・削除
class HouseRuleController extends Controller
{
    public function __construct(
        private HouseRuleService $houseRuleService,
        private RemindCategoryService $categoryService
    ) {}

    //ルール一覧画面をかえす（自分が所属するハウスのルールのみ）
    public function index()
    {
        $rulesByCategory = $this->houseRuleService->getGrouped(auth()->user()->house_id);

        //リマインドと共用のカテゴリ
        $categories = $this->categoryService->getSelectable(auth()->user()->house_id);

        return view('user.house_rules.index', compact('rulesByCategory', 'categories'));
    }

    public function store(StoreHouseRuleRequest $request)
    {
        $this->houseRuleService->create([
            ...$request->validated(),
            'house_id' => auth()->user()->house_id,
        ]);

        return redirect()->route('user.house_rules.index')
            ->with('messages.success', __('app.house_rules.created'));
    }

    //Home画面のチェックボタンから呼ばれる：チェック済みにして元の画面へ戻す
    public function check(HouseRule $houseRule)
    {
        if ($houseRule->house_id !== auth()->user()->house_id) {
            abort(403);
        }

        $this->houseRuleService->markChecked($houseRule, auth()->user());

        return redirect()->back();
    }

    //同じハウスの住民なら誰でも削除できる
    public function destroy(HouseRule $houseRule)
    {
        if ($houseRule->house_id !== auth()->user()->house_id) {
            abort(403);
        }

        $this->houseRuleService->delete($houseRule);

        return redirect()->route('user.house_rules.index')
            ->with('messages.success', __('app.house_rules.deleted'));
    }
}
