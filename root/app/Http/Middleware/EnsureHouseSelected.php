<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

//管理画面で、ハウスが選択されていない場合はハウス選択画面へ戻すミドルウェア
class EnsureHouseSelected
{
    public function handle(Request $request, Closure $next)
    {
        if (! session('selected_house_id')) {
            return redirect()->route('admin.houses.select');
        }

        return $next($request);
    }
}
