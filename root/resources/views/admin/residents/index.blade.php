@extends('layouts.admin')

@section('sidebar')
  @include('components.admin-console-sidebar')
@endsection

@section('title', __('app.admin.residents.title'))
@section('hide_title', '1')

@section('content')

@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

{{-- 招待コード --}}
<div class="card-panel" style="margin:24px 0 16px;">
    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">{{ __('app.admin.invite.title') }}</div>
    <div style="font-size:28px; font-weight:700; letter-spacing:.15em;">{{ $house->invite_code }}</div>
    @if ($house->inviteCodeExpired())
        <div style="font-size:14px; font-weight:600; color:#c62828;">{{ __('app.admin.invite.expired') }}</div>
    @else
        <div style="font-size:14px;">{{ __('app.admin.invite.expires_at', ['date' => $house->invite_code_expires_at->format('Y/m/d H:i')]) }}</div>
    @endif
    <div style="font-size:12px; color:var(--text-muted); margin:4px 0 12px;">{{ __('app.admin.invite.description') }}</div>
    <div style="display:flex; flex-wrap:wrap; gap:8px;">
        <input type="text" id="invite-link" value="{{ route('register', ['code' => $house->invite_code]) }}" readonly aria-label="{{ __('app.admin.invite.link') }}" style="flex:1 1 240px; min-width:0;">
        <button type="button" id="invite-copy" class="btn btn-brand" @disabled($house->inviteCodeExpired()) data-copied="{{ __('app.admin.invite.copied') }}">{{ __('app.admin.invite.copy') }}</button>
        <form action="{{ route('admin.invite_code.reissue') }}" method="POST" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('app.admin.invite.reissue_confirm') }}">
            @csrf
            <button type="submit" class="btn btn-brand-outline">{{ __('app.admin.invite.reissue') }}</button>
        </form>
    </div>
</div>

{{-- LINE通知の設定（ハウスごと）。トークンは秘密情報のため、保存済みでも画面には表示しない --}}
<div class="card-panel" style="margin-bottom:16px;">
    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">{{ __('app.admin.line.title') }}</div>
    <div style="font-size:14px; font-weight:600;">{{ __($house->hasLineSettings() ? 'app.admin.line.status_on' : 'app.admin.line.status_off') }}</div>
    <div style="font-size:12px; color:var(--text-muted); margin:4px 0 12px;">{{ __('app.admin.line.description') }}</div>
    <form action="{{ route('admin.line_settings.update') }}" method="POST" style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
        @csrf
        @method('PATCH')
        <div style="flex:1 1 240px; min-width:0;">
            <label for="line_channel_access_token" style="font-size:13px;">{{ __('app.admin.line.label_token') }}</label>
            <input type="password" id="line_channel_access_token" name="line_channel_access_token" maxlength="1000" autocomplete="new-password" style="width:100%;"
                   placeholder="{{ $house->line_channel_access_token ? __('app.admin.line.token_saved') : '' }}">
        </div>
        <div style="flex:1 1 240px; min-width:0;">
            <label for="line_group_id" style="font-size:13px;">{{ __('app.admin.line.label_group_id') }}</label>
            <input type="text" id="line_group_id" name="line_group_id" value="{{ old('line_group_id', $house->line_group_id) }}" maxlength="100" autocomplete="off" style="width:100%;">
        </div>
        <button type="submit" class="btn btn-brand">{{ __('app.admin.line.submit') }}</button>
    </form>
</div>

{{-- 住民総数カード（半分の幅）と、その右隣の一括削除ボタン --}}
<div style="display:flex; align-items:center; gap:16px; margin-bottom:16px;">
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
            @endif
        </td>
        <td style="font-weight:600;">
            {{ $resident->name }}
        </td>
        <td>{{ $resident->room_number }}</td>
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
    //招待リンクをコピーする（navigator.clipboardはhttpsかlocalhostでしか使えないため、選択してコピーする方法を使う）
    document.getElementById('invite-copy').addEventListener('click', function () {
        document.getElementById('invite-link').select();
        if (document.execCommand('copy')) {
            this.textContent = this.dataset.copied;
        }
    });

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
