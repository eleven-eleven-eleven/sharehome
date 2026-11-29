<?php

namespace App\Services\Weather;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    public function getTokyo()
    {
        try{
            $response = Http::timeout(5)->get(
                'https://api.openweathermap.org/data/2.5/weather',
                [
                    'q'=>'Tokyo',
                    'appid' => config('services.openweather.key'),
                    'units' => 'metric',
                    'lang' => 'ja',
                ]
            );

            return $response->successful()
                ? $response->json()
                //もしレスポンスが正常に帰ってくればそれをJSON形式にする
                //successful():200~299のステータスコードならtrue
                : $this->getDefaultWeather();
                //そうでなければ以下で定義しているgetDefaultWeather()を呼び出す
        } catch (\Exception $e){
            Log::error('WeatherAPI Error:'. $e->getMessage());
            return $this->getDefaultWeather();
        }
    }

    private function getDefaultWeather()
    {
        return [
            'main' => ['temp' => 'N/A'],
            // N/A:Not Available(利用不可・データ無し)
            'weather' => ['description' => '取得失敗']
        ];
    }

    /**
     * この先の天気予報（日別にまとめたもの）を取得する
     * ※無料プランの5日間/3時間ごと予報APIを使用しているため、取得できるのは最大5〜6日分
     */
    public function getTokyoForecast(): array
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
            Log::error('WeatherAPI Forecast Error:' . $e->getMessage());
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