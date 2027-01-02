<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

//新規ワークスペースの作成。ログイン前の人と、ログイン中の管理者が使う（一般ユーザーは作成できない）
Route::get('workspaces/create', [WorkspaceController::class, 'create'])
            ->name('workspace.create');

//大量作成とパスワードの総当たりを防ぐため回数を制限する
Route::post('workspaces', [WorkspaceController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('workspace.store');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
                ->name('register');

    //招待コードの総当たりを防ぐため回数を制限する
    Route::post('register', [RegisteredUserController::class, 'store'])
                ->middleware('throttle:10,1');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
                ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    //デモアカウントの作成。1つのIPアドレスから1時間に10回まで（末尾のdemoは、他の回数制限と別に数えるための名前）
    Route::post('demo/{role}', [DemoLoginController::class, 'store'])
                ->whereIn('role', ['user', 'admin'])
                ->middleware('throttle:10,60,demo')
                ->name('demo.store');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
                ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
                ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
                ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
                ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
                ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
                ->middleware(['signed', 'throttle:6,1'])
                ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
                ->middleware('throttle:6,1')
                ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
                ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
                ->name('logout');
});
