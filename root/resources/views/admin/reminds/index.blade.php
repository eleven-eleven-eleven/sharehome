@extends('layouts.admin')

@section('sidebar')
  @include('components.admin-console-sidebar')
@endsection

@section('title')
  <div class="card-panel" style="background: var(--brand-light); font-weight:400;">
    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">{{ $house->name }}</div>
    <div style="font-size:20px; font-weight:700; color:var(--text);">{{ __('app.admin.reminds.title') }}</div>
  </div>
@endsection

@section('content')
<div style="margin-bottom:20px;">
    <form method="GET" action="{{ route('admin.reminds.index') }}" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
        <input type="hidden" name="category" value="{{ $category }}">
        <input type="text" name="keyword" value="{{ $keyword }}" placeholder="{{ __('app.reminds.index.search_placeholder') }}" style="max-width:220px;">
        <button type="submit" class="btn btn-brand-outline">{{ __('app.reminds.index.search') }}</button>

        @if($keyword || $category)
            <a href="{{ route('admin.reminds.index') }}" class="btn btn-brand-outline">{{ __('app.reminds.index.clear') }}</a>
        @endif
    </form>
</div>

<h5 class="mb-3">
    @if($keyword)
        {{ __('app.reminds.index.search_results', ['keyword' => $keyword]) }}
    @elseif($category)
        {{ $category }}
    @else
        {{ __('app.reminds.index.recent_title') }}
    @endif
</h5>

<div class="card-panel" style="padding:0;">
<table class="table table-hover" style="margin-bottom:0;">
    <tr>
        <th>{{ __('app.reminds.index.col_image') }}</th><th>{{ __('app.reminds.index.col_date') }}</th><th>{{ __('app.reminds.index.col_title') }}</th>
        <th style="position:relative; white-space:nowrap;">
            <details>
                <summary style="cursor:pointer; color:inherit; font:inherit; list-style:none;">
                    {{ __('app.reminds.index.col_category') }}{{ $category ? "：{$category}" : '' }} ▾
                </summary>
                <div style="position:absolute; top:100%; left:0; z-index:20; background:var(--surface); border:1px solid var(--border); border-radius:8px; box-shadow:var(--shadow); padding:8px; min-width:160px;">
                    <form method="GET" action="{{ route('admin.reminds.index') }}">
                        <input type="hidden" name="keyword" value="{{ $keyword }}">
                        <div style="display:flex; flex-direction:column; gap:4px;">
                            <button type="submit" name="category" value="" class="pill-link" style="border:none; text-align:left; width:100%; cursor:pointer; {{ ! $category ? 'background:var(--brand); color:white;' : 'background:none;' }}">
                                {{ __('app.reminds.index.all_recent') }}
                            </button>
                            @foreach($categories as $cat)
                                <button type="submit" name="category" value="{{ $cat }}" class="pill-link" style="border:none; text-align:left; width:100%; cursor:pointer; {{ $category === $cat ? 'background:var(--brand); color:white;' : 'background:none;' }}">
                                    {{ $cat }}
                                </button>
                            @endforeach
                        </div>
                    </form>
                </div>
            </details>
        </th>
    </tr>
    @forelse($reminds as $remind)
    <tr>
        <td>
            @if($remind->image_path)
                <img src="{{ asset('storage/' . $remind->image_path) }}" class="table-img-thumb">
            @else
                <div class="table-img-placeholder">{!! nl2br(e(__('app.reminds.index.no_image'))) !!}</div>
            @endif
        </td>
        <td>{{ $remind->remind_date }}</td>
        <td style="font-weight:600;">{{ $remind->title }}</td>
        <td>{{ $remind->category }}</td>
    </tr>
    @empty
    <tr><td colspan="4" style="color:var(--text-muted);">{{ __('app.reminds.index.no_reminds') }}</td></tr>
    @endforelse
</table>
</div>

@if($reminds instanceof \Illuminate\Contracts\Pagination\Paginator)
    {{ $reminds->links() }}
@endif
@endsection
