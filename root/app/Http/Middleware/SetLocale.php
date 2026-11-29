<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

//セッションに保存された言語設定(ja/en)をリクエストごとに適用するミドルウェア
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale', config('app.locale'));

        if (in_array($locale, ['ja', 'en'])) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
