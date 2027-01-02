@extends('layouts.admin')

@section('title', __('app.nav.home'))
@section('hide_title', '1')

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
<div class="home-main">

  {{-- NEWS（新着リマインド・今月の予定・新規ルール）。見出しのクリックで開閉でき、データがあるグループだけ最初から開いておく --}}
  <div class="card-panel">
    <div class="home-card-title">{{ __('app.home.news_title') }}</div>

    {{-- 新着リマインド --}}
    <details class="home-news-group" @if($recentReminds->isNotEmpty()) open @endif>
    <summary class="home-news-heading">
        {{ __('app.home.recent_reminds_title') }}
        <span class="home-news-arrow"><span data-feather="chevron-down"></span></span>
    </summary>

    @forelse($recentReminds as $remind)
    <div style="display:flex; align-items:center; gap:10px; padding:14px 0; {{ ! $loop->last ? 'border-bottom:1px solid var(--border);' : '' }}">
        @if($remind->image_path)
            <img src="{{ asset('storage/' . $remind->image_path) }}" class="table-img-thumb">
        @endif
        <div style="flex:1;">
            <div style="font-size:14px; color:var(--text-muted);">{{ $remind->category }}・{{ $remind->remind_date }}</div>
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
                    @include('user.reminds._replies')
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
    </details>

    {{-- 今月の予定（終わった日の予定は薄く表示する） --}}
    <details class="home-news-group" @if($monthlySchedules->isNotEmpty()) open @endif>
    <summary class="home-news-heading">
        {{ __('app.home.monthly_schedules_title') }}
        <span class="home-news-arrow"><span data-feather="chevron-down"></span></span>
    </summary>
    @forelse($monthlySchedules as $schedule)
    <div class="home-news-row" @if($schedule->date->lt(today())) style="opacity:.5;" @endif>
        <div class="home-news-date">
            {{ $schedule->date->copy()->locale(app()->getLocale())->isoFormat('M/D (dd)') }}
            <div style="font-size:12px;">{{ $schedule->timeLabel() ?? __('app.schedules.all_day') }}</div>
        </div>
        <div class="home-news-text">{{ $schedule->title }}</div>
    </div>
    @empty
    <div style="font-size:13px; color:var(--text-muted);">{{ __('app.home.no_monthly_schedules') }}</div>
    @endforelse
    </details>

    {{-- 新規ルール（直近30日以内に追加され、まだチェックしていないもの） --}}
    <details class="home-news-group" @if($recentRules->isNotEmpty()) open @endif>
    <summary class="home-news-heading">
        {{ __('app.home.recent_rules_title') }}
        <span class="home-news-arrow"><span data-feather="chevron-down"></span></span>
    </summary>
    @forelse($recentRules as $rule)
    <div class="home-news-row">
        <div class="home-news-date">{{ $rule->created_at->format('n/j') }}</div>
        <div class="home-news-text">
            <div style="font-size:12px; color:var(--text-muted);">{{ $rule->category }}</div>
            {{ $rule->content }}
        </div>
        <form action="{{ route('user.house_rules.check', $rule) }}" method="POST">
            @csrf
            @method('PATCH')
            <button type="submit" title="{{ __('app.home.done') }}" aria-label="{{ __('app.home.done') }}"
                style="width:32px; height:32px; border-radius:50%; border:1px solid var(--brand); background:white; color:var(--brand); font-size:16px; line-height:1; cursor:pointer;">
                ✓
            </button>
        </form>
    </div>
    @empty
    <div style="font-size:13px; color:var(--text-muted);">{{ __('app.home.no_recent_rules') }}</div>
    @endforelse
    </details>
  </div>

  {{-- この先の天気予報 --}}
  <div class="card-panel" style="margin-top: 1.5rem;">
    <div class="home-card-title">{{ __('app.home.forecast_title') }}</div>

    @if(count($forecast))
    <div style="display:flex; gap:8px; overflow-x:auto; padding-bottom:4px;">
      @foreach($forecast as $day)
      <div style="flex:1 0 80px; text-align:center; background:var(--brand-light); border-radius:8px; padding:16px 4px;">
        <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">
          {{ \Carbon\Carbon::parse($day['date'])->isToday() ? __('app.home.today') : \Carbon\Carbon::parse($day['date'])->isoFormat('M/D(ddd)') }}
        </div>
        <div style="font-size:36px;">{{ $weatherIcon($day['main']) }}</div>
        <div style="font-size:16px; font-weight:600; color:var(--text); margin-top:4px;">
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

@section('script')
    @include('user.reminds._replies_script')
@endsection
