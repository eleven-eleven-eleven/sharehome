@extends('layouts.admin')

@section('title')
  <div class="card-panel" style="background: var(--brand-light); font-weight:400;">
    @foreach($homeMessages as $index => $message)
    <div style="display:flex; align-items:center; gap:10px; padding:{{ $index === 0 ? '4px' : '10px' }} 0 4px;">
        <span style="font-size:28px;">{{ $message['icon'] }}</span>
        <span style="font-size:15px; font-weight:600; color:var(--text); flex:1;">{{ $message['text'] }}</span>
        @if($message['key'] !== null)
        <a href="{{ route('user.home.dismiss', $message['key']) }}"
            title="{{ __('app.home.done') }}"
            style="width:28px; height:28px; border-radius:50%; border:1px solid var(--brand); background:white; color:var(--brand); font-size:14px; line-height:1; cursor:pointer; flex-shrink:0; display:flex; align-items:center; justify-content:center; text-decoration:none;">
            ✓
        </a>
        @endif
    </div>
    @endforeach
  </div>
@endsection

@php
    // 天気の種類(main)に対応する絵文字アイコン
    $weatherIcon = function (?string $main) {
        return match ($main) {
            'Clear' => '☀️',
            'Clouds' => '☁️',
            'Rain' => '🌧',
            'Drizzle' => '🌦',
            'Thunderstorm' => '⛈',
            'Snow' => '❄️',
            'Mist', 'Fog', 'Haze' => '🌫',
            default => '🌡',
        };
    };
@endphp

@section('content')
<div style="max-width: 420px; margin-top: 1rem;">

  {{-- 新着リマインド --}}
  <div class="card-panel">
    <div style="font-size:14px; font-weight:700; color:var(--text); margin-bottom:12px;">{{ __('app.home.recent_reminds_title') }}</div>

    @forelse($recentReminds as $remind)
    <div style="display:flex; align-items:center; gap:10px; padding:10px 0; {{ ! $loop->last ? 'border-bottom:1px solid var(--border);' : '' }}">
        @if($remind->image_path)
            <img src="{{ asset('storage/' . $remind->image_path) }}" class="table-img-thumb">
        @endif
        <div style="flex:1;">
            <div style="font-size:12px; color:var(--text-muted);">{{ $remind->category }}・{{ $remind->remind_date }}</div>
        </div>
        <button type="button" title="{{ __('app.home.view_detail') }}" data-toggle="modal" data-target="#remind-modal-{{ $remind->id }}"
            style="width:32px; height:32px; border-radius:50%; border:1px solid var(--brand); background:white; color:var(--brand); font-size:16px; line-height:1; cursor:pointer;">
            ✓
        </button>
    </div>

    {{-- リマインド詳細モーダル --}}
    <div class="modal fade" id="remind-modal-{{ $remind->id }}" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius:12px; border:none;">
                <div class="modal-header" style="border-bottom:1px solid var(--border);">
                    <h5 class="modal-title" style="font-weight:700;">{{ $remind->title }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    @if($remind->image_path)
                        <img src="{{ asset('storage/' . $remind->image_path) }}" style="width:100%; border-radius:8px; margin-bottom:12px;">
                    @endif
                    <div style="font-size:12px; color:var(--text-muted); margin-bottom:8px;">{{ $remind->category }}・{{ $remind->remind_date }}</div>
                    <div style="font-size:14px; color:var(--text);">{{ $remind->comment }}</div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--border);">
                    <form action="{{ route('user.reminds.check', $remind) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-brand">{{ __('app.home.done') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div style="font-size:13px; color:var(--text-muted);">{{ __('app.home.no_recent_reminds') }}</div>
    @endforelse
  </div>

  {{-- この先の天気予報 --}}
  <div class="card-panel" style="margin-top: 1rem;">
    <div style="font-size:14px; font-weight:700; color:var(--text); margin-bottom:12px;">{{ __('app.home.forecast_title') }}</div>

    @if(count($forecast))
    <div style="display:flex; gap:8px; overflow-x:auto; padding-bottom:4px;">
      @foreach($forecast as $day)
      <div style="flex:0 0 auto; width:72px; text-align:center; background:var(--brand-light); border-radius:8px; padding:10px 4px;">
        <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">
          {{ \Carbon\Carbon::parse($day['date'])->isToday() ? __('app.home.today') : \Carbon\Carbon::parse($day['date'])->isoFormat('M/D(ddd)') }}
        </div>
        <div style="font-size:26px;">{{ $weatherIcon($day['main']) }}</div>
        <div style="font-size:13px; font-weight:600; color:var(--text); margin-top:4px;">
          {{ $day['temp_max'] }}°
        </div>
        <div style="font-size:12px; color:var(--text-muted);">
          {{ $day['temp_min'] }}°
        </div>
      </div>
      @endforeach
    </div>
    @else
    <div style="font-size:13px; color:var(--text-muted);">{{ __('app.home.forecast_unavailable') }}</div>
    @endif
  </div>

</div>
@endsection
