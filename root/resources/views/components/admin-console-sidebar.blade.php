<nav id="sidebarMenu" class="col-md-2 d-md-block sidebar collapse">
  <div class="sidebar-sticky pt-3">
  <ul class="nav flex-column">

    {{-- Residents --}}
    <li class="nav-item">
      <a class="nav-link{{ request()->route()->named('admin.residents.index') ? ' active' : '' }}"
        href="{{ route('admin.residents.index') }}">
        <span data-feather="user"></span>{{ __('app.nav.residents') }}</a>
    </li>

    {{-- Rules（資料の登録） --}}
    <li class="nav-item">
      <a class="nav-link{{ request()->route()->named('admin.rules.*') ? ' active' : '' }}"
        href="{{ route('admin.rules.index') }}">
        <span data-feather="book-open"></span>{{ __('app.nav.rules') }}</a>
    </li>

  </ul>

  {{-- 左カードの一番下：ワークスペース（ハウス）の選択画面に戻る --}}
  <div class="sidebar-bottom">
    <a class="btn btn-brand-outline" href="{{ route('admin.houses.select') }}">{{ __('app.nav.back_to_workspaces') }}</a>
  </div>
</div>
</nav>
