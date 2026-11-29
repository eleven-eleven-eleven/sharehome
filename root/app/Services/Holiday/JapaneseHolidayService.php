<?php

namespace App\Services\Holiday;

use Carbon\Carbon;

//日本の祝日を簡易判定するサービスクラス
//外部ライブラリを使わず、固定日・移動祝日（ハッピーマンデー）・春分秋分・振替休日を計算する
//※閉店法改正などの将来の祝日変更には追従しない簡易実装
class JapaneseHolidayService
{
    public function isHoliday(Carbon $date): bool
    {
        $date = $date->copy()->startOfDay();

        if ($this->isNationalHoliday($date)) {
            return true;
        }

        //振替休日：直前の祝日を連続して遡り、日曜日にたどり着けばこの日は振替休日
        $cursor = $date->copy()->subDay();
        while ($this->isNationalHoliday($cursor)) {
            if ($cursor->isSunday()) {
                return true;
            }
            $cursor->subDay();
        }

        return false;
    }

    private function isNationalHoliday(Carbon $date): bool
    {
        $year = $date->year;
        $month = $date->month;
        $day = $date->day;

        $fixed = [
            [1, 1],   // 元日
            [2, 11],  // 建国記念の日
            [2, 23],  // 天皇誕生日
            [4, 29],  // 昭和の日
            [5, 3],   // 憲法記念日
            [5, 4],   // みどりの日
            [5, 5],   // こどもの日
            [8, 11],  // 山の日
            [11, 3],  // 文化の日
            [11, 23], // 勤労感謝の日
        ];

        foreach ($fixed as [$m, $d]) {
            if ($month === $m && $day === $d) {
                return true;
            }
        }

        // ハッピーマンデー（第n月曜）
        if ($month === 1 && $this->isNthMonday($date, 2)) return true;  // 成人の日
        if ($month === 7 && $this->isNthMonday($date, 3)) return true;  // 海の日
        if ($month === 9 && $this->isNthMonday($date, 3)) return true;  // 敬老の日
        if ($month === 10 && $this->isNthMonday($date, 2)) return true; // スポーツの日

        // 春分の日・秋分の日（近似式。1980〜2099年の範囲で有効）
        if ($month === 3 && $day === $this->vernalEquinoxDay($year)) return true;
        if ($month === 9 && $day === $this->autumnalEquinoxDay($year)) return true;

        return false;
    }

    private function isNthMonday(Carbon $date, int $nth): bool
    {
        if (! $date->isMonday()) {
            return false;
        }

        return (int) ceil($date->day / 7) === $nth;
    }

    private function vernalEquinoxDay(int $year): int
    {
        return (int) floor(20.8431 + 0.242194 * ($year - 1980) - floor(($year - 1980) / 4));
    }

    private function autumnalEquinoxDay(int $year): int
    {
        return (int) floor(23.2488 + 0.242194 * ($year - 1980) - floor(($year - 1980) / 4));
    }
}
