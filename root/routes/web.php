<?php
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RemindController;
use App\Http\Controllers\RemindCategoryController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\HouseRuleController;
use App\Http\Controllers\HouseRuleQAController;
use App\Http\Controllers\Admin\HouseController as AdminHouseController;
use App\Http\Controllers\Admin\HouseDocumentController;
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

//言語切替（日本語/英語）。次回ログイン時も同じ言語になるようアカウントにも保存し、SetLocaleミドルウェアで以降のリクエストに適用する
Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['ja', 'en'])) {
        session(['locale' => $locale]);
        //未ログインの場合はnullになるため、?->で何もしない
        auth()->user()?->update(['locale' => $locale]);
    }
    return back();
})->name('locale.switch');

//テーマカラー切替。次回ログイン時も同じ色になるようアカウントにも保存し、レイアウトのCSS変数に反映する
Route::get('/theme/{color}', function (string $color) {
    if (array_key_exists($color, config('theme.colors'))) {
        session(['theme_color' => $color]);
        //未ログインの場合はnullになるため、?->で何もしない
        auth()->user()?->update(['theme_color' => $color]);
    }
    return back();
})->name('theme.switch');

//一般ユーザー用ルート
Route::middleware('auth')->prefix('user')->name('user')->group(function () {

    Route::get('',[HomeController::class,'index'])->name('.index');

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
        //匿名の返信（連続投稿を防ぐため、1人1分に10回まで）
        Route::post('{remind}/replies','reply')->middleware('throttle:10,1')->name('.reply');
    });
    //リマインドとルールで共用するカテゴリ（同じハウスのユーザーなら誰でも追加・削除できる）
    Route::prefix('remind_categories')->name('.reminds.categories')->controller(RemindCategoryController::class)->group(function () {
        Route::post('', 'store')->name('.store');
        Route::delete('{category}', 'destroy')->name('.destroy');
    });
    //カレンダー（ログイン中のユーザーなら誰でも予定を追加できる）
    Route::prefix('schedules')->name('.schedules')->controller(ScheduleController::class)->group(function () {
        Route::get('', 'index')->name('.index');
        Route::post('', 'store')->name('.store');
        Route::delete('{schedule}', 'destroy')->name('.destroy');
        Route::post('{schedule}/reactions', 'react')->name('.react');    //リアクション（1人1つまで）
    });

    //ルールの閲覧・追加・削除
    Route::prefix('house_rules')->name('.house_rules')->controller(HouseRuleController::class)->group(function () {
        Route::get('', 'index')->name('.index');
        Route::post('', 'store')->name('.store');
        Route::delete('{houseRule}', 'destroy')->name('.destroy');
        Route::patch('{houseRule}/check', 'check')->name('.check');
    });

    //LLM質問機能
    Route::prefix('house_qa')->name('.house_qa')->controller(HouseRuleQAController::class)->group(function(){
        Route::get('','index')->name('.index');
        //APIの利用料がかかるため、1人あたりの回数を制限する（1分に10回まで）
        Route::post('','ask')->middleware('throttle:10,1')->name('.ask');
    });

});

//管理者用ルート（ハウス選択 → 住民/リマインド管理）
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin')->group(function () {
    Route::get('houses', [AdminHouseController::class, 'select'])->name('.houses.select');
    Route::post('houses/{house}/select', [AdminHouseController::class, 'choose'])->name('.houses.choose');
    Route::patch('houses/{house}', [AdminHouseController::class, 'update'])->name('.houses.update');
    Route::delete('houses/{house}', [AdminHouseController::class, 'destroy'])->name('.houses.destroy');

    Route::middleware(EnsureHouseSelected::class)->group(function () {
        Route::get('invite-code', [AdminHouseController::class, 'inviteCode'])->name('.invite_code.index');
        Route::post('invite-code', [AdminHouseController::class, 'reissueInviteCode'])->name('.invite_code.reissue');
        Route::get('line-settings', [AdminHouseController::class, 'lineSettings'])->name('.line_settings.index');
        Route::patch('line-settings', [AdminHouseController::class, 'updateLineSettings'])->name('.line_settings.update');

        Route::prefix('residents')->name('.residents')->controller(AdminResidentController::class)->group(function () {
            Route::get('', 'index')->name('.index');
            Route::post('', 'store')->name('.store');    //新規住民の作成
            Route::delete('', 'bulkDestroy')->name('.bulk_destroy');    //チェックした住民をまとめて削除
            Route::patch('{resident}/room', 'updateRoom')->name('.room.update');    //部屋番号の変更
            Route::delete('{resident}', 'destroy')->name('.destroy');
        });

        //資料（住民規約・ゴミの分別表など）の登録
        Route::prefix('rules')->name('.rules')->controller(HouseDocumentController::class)->group(function () {
            Route::get('', 'index')->name('.index');
            Route::post('', 'store')->name('.store');
            Route::patch('answer-instructions', 'updateAnswerInstructions')->name('.answer_instructions.update');
            Route::delete('{document}', 'destroy')->name('.destroy');
        });

        Route::prefix('reminds')->name('.reminds')->controller(AdminRemindController::class)->group(function () {
            Route::get('', 'index')->name('.index');
        });
    });
});

require __DIR__.'/auth.php';
//requireはPHP組み込み構文で別ファイルの中身をそのまま展開する
//ログインのルーティングはここで行われる    http://localhost/loginはauth.phpでルーティングされる