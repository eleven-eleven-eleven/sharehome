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
        //アカウントに保存した色を優先する（ログアウトしても残る）。未保存ならセッション、初期値の順に使う
        $currentThemeKey = auth()->user()?->theme_color ?? session('theme_color', config('theme.default'));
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

            @if (session('messages.success'))
                <div class="alert alert-success" role="alert">{{ session('messages.success') }}</div>
            @endif
            @if (session('messages.warning'))
                <div class="alert alert-warning" role="alert">{{ session('messages.warning') }}</div>
            @endif
            @error('house_name')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror

            @forelse($houses as $house)
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
            {{-- ハウス名（カード）を押すと、そのハウスの管理画面へ進む --}}
            <form method="POST" action="{{ route('admin.houses.choose', $house) }}" style="flex:1 1 auto; min-width:0;">
                @csrf
                <button type="submit" class="card-panel" style="width:100%; text-align:left; border:none; cursor:pointer; display:flex; justify-content:space-between; align-items:center;">
                    <span>
                        <span style="font-size:16px; font-weight:700; color:var(--brand); text-decoration:underline; display:block; overflow-wrap:anywhere;">{{ $house->name }}</span>
                        <span style="font-size:13px; color:var(--text-muted);">{{ $house->address ?: __('app.admin.houses.address_none') }}</span>
                    </span>
                </button>
            </form>
            {{-- 名前の編集ボタン。押すと、今の名前が入った入力欄を表示する --}}
            <form method="POST" action="{{ route('admin.houses.update', $house) }}" class="house-name-form" style="flex-shrink:0;"
                  data-message="{{ __('app.admin.houses.edit_prompt') }}" data-default="{{ $house->name }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="house_name">
                <button type="submit" class="btn btn-brand-outline">{{ __('app.admin.houses.edit') }}</button>
            </form>
            {{-- 削除ボタン。押すとハウス名の入力を求め、一致したときだけ削除する（照合はサーバー側でも行う） --}}
            <form method="POST" action="{{ route('admin.houses.destroy', $house) }}" class="house-name-form" style="flex-shrink:0;"
                  data-message="{{ __('app.admin.houses.delete_confirm', ['name' => $house->name]) }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="house_name">
                <button type="submit" class="btn btn-outline-danger">{{ __('app.admin.houses.delete') }}</button>
            </form>
            </div>
            @empty
            <div class="card-panel" style="color:var(--text-muted);">{{ __('app.admin.houses.empty') }}</div>
            @endforelse

            {{-- 1人の管理者が、複数のワークスペースを作れる --}}
            <a href="{{ route('workspace.create') }}" class="btn btn-brand-outline" style="display:block;">{{ __('app.workspace.new') }}</a>
        </div>
    </div>
    <script>
        //編集・削除ボタン：入力されたハウス名をフォームに入れて送信する
        document.querySelectorAll('.house-name-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var name = prompt(form.dataset.message, form.dataset.default || '');
                //キャンセルされたときは何もしない
                if (name === null) {
                    event.preventDefault();
                    return;
                }
                form.elements.house_name.value = name;
            });
        });
    </script>
  </body>
</html>
