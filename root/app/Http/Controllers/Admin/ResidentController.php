<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreResidentRequest;
use App\Models\House;
use App\Models\Resident;
use App\Services\Resident\ResidentCount;
use App\Services\Resident\ResidentService;
use Illuminate\Http\Request;

//管理画面：選択中のハウスの住民を一覧・作成・削除する
class ResidentController extends Controller
{
    public function __construct(
        private ResidentService $residentService,
        private ResidentCount $residentCount
    ) {}

    //一覧表示（現住民・旧住民どちらも表示できる）
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all');
        $keyword = $request->query('keyword');
        $floor = $request->query('floor');
        $houseId = session('selected_house_id');

        $residents = $this->residentService->getList(
            $filter,
            $keyword,
            $floor !== null && $floor !== '' ? (int) $floor : null,
            $houseId
        );
        $floors = $this->residentService->getFloors($houseId);
        $residentCount = $this->residentCount->getCount($houseId);
        $house = House::find($houseId);

        return view('admin.residents.index', compact('residents', 'filter', 'keyword', 'floor', 'floors', 'residentCount', 'house'));
    }

    //登録フォーム画面をかえす
    public function create()
    {
        return view('admin.residents.create');
    }

    //新規住民を登録する（選択中のハウスに所属させる。user_idは紐付けない）
    public function store(StoreResidentRequest $request)
    {
        $validated = $request->validated();

        $this->residentService->create(
            data: [
                ...collect($validated)->except(['image', 'photos'])->toArray(),
                'house_id' => session('selected_house_id'),
            ],
            image: $request->file('image'),
            photos: $request->file('photos', []),
        );

        return redirect()->route('admin.residents.index');
    }

    //住民を削除する（所有者チェックなし。管理者操作のため）
    public function destroy(Resident $resident)
    {
        $this->residentService->delete($resident);
        return redirect()->route('admin.residents.index');
    }
}
