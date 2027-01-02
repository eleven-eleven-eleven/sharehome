{{-- 親ベース
ログイン後すぐに遷移する基本画面の土台ビュー
・サイドバー(Home,Residents,Remindsなど)
・ナビバー(上のログアウトなど記載のバー)
はここで使われる
--}}

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <title>{{ config('app.name') }} - {{ trim(preg_replace('/\s+/', ' ', strip_tags($__env->yieldContent('title')))) }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css" integrity="sha384-zCbKRCUGaJDkqS1kPbPd7TveP5iyJE0EjAuZQTgFLD2ylzuqKfdKlfG/eSrtxUkn" crossorigin="anonymous">
    <link href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
    @php
        $themeColors = config('theme.colors');
        //アカウントに保存した色を優先する（ログアウトしても残る）。未保存ならセッション、初期値の順に使う
        $currentThemeKey = auth()->user()?->theme_color ?? session('theme_color', config('theme.default'));
        $currentTheme = $themeColors[$currentThemeKey] ?? $themeColors[config('theme.default')];
    @endphp
    {{-- ユーザーが選んだテーマカラーでCSS変数を上書きする（dashboard.cssの:root定義より後に読み込まれるため優先される） --}}
    <style>
        :root {
            --brand: {{ $currentTheme['main'] }};
            --brand-dark: {{ $currentTheme['dark'] }};
            --brand-light: {{ $currentTheme['light'] }};
        }
    </style>
    {{-- 左メニューを非表示にしていた場合、画面が描画される前に反映してちらつきを防ぐ --}}
    <script>
      try {
        if (localStorage.getItem('sidebarHidden') === '1') {
          document.documentElement.classList.add('sidebar-hidden');
        }
      } catch (e) {}
    </script>
    @yield('css')
  </head>
  <body>

@include('components.seasonal-transition')

<!-- Header -->
<nav class="navbar navbar-light sticky-top flex-md-nowrap p-0">
  {{-- 左メニューの表示/非表示ボタン（スマホ幅では既存のハンバーガーボタンを使うため表示しない） --}}
  <button type="button" id="sidebar-toggle" class="sidebar-toggle d-none d-md-flex" aria-controls="sidebarMenu" aria-expanded="true" aria-label="{{ __('app.nav.toggle_sidebar') }}" title="{{ __('app.nav.toggle_sidebar') }}">
    <span data-feather="menu"></span>
  </button>
  {{-- スペース名（管理画面では選択中のハウス、それ以外では自分が所属するハウス）。ハウスがない場合はアプリ名を表示する --}}
  @php
    $spaceHouse = request()->routeIs('admin.*')
        ? \App\Models\House::find(session('selected_house_id'))
        : auth()->user()?->house;
    $spaceName = $spaceHouse?->name ?? config('app.name');
  @endphp
  <a class="navbar-brand text-truncate col-md-4 mr-auto px-3" href="{{ route('user.index') }}" title="{{ $spaceName }}">{{ $spaceName }}</a>
  <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-toggle="collapse" data-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
  </button>
  <ul class="navbar-nav px-3" style="flex-direction:row; align-items:center;">
    <li class="nav-item text-nowrap" style="display:flex; align-items:center; gap:4px; margin-right:10px;">
      <a href="{{ route('locale.switch', 'ja') }}"
         style="font-size:12px; font-weight:700; text-decoration:none; padding:2px 8px; border-radius:999px; {{ app()->getLocale() === 'ja' ? 'background:var(--brand); color:#fff;' : 'color:var(--text-muted);' }}">
        JA
      </a>
      <span style="color:var(--border);">|</span>
      <a href="{{ route('locale.switch', 'en') }}"
         style="font-size:12px; font-weight:700; text-decoration:none; padding:2px 8px; border-radius:999px; {{ app()->getLocale() === 'en' ? 'background:var(--brand); color:#fff;' : 'color:var(--text-muted);' }}">
        EN
      </a>
    </li>
    <li class="nav-item text-nowrap" style="position:relative;">
      <details>
        <summary title="{{ __('app.nav.theme_color') }}" style="cursor:pointer; list-style:none; width:28px; height:28px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:var(--brand);">
          <span style="font-size:14px;">🎨</span>
        </summary>
        <div style="position:absolute; top:100%; right:0; z-index:30; background:var(--surface); border:1px solid var(--border); border-radius:8px; box-shadow:var(--shadow); padding:10px; width:max-content;">
            <div style="display:grid; grid-template-columns:repeat(5, 24px); gap:8px;">
                @foreach($themeColors as $key => $color)
                    <a href="{{ route('theme.switch', $key) }}" title="{{ $color['label'] }}"
                       style="width:24px; height:24px; border-radius:50%; background:{{ $color['main'] }}; display:block; {{ $currentThemeKey === $key ? 'box-shadow:0 0 0 2px #fff, 0 0 0 4px ' . $color['main'] . ';' : 'border:1px solid var(--border);' }}">
                    </a>
                @endforeach
            </div>
        </div>
      </details>
    </li>
    <li class="nav-item text-nowrap">
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="nav-link btn btn-link"
                data-toggle="tooltip" title="{{ __('app.nav.logout') }}"
                style="border:none; background:none; padding:.5rem 1rem;">
          <span data-feather="log-out"></span>
        </button>
      </form>
    </li>
  </ul>
</nav>

<!-- Sidebar & Content -->
<div class="container-fluid">
  <div class="row">
<!-- Sidebar -->
@hasSection('sidebar')
  @yield('sidebar')
@else
  @include('components.sidebar')
@endif
<!-- Sidebar end -->
    <main role="main" class="col-md-10 ml-sm-auto px-md-4">
      {{-- hide_titleを指定した画面では見出しを表示しない（titleはブラウザのタブ名にだけ使う） --}}
      @sectionMissing('hide_title')
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">@yield('title')</h1>
      </div>
      @endif
      {{-- 以下<x-alert></x-alert>はLaravelのsession flash messageという機能
      データ登録など行った際に「成功した」というメッセージをsettionに入れる
      →viewにsessionからメッセージを取り出して１回だけ画面に表示する
      --}}
      <x-alert type="info"/>
      <x-alert type="success"/>
      <x-alert type="warning"/>
      <x-alert type="danger"/>
      <h2>@yield('subtitle')</h2>
      <div>
<!-- Content -->
@yield('content')
<!-- Content end -->
      </div>
    </main>
  </div>
</div>
    <!-- Scripts -->
    {{-- CDNからJS読み込み --}}
    {{-- <script>タグはブラウザでJSを実行するためのタグ ※srcタグでファイル指定をすれば外部JSファイルを読み込んで実行できる
    読み込み順序：
    1. jquery（DOM 操作用）
    2. popper.js（Bootstrap が内部で使用）
    3. bootstrap.js（Bootstrap の JS 機能有効化）
    4. feather-icons.js（アイコン表示）
    5. 初期化スクリプト（下記）
    6. @yield('script')（ページ固有の JS）
      --}}
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js" integrity="sha384-DfXdz2htPH0lsSSs5nCTpuj/zy4C+OGpamoFVy38MVBnE+IbbVYUew+OrCXaRkfj" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js" integrity="sha384-9/reFTGAW83EW2RDu2S0VKaIzap3H66lZH81PoYlFhbGU+6BZp6G7niu735Sk7lN" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.min.js" integrity="sha384-VHvPCCyXqtD5DqJeNxl2dtTyhF78xXNXdkwX1CZeRusQfRKp+tA7hAShOK/B/fQ2" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons@4.28.0/dist/feather.min.js"></script>
    <script>
      // https://github.com/feathericons/feather
      // {{-- Feather Icons を SVG に変換 --}}
      feather.replace();

      //マウスを乗せたら出現するツールチップス処理を実装
      //      <Tooltip 初期化>
      //      対象：data-toggle="tooltip" を持つ要素
      //      動作：マウスホバーで title 属性を popup 表示
      $(function () {
        $('[data-toggle="tooltip"]').tooltip();
      });

      //左メニューの表示/非表示を切り替え、ページを移動しても状態が続くようブラウザに保存する
      (function () {
        var root = document.documentElement;
        var button = document.getElementById('sidebar-toggle');
        button.setAttribute('aria-expanded', String(!root.classList.contains('sidebar-hidden')));

        button.addEventListener('click', function () {
          var hidden = root.classList.toggle('sidebar-hidden');
          button.setAttribute('aria-expanded', String(!hidden));
          try { localStorage.setItem('sidebarHidden', hidden ? '1' : '0'); } catch (e) {}
        });
      })();
    </script>
    @yield('script')
    <!-- Scripts end -->
  </body>
</html>
