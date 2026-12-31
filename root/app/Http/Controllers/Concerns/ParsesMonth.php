<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use Illuminate\Http\Request;

//月を切り替える画面（スケジュール・リマインド）で共通して使う処理
trait ParsesMonth
{
    //?month=2026-12 の形で指定された月の1日を返す。形式が正しくない場合は今月にする
    private function monthFrom(Request $request): Carbon
    {
        $input = $request->query('month');

        return is_string($input) && preg_match('/\A20\d{2}-(0[1-9]|1[0-2])\z/', $input)
            ? Carbon::parse($input.'-01')
            : now()->startOfMonth();
    }
}
