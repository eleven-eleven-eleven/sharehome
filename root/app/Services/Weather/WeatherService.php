<?php

namespace App\Services\Weather;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    //キャッシュに保存するときの名前（東京の予報は全員に共通なので1つだけ）
    private const CACHE_KEY = 'weather.forecast.tokyo';

    //取得できた予報を使い回す時間（予報は3時間ごとのデータなので、30分前のものでも支障がない）
    private const CACHE_MINUTES = 30;

    //取得に失敗したあと、次に問い合わせるまでの時間（障害中に、画面を開くたびに待たされるのを防ぐ）
    private const FAILURE_CACHE_MINUTES = 1;

    /**
     * この先の天気予報（日別にまとめたもの）を取得する。取得できない場合は空の配列を返す
     * Home画面を開くたびに外部APIを呼ばないよう、結果をキャッシュする
     */
    public function getTokyoForecast(): array
    {
        $forecast = Cache::get(self::CACHE_KEY);

        //失敗時は空の配列を保存しているため、nullのとき（保存されていないとき）だけ問い合わせる
        if ($forecast === null) {
            $forecast = $this->fetchTokyoForecast();
            Cache::put(
                self::CACHE_KEY,
                $forecast,
                now()->addMinutes($forecast === [] ? self::FAILURE_CACHE_MINUTES : self::CACHE_MINUTES)
            );
        }

        return $forecast;
    }

    /**
     * OpenWeatherMapから予報を取得する
     * ※無料プランの5日間/3時間ごと予報APIを使用しているため、取得できるのは最大5〜6日分
     */
    private function fetchTokyoForecast(): array
    {
        try {
            $response = Http::timeout(5)->get(
                'https://api.openweathermap.org/data/2.5/forecast',
                [
                    'q' => 'Tokyo',
                    'appid' => config('services.openweather.key'),
                    'units' => 'metric',
                    'lang' => 'ja',
                ]
            );

            if (! $response->successful()) {
                return [];
            }

            return $this->groupByDay($response->json('list', []));
        } catch (\Exception $e) {
            //接続エラーのメッセージにはURLが含まれるため、APIキーを伏せて記録する
            Log::error('WeatherAPI Forecast Error:' . preg_replace('/appid=[^&\s]*/', 'appid=***', $e->getMessage()));
            return [];
        }
    }

    /**
     * 3時間ごとの予報リストを日付ごとにまとめ、各日の最高/最低気温と代表天気（正午に近いもの）を算出する
     */
    private function groupByDay(array $list): array
    {
        $days = [];

        foreach ($list as $entry) {
            $date = date('Y-m-d', $entry['dt']);

            if (! isset($days[$date])) {
                $days[$date] = [
                    'date'    => $date,
                    'temp_min' => $entry['main']['temp_min'],
                    'temp_max' => $entry['main']['temp_max'],
                    'entries'  => [],
                ];
            }

            $days[$date]['temp_min'] = min($days[$date]['temp_min'], $entry['main']['temp_min']);
            $days[$date]['temp_max'] = max($days[$date]['temp_max'], $entry['main']['temp_max']);
            $days[$date]['entries'][] = $entry;
        }

        return array_values(array_map(function ($day) {
            // 正午(12時)に最も近い予報を、その日の代表天気として採用する
            $representative = collect($day['entries'])->sortBy(function ($entry) {
                return abs((int) date('H', $entry['dt']) - 12);
            })->first();

            return [
                'date'        => $day['date'],
                'temp_min'    => round($day['temp_min']),
                'temp_max'    => round($day['temp_max']),
                'main'        => $representative['weather'][0]['main'] ?? null,
                'description' => $representative['weather'][0]['description'] ?? '',
            ];
        }, $days));
    }

}