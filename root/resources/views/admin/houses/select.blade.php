<!doctype html>
{{-- 管理画面の入口：ハウスを選ぶまではサイドバーを持たない独立ページ --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} - {{ __('app.admin.houses.title') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css" integrity="sha384-zCbKRCUGaJDkqS1kPbPd7TveP5iyJE0EjAuZQTgFLD2ylzuqKfdKlfG/eSrtxUkn" crossorigin="anonymous">
    <link href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
    @php
        $themeColors = config('theme.colors');
        $currentThemeKey = session('theme_color', config('theme.default'));
        $currentTheme = $themeColors[$currentThemeKey] ?? $themeColors[config('theme.default')];
    @endphp
    <style>
        :root {
            --brand: {{ $currentTheme['main'] }};
            --brand-dark: {{ $currentTheme['dark'] }};
            --brand-light: {{ $currentTheme['light'] }};
        }
    </style>
  </head>
  <body>
    @include('components.seasonal-transition')
    <div style="min-height:100vh; display:flex; flex-direction:column; align-items:center; padding:48px 16px; background:var(--bg);">
        <div style="width:100%; max-width:640px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
                <h1 style="margin:0;">{{ __('app.admin.houses.title') }}</h1>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-brand-outline">{{ __('app.nav.logout') }}</button>
                </form>
            </div>

            @forelse($houses as $house)
            <form method="POST" action="{{ route('admin.houses.choose', $house) }}" style="margin-bottom:16px;">
                @csrf
                <button type="submit" class="card-panel" style="width:100%; text-align:left; border:none; cursor:pointer; display:flex; justify-content:space-between; align-items:center;">
                    <span>
                        <span style="font-size:16px; font-weight:700; color:var(--text); display:block;">{{ $house->name }}</span>
                        <span style="font-size:13px; color:var(--text-muted);">{{ $house->address ?: __('app.admin.houses.address_none') }}</span>
                    </span>
                    <span class="btn btn-brand" style="pointer-events:none;">{{ __('app.admin.houses.choose') }}</span>
                </button>
            </form>
            @empty
            <div class="card-panel" style="color:var(--text-muted);">No houses found.</div>
            @endforelse
        </div>
    </div>
  </body>
</html>
