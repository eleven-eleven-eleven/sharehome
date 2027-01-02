<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Http\Controllers\Concerns\ParsesMonth;
//表示する月をURLから読み取る共通処理
use App\Models\Remind;
use App\Services\Remind\RemindCategoryService;
//登録画面で選べるカテゴリの処理クラス
use App\Services\Remind\RemindService;
//切り分けたリマインドに対するCRUD処理クラス
use App\Http\Requests\StoreRemindReplyRequest;
use App\Http\Requests\StoreRemindRequest;
//リマインド登録時のバリデーションをまとめたFormRequestクラス

class RemindController extends Controller
{
    use ParsesMonth;

    //RemindServiceをコンストラクタDIで受け取る(ResidentControllerと同じパターン)
    public function __construct(
        private RemindService $remindService,
        private RemindCategoryService $categoryService
    ) {}

    //一覧表示画面をかえす（?month=2026-12 の形で指定した月の履歴を表示する。指定がなければ今月）
    public function index(Request $request)
    {
        $category = $request->query('category');
        $month = $this->monthFrom($request);
        $houseId = auth()->user()->house_id;
        //ユーザー画面は自分が所属するハウスのデータのみを表示する
        $reminds = $this->remindService->getMonthly($month, $category, $houseId);
        $categories = $this->remindService->getCategories($houseId);

        return view('user.reminds.indexremind', compact('reminds','categories','category','month'));
    }

    //登録フォーム画面をかえす
    public function create()
    {
        //LINEが未設定のハウスでは、LINE通知を選べないようにする
        $lineEnabled = (bool) auth()->user()->house?->hasLineSettings();

        $categories = $this->categoryService->getSelectable(auth()->user()->house_id);

        return view('user.reminds.createremind', compact('lineEnabled', 'categories'));
    }

    //FormRequestのバリデーション後、サービスクラスに登録処理を委譲する
    public function store(StoreRemindRequest $request)
    {
        $validated = $request->validated();

        $remind = $this->remindService->create(
            data: [
                ...collect($validated)->except(['image', 'notify_line'])->toArray(),
                'remind_date' => now()->toDateString(),
                //Dateは入力項目から削除したため、登録日を自動でセットする
                'house_id' => auth()->user()->house_id,
            ],
            image: $request->file('image'),
        );

        //登録画面のLINE通知確認モーダルで「はい」を選んだ場合のみ通知を送る
        if ($request->boolean('notify_line')) {
            $this->remindService->notifyManually($remind);
        }

        return redirect()->route('user.reminds.index');
    }

    //サービスクラスに削除処理を委譲する
    public function destroy(Remind $remind)
    {
        $this->ensureSameHouse($remind);
        $this->remindService->delete($remind);
        return redirect()->route('user.reminds.index');
    }

    //Home画面のチェックボタンから呼ばれる：本人の分だけ確認済みにして元の画面へ戻す
    public function check(Remind $remind)
    {
        $this->ensureSameHouse($remind);
        $this->remindService->markChecked($remind, auth()->user());
        return redirect()->back();
    }

    //匿名で返信する（画面のJSからはJSONで、JSなしの場合は通常のフォーム送信で呼ばれる）
    public function reply(StoreRemindReplyRequest $request, Remind $remind)
    {
        $this->ensureSameHouse($remind);
        $this->remindService->addReply($remind, $request->validated('body'));

        if (! $request->expectsJson()) {
            return redirect()->back();
        }

        //更新後の返信一覧をHTMLで返し、画面側でそのまま差し替える
        $remind->load('replies');
        return response()->json(['html' => view('user.reminds._replies', ['remind' => $remind, 'open' => true])->render()]);
    }

    //自分が所属するハウスのリマインドでなければ処理を中断する
    private function ensureSameHouse(Remind $remind): void
    {
        if ($remind->house_id !== auth()->user()->house_id) {
            abort(403);
        }
    }
}