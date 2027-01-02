<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkspaceRequest;
use App\Providers\RouteServiceProvider;
use App\Services\Workspace\WorkspaceService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;

//新規ワークスペースの作成（ログイン画面、またはログイン中の管理者のワークスペース選択画面から進む）
class WorkspaceController extends Controller
{
    public function __construct(
        private WorkspaceService $workspaceService
    ) {}

    public function create()
    {
        //ログイン中の一般ユーザーは作成できないため、Homeへ戻す
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            return redirect(RouteServiceProvider::HOME);
        }

        return view('auth.create-workspace');
    }

    //作成したハウスの管理者でログインし、そのまま管理画面へ進む
    public function store(StoreWorkspaceRequest $request)
    {
        $house = $this->workspaceService->create($request->validated(), $request->owner());

        //登録済みの管理者がいない場合は、管理ユーザーも新しく作成されている
        if (! $request->owner()) {
            event(new Registered($house->owner));
        }

        if (! Auth::check()) {
            Auth::login($house->owner);
            $request->session()->regenerate();
        }
        session(['selected_house_id' => $house->id]);

        //住民にすぐ伝えられるよう、招待コードの画面を開く
        return redirect()->route('admin.invite_code.index')
            ->with('messages.success', __('app.workspace.created'));
    }
}
