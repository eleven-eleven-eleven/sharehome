<nav id="sidebarMenu" class="col-md-2 d-md-block sidebar collapse">
  <div class="sidebar-sticky pt-3">
  <ul class="nav flex-column">

    {{-- Residents --}}
    <li class="nav-item">
      <a class="nav-link{{ request()->route()->named('admin.residents.index') ? ' active' : '' }}"
        href="{{ route('admin.residents.index') }}">
        <span data-feather="user"></span>{{ __('app.nav.residents') }}</a>
    </li>

    {{-- Remind --}}
    <li class="nav-item">
        <a class="nav-link{{ request()->route()->named('admin.reminds.index') ? ' active' : '' }}"
          href="{{ route('admin.reminds.index') }}">
          <span data-feather="bell"></span>{{ __('app.nav.remind') }}</a>
    </li>

    {{-- ハウス切替 --}}
    <li class="nav-item">
        <a class="nav-link{{ request()->route()->named('admin.houses.select') ? ' active' : '' }}"
          href="{{ route('admin.houses.select') }}">
          <span data-feather="repeat"></span>{{ __('app.nav.switch_house') }}</a>
    </li>

  </ul>
</div>
</nav>
