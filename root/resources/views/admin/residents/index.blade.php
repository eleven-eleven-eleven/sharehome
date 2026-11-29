@extends('layouts.admin')

@section('sidebar')
  @include('components.admin-console-sidebar')
@endsection

@section('title')
  <div class="card-panel" style="background: var(--brand-light); font-weight:400;">
    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">{{ $house->name }}</div>
    <div style="font-size:20px; font-weight:700; color:var(--text);">{{ __('app.admin.residents.title') }}</div>
  </div>
@endsection

@section('content')

<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px;">
    <a href="{{ route('admin.residents.create') }}" class="btn btn-brand">
        {{ __('app.admin.residents.new_registration') }}
    </a>
</div>

{{-- All/Current/Oldでフィルタリング --}}
<div style="margin-bottom:16px;">
    @foreach ([
        'all' => __('app.residents.index.filter_all'),
        'current' => __('app.admin.residents.filter_current'),
        'former' => __('app.admin.residents.filter_former'),
    ] as $key => $label)
        <a href="{{ route('admin.residents.index', ['filter' => $key]) }}"
           class="pill-link {{ $filter === $key ? 'active' : '' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('admin.residents.index') }}" style="display:flex; gap:8px; align-items:center; margin: 0 0 16px;">
    <input type="hidden" name="filter" value="{{ $filter }}">
    <input type="hidden" name="floor" value="{{ $floor }}">
    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="{{ __('app.residents.index.search_placeholder') }}" style="max-width:260px;">
    <button type="submit" class="btn btn-brand">{{ __('app.residents.index.search') }}</button>

    @if ($keyword || $floor)
        <a href="{{ route('admin.residents.index', ['filter' => $filter]) }}" class="btn btn-brand-outline">{{ __('app.residents.index.clear') }}</a>
    @endif
</form>

{{-- 住民総数カード --}}
<div class="card-panel" style="margin-bottom: 16px;">
    <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">{{ __('app.residents.index.current_count') }}</div>
    <div style="font-size: 36px; font-weight: 600; color: var(--text); line-height: 1;">
        {{ $residentCount }}<span style="font-size: 16px; font-weight: 400; color: var(--text-muted);"> {{ __('app.residents.index.unit_people') }}</span>
    </div>
</div>

<div class="card-panel" style="padding:0;">
<table class="table table-hover" style="margin-bottom:0;">
    <tr>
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
                        <input type="hidden" name="keyword" value="{{ $keyword }}">
                        <input type="hidden" name="filter" value="{{ $filter }}">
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
            @if($resident->image_path)
                <img src="{{ asset('storage/' . $resident->image_path) }}" class="table-img-thumb">
            @endif
        </td>
        <td style="font-weight:600;">
            {{ $resident->name }}
            @if($resident->moved_out_at)
                <span style="font-size:11px; color:var(--text-muted); font-weight:400;">({{ __('app.residents.show.moved_out', ['date' => $resident->moved_out_at]) }})</span>
            @endif
        </td>
        <td>{{ $resident->room_number }}</td>
        <td>{{ $resident->likes }}</td>
        <td>{{ $resident->cant_eat }}</td>
        <td>
            <form action="{{ route('admin.residents.destroy', $resident) }}" method="POST" onsubmit="return confirm('{{ __('app.admin.residents.delete') }}?')">
                @csrf
                @method('DELETE')
                <button type="submit" style="background:none; border:none; padding:0; color:#c62828; cursor:pointer;">{{ __('app.admin.residents.delete') }}</button>
            </form>
        </td>
    </tr>
    @empty
    <tr><td colspan="6" style="color:var(--text-muted);">—</td></tr>
    @endforelse
</table>
</div>
@endsection
