<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkspaceRequest;
use App\Services\Workspace\WorkspaceService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;

//ログイン画面から進む、新規ワークスペースの作成
class WorkspaceController extends Controller
{
    public function __construct(
        private WorkspaceService $workspaceService
    ) {}

    public function create()
    {
        return view('auth.create-workspace');
    }

    //作成した管理ユーザーでログインし、そのまま管理画面へ進む
    public function store(StoreWorkspaceRequest $request)
    {
        $user = $this->workspaceService->create($request->validated());

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();
        session(['selected_house_id' => $user->house_id]);

        return redirect()->route('admin.residents.index')
            ->with('messages.success', __('app.workspace.created'));
    }
}
