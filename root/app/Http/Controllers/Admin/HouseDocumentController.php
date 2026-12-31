<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHouseDocumentRequest;
use App\Http\Requests\Admin\UpdateAnswerInstructionsRequest;
use App\Models\House;
use App\Models\HouseDocument;
use App\Services\HouseDocument\HouseDocumentService;

//管理画面のRules：選択中のハウスの資料（住民規約・ゴミの分別表など）の登録・削除と、LLMの回答のしかたの設定
class HouseDocumentController extends Controller
{
    public function __construct(
        private HouseDocumentService $houseDocumentService
    ) {}

    public function index()
    {
        $documents = $this->houseDocumentService->getList(session('selected_house_id'));

        $house = House::findOrFail(session('selected_house_id'));

        return view('admin.rules.index', compact('documents', 'house'));
    }

    public function store(StoreHouseDocumentRequest $request)
    {
        $this->houseDocumentService->create(
            session('selected_house_id'),
            $request->file('file')
        );

        return redirect()->route('admin.rules.index')->with('messages.success', __('app.admin.rules.created'));
    }

    //LLM質問機能の回答のしかた（文字数・文体など）を保存する
    public function updateAnswerInstructions(UpdateAnswerInstructionsRequest $request)
    {
        House::findOrFail(session('selected_house_id'))->update($request->validated());

        return redirect()->route('admin.rules.index')->with('messages.success', __('app.admin.rules.instructions_saved'));
    }

    public function destroy(HouseDocument $document)
    {
        abort_unless($document->house_id === session('selected_house_id'), 403);

        $this->houseDocumentService->delete($document);

        return redirect()->route('admin.rules.index')->with('messages.success', __('app.admin.rules.deleted'));
    }
}
