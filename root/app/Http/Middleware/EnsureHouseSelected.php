<?php

namespace App\Http\Middleware;

use App\Models\House;
use Closure;
use Illuminate\Http\Request;

//管理画面で、ハウスが選択されていない場合や、削除済みのハウス・管理できないハウスの場合はハウス選択画面へ戻すミドルウェア
class EnsureHouseSelected
{
    public function handle(Request $request, Closure $next)
    {
        $houseId = session('selected_house_id');

        if (! $houseId || ! $request->user()->canManageHouse($houseId) || ! House::whereKey($houseId)->exists()) {
            return redirect()->route('admin.houses.select');
        }

        return $next($request);
    }
}
