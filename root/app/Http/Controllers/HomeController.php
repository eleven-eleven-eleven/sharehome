<?php

namespace App\Http\Controllers;

use App\Services\Weather\WeatherService;    // ← 「namespace + クラス名」を指定
//天気のAPIを取得するクラス
use App\Services\Remind\RemindService;
//新着リマインド取得・チェック処理クラス
use App\Services\Holiday\JapaneseHolidayService;
//土日祝判定クラス

class HomeController extends Controller
{
    public function __construct(
        private WeatherService $weatherService,
        private RemindService $remindService,
        private JapaneseHolidayService $holidayService
        //private クラス名  変数名
    ){}

    public function index()
    {
        $weather = $this->weatherService->getTokyo();

        $now = now();
        $hour = $now->hour;
        $today = $now->toDateString();

        $isRainToday = ($weather['weather'][0]['main'] ?? null) === 'Rain';
        $isQuietHours = $hour >= 22 || $hour < 7;
        $isLaundryBusyDay = $now->isWeekend() || $this->holidayService->isHoliday($now);
        $isKitchenBusyHours = ($hour >= 11 && $hour < 13) || ($hour >= 17 && $hour < 19);

        //22時〜7時は日付をまたぐため、当日22時始まりの「夜間」をひとつの区間として扱うキーを作る
        $quietSessionDate = $hour >= 22 ? $today : $now->copy()->subDay()->toDateString();

        //挨拶は常に表示（keyなし＝チェックボタンなし・非表示対象にならない）
        $candidateMessages = [
            ['key' => null, 'icon' => '👋', 'text' => __('app.home.hello', ['name' => auth()->user()->name ?? ''])],
        ];

        if ($isRainToday) {
            $candidateMessages[] = ['key' => "rain-{$today}", 'icon' => '☔', 'text' => __('app.home.rain_message')];
        }
        if ($isQuietHours) {
            $candidateMessages[] = ['key' => "quiet-{$quietSessionDate}", 'icon' => '🤫', 'text' => __('app.home.quiet_message')];
        }
        if ($isLaundryBusyDay) {
            $candidateMessages[] = ['key' => "laundry-{$today}", 'icon' => '🧺', 'text' => __('app.home.laundry_message')];
        }
        if ($isKitchenBusyHours) {
            $kitchenWindow = $hour < 13 ? 'am' : 'pm';
            $candidateMessages[] = ['key' => "kitchen_{$kitchenWindow}-{$today}", 'icon' => '🍽️', 'text' => __('app.home.kitchen_message')];
        }

        //チェック済み（次の発生タイミングまでは再表示しない）のメッセージを除外する
        $dismissed = session('dismissed_home_messages', []);
        $homeMessages = array_values(array_filter(
            $candidateMessages,
            fn ($message) => $message['key'] === null || ! in_array($message['key'], $dismissed, true)
        ));

        return view('user.home.index',[
            'weather' => $weather,
            //Weatherサービスのメソッド使用
            'forecast' => $this->weatherService->getTokyoForecast(),
            //この先の天気予報（日別）
            'homeMessages' => $homeMessages,
            //挨拶＋状況に応じたお知らせメッセージ（チェック済みは除外済み）
            'recentReminds' => $this->remindService->getRecentUnchecked(auth()->user()->house_id),
            //未チェックの新着リマインド
        ]);
    }
    //compact()：PHPの標準関数。変数名の文字列から連想配列をつくるだけ。
    //compact()を使わないと変数をビューに渡せないわけではない。
}
