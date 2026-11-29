<?php
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RemindController;
use App\Http\Controllers\HouseRuleQAController;
use App\Http\Controllers\Admin\HouseController as AdminHouseController;
use App\Http\Controllers\Admin\ResidentController as AdminResidentController;
use App\Http\Controllers\Admin\RemindController as AdminRemindController;
use App\Http\Middleware\EnsureHouseSelected;

//ログイン中のユーザーが自分のプロフィールを操作するためのルール定義
Route::middleware('auth')->group(function () {
//このルートにauthというミドルウェアを通す
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

//ログアウト後の画面遷移
Route::get('/', function () {
    return redirect()->route('login');
});

//言語切替（日本語/英語）。セッションに保存し、SetLocaleミドルウェアで以降のリクエストに適用する
Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['ja', 'en'])) {
        session(['locale' => $locale]);
    }
    return back();
})->name('locale.switch');

//テーマカラー切替。セッションに保存し、レイアウトのCSS変数に反映する
Route::get('/theme/{color}', function (string $color) {
    if (array_key_exists($color, config('theme.colors'))) {
        session(['theme_color' => $color]);
    }
    return back();
})->name('theme.switch');

//一般ユーザー用ルート
Route::middleware('auth')->prefix('user')->name('user')->group(function () {

    Route::get('',[HomeController::class,'index'])->name('.index');

    //Home画面のお知らせメッセージのチェック（次の発生タイミングまで再表示しない）
    Route::get('home/dismiss/{key}', function (string $key) {
        $dismissed = session('dismissed_home_messages', []);
        if (! in_array($key, $dismissed, true)) {
            $dismissed[] = $key;
        }
        session(['dismissed_home_messages' => $dismissed]);
        return redirect()->route('user.index');
    })->name('.home.dismiss');

    Route::prefix('residents')->name('.residents')->controller(ResidentController::class)->group(function () {
        Route::get('', 'index')->name('.index');    //一覧画面ルート
        //get():第一引数がURLパス,第二引数にメソッド
        Route::get('{resident}', 'show')->name('.show');
        Route::patch('{resident}', 'update')->name('.update');
        Route::delete('{resident}', 'destroy')->name('.destroy');
        Route::get('{resident}/edit', 'edit')->name('.edit');
    });

    Route::prefix('reminds')->name('.reminds')->controller(RemindController::class)->group(function(){
        Route::get('','index')->name('.index');
        Route::get('create','create')->name('.create');
        Route::post('','store')->name('.store');
        Route::delete('{remind}','destroy')->name('.destroy');
        Route::patch('{remind}/check','check')->name('.check');
    });
    Route::prefix('house_qa')->name('.house_qa')->controller(HouseRuleQAController::class)->group(function(){
        Route::get('','index')->name('.index');
        Route::post('','ask')->name('.ask');
    });

});

//管理者用ルート（ハウス選択 → 住民/リマインド管理）
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin')->group(function () {
    Route::get('houses', [AdminHouseController::class, 'select'])->name('.houses.select');
    Route::post('houses/{house}/select', [AdminHouseController::class, 'choose'])->name('.houses.choose');

    Route::middleware(EnsureHouseSelected::class)->group(function () {
        Route::prefix('residents')->name('.residents')->controller(AdminResidentController::class)->group(function () {
            Route::get('', 'index')->name('.index');
            Route::get('create', 'create')->name('.create');
            Route::post('', 'store')->name('.store');
            Route::delete('{resident}', 'destroy')->name('.destroy');
        });

        Route::prefix('reminds')->name('.reminds')->controller(AdminRemindController::class)->group(function () {
            Route::get('', 'index')->name('.index');
        });
    });
});

require __DIR__.'/auth.php';
//requireはPHP組み込み構文で別ファイルの中身をそのまま展開する
//ログインのルーティングはここで行われる    http://localhost/loginはauth.phpでルーティングされる