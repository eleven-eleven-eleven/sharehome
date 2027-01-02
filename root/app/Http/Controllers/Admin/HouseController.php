<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyHouseRequest;
use App\Http\Requests\Admin\UpdateHouseRequest;
use App\Http\Requests\Admin\UpdateLineSettingsRequest;
use App\Models\House;
use App\Models\User;
use App\Services\Workspace\WorkspaceService;
use Illuminate\Support\Facades\Auth;

//管理者がどのハウスを操作するか選ぶ画面（管理画面の入口）
class HouseController extends Controller
{
    public function __construct(
        private WorkspaceService $workspaceService
    ) {}

    //ハウス選択画面をかえす
    public function select()
    {
        //管理できるハウスだけを表示する
        $houses = auth()->user()->manageableHouses()->orderBy('id')->get();
        return view('admin.houses.select', compact('houses'));
    }

    //選んだハウスをセッションに保存し、住民一覧へ進む
    public function choose(House $house)
    {
        abort_unless(auth()->user()->canManageHouse($house->id), 403);

        session(['selected_house_id' => $house->id]);
        return redirect()->route('admin.residents.index');
    }

    //ハウス名を変更する
    public function update(UpdateHouseRequest $request, House $house)
    {
        $this->workspaceService->rename($house, $request->validated()['house_name']);

        return redirect()->route('admin.houses.select')
            ->with('messages.success', __('app.admin.houses.renamed', ['name' => $house->name]));
    }

    //ハウスを、所属するアカウントや登録データごと削除する
    public function destroy(DestroyHouseRequest $request, House $house)
    {
        $this->workspaceService->delete($house);

        //管理するハウスがなくなったワークスペース作成者は、アカウントも一緒に削除されるため、ログイン画面へ戻す
        $deletesOwnAccount = ! User::whereKey($request->user()->id)->exists();

        $message = __('app.admin.houses.deleted', ['name' => $house->name]);

        if ($deletesOwnAccount) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', $message);
        }

        if (session('selected_house_id') === $house->id) {
            session()->forget('selected_house_id');
        }

        return redirect()->route('admin.houses.select')->with('messages.success', $message);
    }

    //招待コードの画面をかえす
    public function inviteCode()
    {
        return view('admin.invite_code.index', ['house' => House::findOrFail(session('selected_house_id'))]);
    }

    //選択中のハウスの招待コードを再発行する
    public function reissueInviteCode()
    {
        $this->workspaceService->reissueInviteCode(House::findOrFail(session('selected_house_id')));

        return redirect()->route('admin.invite_code.index')
            ->with('messages.success', __('app.admin.invite.reissued'));
    }

    //LINE通知の設定画面をかえす
    public function lineSettings()
    {
        return view('admin.line_settings.index', ['house' => House::findOrFail(session('selected_house_id'))]);
    }

    //選択中のハウスのLINE通知設定を保存する
    public function updateLineSettings(UpdateLineSettingsRequest $request)
    {
        $house = House::findOrFail(session('selected_house_id'));
        $this->workspaceService->updateLineSettings(
            $house,
            $request->validated('line_channel_access_token'),
            $request->validated('line_group_id')
        );

        return redirect()->route('admin.line_settings.index')
            ->with('messages.success', __($house->hasLineSettings() ? 'app.admin.line.saved' : 'app.admin.line.cleared'));
    }
}
