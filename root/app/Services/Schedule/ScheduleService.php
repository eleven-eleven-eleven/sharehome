<?php

namespace App\Services\Schedule;

use App\Models\Schedule;
use App\Services\Holiday\JapaneseHolidayService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

//カレンダーと予定に関する処理を切り分けたサービスクラス
class ScheduleService
{
    public function __construct(
        private JapaneseHolidayService $holidayService
    ) {}

    /**
     * 指定した月の予定を日付・時刻順に取得する（終日の予定はその日の先頭に並ぶ）
     * $houseId: 絞り込み対象のハウス。常に適用する
     */
    public function getMonthly(Carbon $month, ?int $houseId): Collection
    {
        return Schedule::query()
            ->with('user')
            ->where('house_id', $houseId)
            ->whereBetween('date', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }

    /**
     * カレンダーの表を週ごとの配列で組み立てる（日曜始まり。前後の月の日も含む）
     */
    public function buildWeeks(Carbon $month, Collection $schedules): Collection
    {
        $byDate = $schedules->groupBy(fn ($schedule) => $schedule->date->toDateString());
        $day = $month->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY);
        $last = $month->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);

        $days = collect();
        while ($day->lte($last)) {
            $days->push([
                'date'      => $day->copy(),
                'inMonth'   => $day->isSameMonth($month),
                'isHoliday' => $day->isSunday() || $this->holidayService->isHoliday($day),
                'schedules' => $byDate->get($day->toDateString(), collect()),
            ]);
            $day->addDay();
        }

        return $days->chunk(7);
    }

    public function create(array $data): Schedule
    {
        return Schedule::create($data);
    }

    public function delete(Schedule $schedule): void
    {
        $schedule->delete();
    }
}
