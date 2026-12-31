<?php

namespace App\Http\Controllers;

use App\Models\Resident;
//DB操作モデルクラス（一覧画面　詳細画面用）
use App\Services\Resident\ResidentService;
//切り分けた住民に対するCRUD処理クラス
use App\Services\Resident\ResidentCount;
//現住人の人数をカウントするクラス
use Illuminate\Http\Request;
//クライアントからのリクエストデータを受け取るクラス
use App\Http\Requests\StoreResidentRequest;
//住民操作を行う際のバリデーションをまとめたRequestFormクラス
class ResidentController extends Controller
{
    //ResidentService
    public function __construct(
        private ResidentService $residentService,
        private ResidentCount $residentCount
                //クラス名       プロパティ名=ResidentControllerがもつ入れ物

        //DIを使用:別クラスのインスタンスを変数として受け取って使う仕組み
        //以降$this->residentServiceでインスタンスへのアクセスが出来る
        //プロパティは「箱」　インスタンスは「箱の中に入っている中身」
    ) {}

    //一覧表示画面をかえす（ユーザー画面では現住民のみ表示する）
    public function index(Request $request)
    //Request $request 今届いたHTTPリクエストの中身が全部入った箱(URL,HTTPメソッド,)
    {
        $floor = $request->query('floor');
        //Room列クリックで絞り込む階数（部屋番号の百の位）
        $houseId = auth()->user()->house_id;
        //ユーザー画面は自分が所属するハウスのデータのみを表示する
        $residents = $this->residentService->getList($floor !== null && $floor !== '' ? (int) $floor : null, $houseId);
        $floors = $this->residentService->getFloors($houseId);
        $residentCount = $this->residentCount->getCount($houseId);
        return view('user.residents.index', compact('residents', 'residentCount', 'floor', 'floors'));
    }

    //詳細表示画面をかえす（同じハウスの住民と、本人のデータのみ）
    public function show(Resident $resident)
    {
        if ($resident->house_id !== auth()->user()->house_id && $resident->user_id !== auth()->id()) {
            abort(403);
        }
        return view('user.residents.show', compact('resident'));
        //ここでcompact('resident')を指定できるのは引数のモデル内で変数定義してるから
    }

    //編集表示画面をかえす
    public function edit(Resident $resident)
    {
        if ($resident->user_id !== auth()->id()) {
            abort(403, '他のユーザーのデータは編集できません');
            //abort():処理を強制終了して指定HTTPをかえす。Laravelのグローバルヘルパー関数。
            //403:権限の有無でサーバーから使用を拒否された際のHTTPステータスコード
        }
        return view('user.residents.edit', compact('resident'));
    }

    //FormRequestのバリデーション後、StoreResidentRequestのインスタンスへアクセスして編集処理を行う
    public function update(StoreResidentRequest $request, Resident $resident)
    {
        if ($resident->user_id !== auth()->id()) {
            abort(403);
        }
        $validated = $request->validated();
        //FormRequest使用

        $this->residentService->update(
            resident: $resident,
            data: [
                ...collect($validated)->except(['image', 'photos'])->toArray(),
                //好きなものと自己紹介は任意。DBではNULLを許可していないため、空なら空文字で保存する
                'likes' => $validated['likes'] ?? '',
                'bio' => $validated['bio'] ?? '',
            ],
            image: $request->file('image'),
            photos: $request->file('photos', []),
        );
        //更新直後はプレビュー画面として表示する
        return redirect()->route('user.residents.show', $resident)->with('preview', true);
    }

    //StoreResidentRequestのインスタンスへアクセスして削除処理を行う（本人のデータのみ）
    public function destroy(Resident $resident)
    {
        if ($resident->user_id !== auth()->id()) {
            abort(403);
        }
        $this->residentService->delete($resident);
        return redirect()->route('user.residents.index');
    }
}