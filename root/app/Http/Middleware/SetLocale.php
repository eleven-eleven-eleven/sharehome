<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

//選ばれた言語設定(ja/en)をリクエストごとに適用するミドルウェア
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        //アカウントに保存した言語を優先する（ログアウトしても残る）。未保存ならセッション、初期値の順に使う
        $locale = $request->user()?->locale ?? session('locale', config('app.locale'));

        if (in_array($locale, ['ja', 'en'])) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
