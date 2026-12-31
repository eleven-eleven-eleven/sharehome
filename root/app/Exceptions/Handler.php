<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'line_channel_access_token',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        //419（CSRFトークンの不一致）：別のタブでのログイン・ログアウト後に、古い画面から送信すると起こる
        //送信された処理は実行せず、エラー画面の代わりに新しいトークンを持つ画面へ案内する
        $this->renderable(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null; //nullを返すとLaravel標準のエラー処理に進む
            }

            $user = $request->user();

            if (! $user) {
                return redirect()->route('login')
                    ->withInput($request->only('email', 'login_type'))
                    ->with('status', __('auth.page_expired'));
            }

            //同じブラウザで同時にログインできるのは1アカウントだけなので、今のアカウントを伝える
            return redirect()->route($user->isAdmin() ? 'admin.houses.select' : 'user.index')
                ->with('messages.warning', __('auth.page_expired_logged_in', ['name' => $user->name]));
        });
    }
}
