<?php

namespace App\Http\Controllers;

use App\Services\Weather\WeatherService;    // ← 「namespace + クラス名」を指定
//天気のAPIを取得するクラス
use App\Services\Remind\RemindService;
//新着リマインド取得・チェック処理クラス
use App\Services\Schedule\ScheduleService;
//今月の予定の取得クラス
use App\Services\HouseRule\HouseRuleService;
//新規ルールの取得クラス

class HomeController extends Controller
{
    public function __construct(
        private WeatherService $weatherService,
        private RemindService $remindService,
        private ScheduleService $scheduleService,
        private HouseRuleService $houseRuleService
        //private クラス名  変数名
    ){}

    public function index()
    {
        $houseId = auth()->user()->house_id;

        return view('user.home.index',[
            'forecast' => $this->weatherService->getTokyoForecast(),
            //この先の天気予報（日別）
            'recentReminds' => $this->remindService->getRecentUnchecked(auth()->user()),
            //本人がまだ確認していない新着リマインド
            'monthlySchedules' => $this->scheduleService->getMonthly(now(), $houseId),
            //今月の予定
            'recentRules' => $this->houseRuleService->getRecentUnchecked(auth()->user()),
            //直近30日以内に追加された未チェックのルール
        ]);
    }
    //compact()：PHPの標準関数。変数名の文字列から連想配列をつくるだけ。
    //compact()を使わないと変数をビューに渡せないわけではない。
}
