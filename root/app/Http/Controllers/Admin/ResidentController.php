<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyResidentRequest;
use App\Http\Requests\Admin\StoreResidentAccountRequest;
use App\Http\Requests\Admin\UpdateRoomNumberRequest;
use App\Models\Resident;
use App\Services\Resident\ResidentCount;
use App\Services\Resident\ResidentService;
use Illuminate\Http\Request;

//管理画面：選択中のハウスの住民を一覧・削除する
class ResidentController extends Controller
{
    public function __construct(
        private ResidentService $residentService,
        private ResidentCount $residentCount
    ) {}

    //一覧表示
    public function index(Request $request)
    {
        $floor = $request->query('floor');
        $houseId = session('selected_house_id');

        $residents = $this->residentService->getList(
            $floor !== null && $floor !== '' ? (int) $floor : null,
            $houseId
        );
        $floors = $this->residentService->getFloors($houseId);
        $residentCount = $this->residentCount->getCount($houseId);

        return view('admin.residents.index', compact('residents', 'floor', 'floors', 'residentCount'));
    }

    //選択中のハウスの住民として、ログインアカウントを作成する
    public function store(StoreResidentAccountRequest $request)
    {
        $user = $this->residentService->register($request->validated(), session('selected_house_id'));

        return redirect()->route('admin.residents.index')
            ->with('messages.success', __('app.admin.new_resident.created', ['name' => $user->name]));
    }

    //部屋番号を変更する（選択中のハウスの住民かどうかはUpdateRoomNumberRequestで確認する）
    public function updateRoom(UpdateRoomNumberRequest $request, Resident $resident)
    {
        $this->residentService->updateRoomNumber($resident, $request->validated('room_number'));

        //back()：階数の絞り込みを保ったまま一覧へ戻る
        return back(fallback: route('admin.residents.index'))
            ->with('messages.success', __('app.admin.residents.room_updated', ['name' => $resident->name]));
    }

    //住民をログインアカウントごと削除する（選択中のハウスの住民だけが対象）
    public function destroy(Resident $resident)
    {
        abort_unless($resident->house_id === session('selected_house_id'), 403);

        $this->residentService->deleteMany([$resident->id], $resident->house_id);
        return redirect()->route('admin.residents.index');
    }

    //チェックした住民をログインアカウントごとまとめて削除する（選択中のハウスの住民だけが対象）
    public function bulkDestroy(BulkDestroyResidentRequest $request)
    {
        $count = $this->residentService->deleteMany(
            $request->validated()['resident_ids'],
            session('selected_house_id')
        );

        //back()：絞り込みや検索の条件を保ったまま一覧へ戻る
        return back(fallback: route('admin.residents.index'))
            ->with('messages.success', __('app.admin.residents.bulk_deleted', ['count' => $count]));
    }
}
