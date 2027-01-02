@extends('layouts.admin')
@section('title', __('app.reminds.index.title'))
@section('hide_title', '1')

@php
    $locale = app()->getLocale();
    //月やカテゴリを切り替えても、もう一方の選択を保ったままにするためのURL
    $url = fn ($targetMonth, $targetCategory) => route('user.reminds.index', array_filter([
        'month' => $targetMonth->format('Y-m'),
        'category' => $targetCategory,
    ]));
@endphp

@section('content')
<div class="remind-list">
    {{-- 月の切り替え（リマインドは登録日で記録されるため、今月より先には進めない） --}}
    <div class="remind-month-nav">
        <a href="{{ $url($month->copy()->subMonth(), $category) }}" class="btn btn-brand-outline">‹ {{ __('app.reminds.index.prev_month') }}</a>
        <span class="schedule-month">{{ $month->copy()->locale($locale)->isoFormat(__('app.schedules.month_format')) }}</span>
        @if ($month->lt(now()->startOfMonth()))
            <a href="{{ $url($month->copy()->addMonth(), $category) }}" class="btn btn-brand-outline">{{ __('app.reminds.index.next_month') }} ›</a>
        @else
            <span class="btn btn-brand-outline disabled" aria-disabled="true">{{ __('app.reminds.index.next_month') }} ›</span>
        @endif
    </div>

    {{-- カテゴリの絞り込み --}}
    <div class="remind-categories">
        <a href="{{ $url($month, null) }}" class="pill-link {{ $category ? '' : 'active' }}">{{ __('app.reminds.index.all') }}</a>
        @foreach ($categories as $cat)
            <a href="{{ $url($month, $cat) }}" class="pill-link {{ $category === $cat ? 'active' : '' }}">{{ $cat }}</a>
        @endforeach
    </div>

    <div class="card-panel remind-list-card">
        @forelse ($reminds as $remind)
            <div class="remind-item">
                @if ($remind->image_path)
                    <img src="{{ asset('storage/' . $remind->image_path) }}" alt="" class="remind-item-image">
                @else
                    <div class="remind-item-image remind-item-noimage"><span data-feather="bell"></span></div>
                @endif
                <div class="remind-item-body">
                    <div class="remind-item-meta">
                        <span class="remind-item-category">{{ $remind->category }}</span>
                        {{ \Carbon\Carbon::parse($remind->remind_date)->locale($locale)->isoFormat('M/D (dd)') }}
                    </div>
                    <div class="remind-item-title">{{ $remind->title }}</div>
                    <div class="remind-item-comment">{{ $remind->comment }}</div>
                    @include('user.reminds._replies')
                </div>
            </div>
        @empty
            <div class="remind-empty">{{ __('app.reminds.index.no_reminds') }}</div>
        @endforelse
    </div>
</div>
@endsection

@section('script')
    @include('user.reminds._replies_script')
@endsection
