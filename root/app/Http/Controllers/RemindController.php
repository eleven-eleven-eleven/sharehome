<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Remind;
use App\Services\Remind\RemindService;
//切り分けたリマインドに対するCRUD処理クラス
use App\Http\Requests\StoreRemindRequest;
//リマインド登録時のバリデーションをまとめたFormRequestクラス

class RemindController extends Controller
{
    //RemindServiceをコンストラクタDIで受け取る(ResidentControllerと同じパターン)
    public function __construct(
        private RemindService $remindService
    ) {}

    //一覧表示画面をかえす
    public function index(Request $request)
    {
        $category = $request->query('category');
        $keyword = $request->query('keyword');
        //keywordはタイトル・コメントの検索ボックスの入力値
        $houseId = auth()->user()->house_id;
        //ユーザー画面は自分が所属するハウスのデータのみを表示する
        $reminds = $this->remindService->getList($category, $keyword, $houseId);
        $categories = $this->remindService->getCategories($houseId);

        return view('user.reminds.indexremind', compact('reminds','categories','category','keyword'));
    }

    //登録フォーム画面をかえす
    public function create()
    {
        return view('user.reminds.createremind');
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
        $this->remindService->delete($remind);
        return redirect()->route('user.reminds.index');
    }

    //Home画面のチェックボタンから呼ばれる：チェック済みにして元の画面へ戻す
    public function check(Remind $remind)
    {
        $this->remindService->markChecked($remind);
        return redirect()->back();
    }
}