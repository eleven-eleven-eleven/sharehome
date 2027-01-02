@extends('layouts.admin')

@section('sidebar')
  @include('components.admin-console-sidebar')
@endsection

@section('title', __('app.admin.residents.title'))
@section('hide_title', '1')

@section('content')

@if ($errors->has('resident_ids'))
    <div class="alert alert-danger" role="alert">{{ $errors->first('resident_ids') }}</div>
@endif
@if ($errors->room->any())
    <div class="alert alert-danger" role="alert">{{ $errors->room->first() }}</div>
@endif

{{-- 住民総数カード（半分の幅）と、その右隣の一括削除ボタン --}}
<div style="display:flex; align-items:center; gap:16px; margin:24px 0 16px;">
    <div class="card-panel" style="flex:0 0 50%; min-width:0;">
        <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">{{ __('app.residents.index.current_count') }}</div>
        <div style="font-size: 36px; font-weight: 600; color: var(--text); line-height: 1;">
            {{ $residentCount }}<span style="font-size: 16px; font-weight: 400; color: var(--text-muted);"> {{ __('app.residents.index.unit_people') }}</span>
        </div>
    </div>

    {{-- 一括削除フォーム。行ごとの削除フォームと入れ子にできないため、表の中のチェックボックスとはform属性で紐付ける --}}
    <form id="bulk-delete-form" action="{{ route('admin.residents.bulk_destroy') }}" method="POST"
          data-confirm="{{ __('app.admin.residents.bulk_confirm') }}">
        @csrf
        @method('DELETE')
        <button type="submit" id="bulk-delete-button" class="btn btn-outline-danger" disabled>
            {{ __('app.admin.residents.bulk_delete') }} (<span id="bulk-delete-count">0</span>)
        </button>
    </form>
</div>

{{-- 新規住民の作成。見出しを押すと開く（入力エラーで戻ってきたときは開いておく）
     管理者が初期パスワードを決めて本人に伝えるため、パスワードは見える状態で入力する --}}
<details class="card-panel new-resident" @if ($errors->hasAny(['name', 'email', 'password', 'room_number'])) open @endif>
    <summary><span data-feather="user-plus"></span>{{ __('app.admin.new_resident.title') }}</summary>
    <p class="rules-note">{{ __('app.admin.new_resident.description') }}</p>
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul style="margin:0; padding-left:1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form action="{{ route('admin.residents.store') }}" method="POST" autocomplete="off">
        @csrf
        <div class="form-group">
            <label for="resident-name">{{ __('app.admin.new_resident.label_name') }}</label>
            <input type="text" id="resident-name" name="name" value="{{ old('name') }}" maxlength="255" required style="width:100%;">
        </div>
        <div class="form-group">
            <label for="resident-email">{{ __('app.admin.new_resident.label_email') }}</label>
            <input type="email" id="resident-email" name="email" value="{{ old('email') }}" maxlength="255" required style="width:100%;">
        </div>
        <div class="form-group">
            <label for="resident-password">{{ __('app.admin.new_resident.label_password') }}</label>
            <input type="text" id="resident-password" name="password" minlength="8" required spellcheck="false" autocapitalize="off" style="width:100%;">
            <div class="rules-note">{{ __('app.admin.new_resident.password_note') }}</div>
        </div>
        <div class="form-group">
            <label for="resident-room">{{ __('app.admin.new_resident.label_room') }}</label>
            {{-- 一覧の部屋番号でエラーになったときの入力値は、ここには入れない --}}
            <input type="number" id="resident-room" name="room_number" value="{{ $errors->any() ? old('room_number') : '' }}" min="1" max="9999" style="width:100%;">
        </div>
        <div class="rules-actions">
            <button type="submit" class="btn btn-brand">{{ __('app.admin.new_resident.submit') }}</button>
        </div>
    </form>
</details>

<div class="card-panel" style="padding:0;">
<table class="table table-hover" style="margin-bottom:0;">
    <tr>
        <th><input type="checkbox" id="select-all-residents" autocomplete="off" aria-label="{{ __('app.admin.residents.select_all') }}" title="{{ __('app.admin.residents.select_all') }}" @disabled($residents->isEmpty())></th>
        <th style="white-space:nowrap;">{{ __('app.residents.index.col_icon') }}</th>
        <th style="white-space:nowrap;">{{ __('app.residents.index.col_name') }}</th>
        <th style="white-space:nowrap; position:relative;">
            <details>
                <summary style="cursor:pointer; color:inherit; font:inherit; list-style:none;">
                    @if($floor !== null && $floor !== '')
                        {{ __('app.residents.index.room_header_filtered', ['floor' => __('app.residents.index.floor_label', ['n' => $floor])]) }}
                    @else
                        {{ __('app.residents.index.room_header_default') }}
                    @endif
                </summary>
                <div style="position:absolute; top:100%; left:0; z-index:20; background:var(--surface); border:1px solid var(--border); border-radius:8px; box-shadow:var(--shadow); padding:8px; min-width:120px;">
                    <form method="GET" action="{{ route('admin.residents.index') }}">
                        <div style="display:flex; flex-direction:column; gap:4px;">
                            <button type="submit" name="floor" value="" class="pill-link" style="border:none; text-align:left; width:100%; cursor:pointer; {{ ($floor === null || $floor === '') ? 'background:var(--brand); color:white;' : 'background:none;' }}">
                                {{ __('app.residents.index.filter_all') }}
                            </button>
                            @foreach($floors as $f)
                                <button type="submit" name="floor" value="{{ $f }}" class="pill-link" style="border:none; text-align:left; width:100%; cursor:pointer; {{ (string) $floor === (string) $f ? 'background:var(--brand); color:white;' : 'background:none;' }}">
                                    {{ __('app.residents.index.floor_label', ['n' => $f]) }}
                                </button>
                            @endforeach
                        </div>
                    </form>
                </div>
            </details>
        </th>
        <th style="white-space:nowrap;">{{ __('app.residents.index.col_hobby') }}</th>
        <th style="white-space:nowrap;">{{ __('app.residents.index.col_cant_eat') }}</th>
        <th style="white-space:nowrap;"></th>
    </tr>
    @forelse($residents as $resident)
    <tr>
        <td>
            <input type="checkbox" class="resident-checkbox" name="resident_ids[]" value="{{ $resident->id }}" form="bulk-delete-form" autocomplete="off"
                   aria-label="{{ __('app.admin.residents.select_one', ['name' => $resident->name]) }}">
        </td>
        <td>
            @if($resident->image_path)
                <img src="{{ asset('storage/' . $resident->image_path) }}" class="table-img-thumb">
            @else
                {{-- アイコン未登録の住民は、匿名ユーザーのマークを表示する --}}
                <x-anonymous-icon class="table-img-thumb" />
            @endif
        </td>
        <td style="font-weight:600;">
            {{ $resident->name }}
        </td>
        <td>
            {{-- 部屋番号は一覧の中で直接変更する（空にして保存すると未設定に戻る） --}}
            <form action="{{ route('admin.residents.room.update', $resident) }}" method="POST" class="room-form" autocomplete="off">
                @csrf
                @method('PATCH')
                <input type="number" name="room_number" value="{{ $resident->room_number }}" min="1" max="9999"
                       aria-label="{{ __('app.admin.residents.room_of', ['name' => $resident->name]) }}">
                <button type="submit" class="btn btn-sm btn-brand-outline">{{ __('app.admin.residents.room_save') }}</button>
            </form>
        </td>
        <td>{{ $resident->likes }}</td>
        <td>{{ $resident->cant_eat }}</td>
        <td>
            <form action="{{ route('admin.residents.destroy', $resident) }}" method="POST" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('app.admin.residents.delete_confirm', ['name' => $resident->name]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" style="background:none; border:none; padding:0; color:#c62828; cursor:pointer;">{{ __('app.admin.residents.delete') }}</button>
            </form>
        </td>
    </tr>
    @empty
    <tr><td colspan="7" style="color:var(--text-muted);">—</td></tr>
    @endforelse
</table>
</div>
@endsection

@section('script')
<script>
    (function () {
        var form = document.getElementById('bulk-delete-form');
        var selectAll = document.getElementById('select-all-residents');
        var boxes = Array.from(document.querySelectorAll('.resident-checkbox'));

        function checkedCount() {
            return boxes.filter(function (box) { return box.checked; }).length;
        }

        //選択人数に合わせて、ボタンと「すべて選択」の表示を更新する
        function refresh() {
            var count = checkedCount();
            document.getElementById('bulk-delete-count').textContent = count;
            document.getElementById('bulk-delete-button').disabled = count === 0;
            selectAll.checked = count > 0 && count === boxes.length;
            selectAll.indeterminate = count > 0 && count < boxes.length;
        }

        selectAll.addEventListener('change', function () {
            boxes.forEach(function (box) { box.checked = selectAll.checked; });
            refresh();
        });
        boxes.forEach(function (box) { box.addEventListener('change', refresh); });

        form.addEventListener('submit', function (event) {
            if (!confirm(form.dataset.confirm.replace(':count', checkedCount()))) {
                event.preventDefault();
            }
        });
    })();
</script>
@endsection
