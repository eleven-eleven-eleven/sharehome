<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Demo\DemoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

//ログイン画面のボタンから、登録なしで試せるデモアカウントを作成してログインする
class DemoLoginController extends Controller
{
    public function __construct(
        private DemoService $demoService
    ) {}

    //$role: user / admin（それ以外はルートの定義で404になる）
    public function store(Request $request, string $role): RedirectResponse
    {
        $user = $this->demoService->create($role);

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            //ハウスの選択を省略し、すぐに管理画面を見られるようにする
            session(['selected_house_id' => $user->house_id]);
        }

        return redirect()->route($user->isAdmin() ? 'admin.residents.index' : 'user.index')
            ->with('messages.success', __('auth.demo_started', ['hours' => DemoService::VALID_HOURS]));
    }
}
