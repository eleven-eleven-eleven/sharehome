<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ParsesMonth;
use App\Http\Requests\ReactScheduleRequest;
use App\Http\Requests\StoreScheduleRequest;
use App\Models\Schedule;
use App\Services\Schedule\ScheduleService;
use Illuminate\Http\Request;

//ハウスの住民で共有するカレンダー
class ScheduleController extends Controller
{
    use ParsesMonth;

    public function __construct(
        private ScheduleService $scheduleService
    ) {}

    //カレンダー画面をかえす（?month=2026-12 の形で表示する月を指定する）
    public function index(Request $request)
    {
        $month = $this->monthFrom($request);

        //ユーザー画面は自分が所属するハウスのデータのみを表示する
        $schedules = $this->scheduleService->getMonthly($month, auth()->user()->house_id);
        $weeks = $this->scheduleService->buildWeeks($month, $schedules);

        return view('user.schedules.index', compact('month', 'schedules', 'weeks'));
    }

    //予定を登録し、その予定がある月のカレンダーを表示する
    public function store(StoreScheduleRequest $request)
    {
        $schedule = $this->scheduleService->create([
            ...$request->validated(),
            'user_id' => auth()->id(),
            'house_id' => auth()->user()->house_id,
        ]);

        return redirect()
            ->route('user.schedules.index', ['month' => $schedule->date->format('Y-m')])
            ->with('messages.success', __('app.schedules.created'));
    }

    //リアクションを付ける・切り替える・外す（画面のJSからはJSONで、JSなしの場合は通常のフォーム送信で呼ばれる）
    public function react(ReactScheduleRequest $request, Schedule $schedule)
    {
        //自分が所属するハウスの予定でなければ処理を中断する
        if ($schedule->house_id !== $request->user()->house_id) {
            abort(403);
        }

        $this->scheduleService->toggleReaction($schedule, $request->user(), $request->validated('reaction'));

        if (! $request->expectsJson()) {
            return redirect()->route('user.schedules.index', ['month' => $schedule->date->format('Y-m')]);
        }

        //更新後のボタン一式をHTMLで返し、画面側でそのまま差し替える
        $schedule->load('reactions.user.resident');

        return response()->json(['html' => view('user.schedules._reactions', compact('schedule'))->render()]);
    }

    //予定を削除する（登録した本人のみ）
    public function destroy(Schedule $schedule)
    {
        if ($schedule->user_id !== auth()->id()) {
            abort(403);
        }

        $month = $schedule->date->format('Y-m');
        $this->scheduleService->delete($schedule);

        return redirect()
            ->route('user.schedules.index', ['month' => $month])
            ->with('messages.success', __('app.schedules.deleted'));
    }
}
