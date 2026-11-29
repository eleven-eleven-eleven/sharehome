@extends('layouts.admin')
@section('title')
  <div class="card-panel" style="background: var(--brand-light); font-weight:400;">
    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">{{ __('app.residents.index.current_count') }}</div>
    <div style="font-size:28px; font-weight:600; color:var(--text); line-height:1;">
        {{ $residentCount }}<span style="font-size:14px; font-weight:400; color:var(--text-muted);"> {{ __('app.residents.index.unit_people') }}</span>
    </div>
  </div>
@endsection

@section('content')

@php $myResident = auth()->user()->resident; @endphp
@if($myResident)
<div style="margin-bottom:12px;">
    <a href="{{ route('user.residents.edit', $myResident) }}" class="btn btn-brand-outline">
        {{ __('app.residents.index.edit_my_profile') }}
    </a>
</div>
@endif

{{-- ユーザー画面では現住民のみを表示する --}}
<form method="GET" action="{{ url('user/residents') }}" style="display:flex; gap:8px; align-items:center; margin: 0 0 16px;">
    <input type="hidden" name="floor" value="{{ $floor }}">
    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="{{ __('app.residents.index.search_placeholder') }}" style="max-width:260px;">
    <button type="submit" class="btn btn-brand">{{ __('app.residents.index.search') }}</button>

    @if ($keyword || $floor)
        <a href="{{ url('user/residents') }}" class="btn btn-brand-outline">{{ __('app.residents.index.clear') }}</a>
    @endif
</form>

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
                    <form method="GET" action="{{ url('user/residents') }}">
                        <input type="hidden" name="keyword" value="{{ $keyword }}">
                        <div style="display:flex; flex-direction:column; gap:4px;">
                            <button type="submit" name="floor" value="" class="pill-link {{ ($floor === null || $floor === '') ? 'active' : '' }}" style="border:none; background:none; text-align:left; width:100%; cursor:pointer; {{ ($floor === null || $floor === '') ? 'background:var(--brand); color:white;' : '' }}">
                                {{ __('app.residents.index.filter_all') }}
                            </button>
                            @foreach($floors as $f)
                                <button type="submit" name="floor" value="{{ $f }}" class="pill-link" style="border:none; background:none; text-align:left; width:100%; cursor:pointer; {{ (string) $floor === (string) $f ? 'background:var(--brand); color:white;' : '' }}">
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
    </tr>
    @foreach($residents as $resident)
    <tr>
        <td>
            @if($resident->image_path)
                <img src="{{ asset('storage/' . $resident->image_path) }}" class="table-img-thumb">
            @endif
        </td>
        <td><a href="{{ route('user.residents.show', $resident) }}" style="font-weight:600;">{{ $resident->name }}</a></td>
        <td>{{ $resident->room_number }}</td>
        <td>{{ $resident->likes }}</td>
        <td>{{ $resident->cant_eat }}</td>
    </tr>
    @endforeach
</table>
</div>
@endsection