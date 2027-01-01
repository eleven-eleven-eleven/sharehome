<nav id="sidebarMenu" class="col-md-2 d-md-block sidebar collapse">
  <div class="sidebar-sticky pt-3">
  <ul class="nav flex-column">

      {{-- Home --}}
    <li class="nav-item">
      <a class="nav-link{{ request()->route()->named('user.index') ? ' active' : '' }}"
        href="{{ route('user.index') }}">
        <span data-feather="home"></span>{{ __('app.nav.home') }}</a>
    </li>

    {{-- Residents（クリックすると下にサブメニューが開く。住民関連のページでは最初から開いておく） --}}
    @php
      $myResident = auth()->user()->resident;
      //自分の詳細ページは「自分のプロフィールを編集する」、他の住民の詳細ページは「住人を見る」を選択状態にする
      $isMyProfile = request()->route()->named('user.residents.edit')
          || (request()->route()->named('user.residents.show') && $myResident?->is(request()->route('resident')));
      $isResidentsView = request()->route()->named('user.residents.index', 'user.residents.show') && ! $isMyProfile;
    @endphp
    <li class="nav-item">
      <details class="sidebar-group" @if(request()->route()->named('user.residents.*')) open @endif>
        <summary class="nav-link">
          <span data-feather="user"></span>{{ __('app.nav.residents') }}
          <span class="sidebar-group-arrow"><span data-feather="chevron-down"></span></span>
        </summary>
        <ul class="nav flex-column sidebar-submenu">
          <li class="nav-item">
            <a class="nav-link{{ $isResidentsView ? ' active' : '' }}"
              href="{{ route('user.residents.index') }}">{{ __('app.nav.residents_view') }}</a>
          </li>
          <li class="nav-item">
            @if($myResident)
              <a class="nav-link{{ $isMyProfile ? ' active' : '' }}"
                href="{{ route('user.residents.edit', $myResident) }}">{{ __('app.nav.residents_edit_mine') }}</a>
            @else
              {{-- 住民データが紐付いていないアカウントには編集対象がないため、押せない表示にする --}}
              <span class="nav-link disabled" title="{{ __('app.nav.residents_no_profile') }}">{{ __('app.nav.residents_edit_mine') }}</span>
            @endif
          </li>
        </ul>
      </details>
    </li>

    {{-- Remind（Residentsと同じく、クリックすると下にサブメニューが開く） --}}
    <li class="nav-item">
      <details class="sidebar-group" @if(request()->route()->named('user.reminds.*')) open @endif>
        <summary class="nav-link">
          <span data-feather="bell"></span>{{ __('app.nav.remind') }}
          <span class="sidebar-group-arrow"><span data-feather="chevron-down"></span></span>
        </summary>
        <ul class="nav flex-column sidebar-submenu">
          <li class="nav-item">
            <a class="nav-link{{ request()->route()->named('user.reminds.create') ? ' active' : '' }}"
              href="{{ route('user.reminds.create') }}">{{ __('app.nav.remind_create') }}</a>
          </li>
          <li class="nav-item">
            <a class="nav-link{{ request()->route()->named('user.reminds.index') ? ' active' : '' }}"
              href="{{ route('user.reminds.index') }}">{{ __('app.nav.remind_view') }}</a>
          </li>
        </ul>
      </details>
    </li>

    {{-- Schedule（カレンダー） --}}
    <li class="nav-item">
        <a class="nav-link{{ request()->route()->named('user.schedules.index') ? ' active' : '' }}"
          href="{{ route('user.schedules.index') }}">
          <span data-feather="calendar"></span>{{ __('app.nav.schedule') }}</a>
    </li>

    {{-- Rules（クリックすると下にサブメニューが開く） --}}
    <li class="nav-item">
      <details class="sidebar-group" @if(request()->route()->named('user.house_rules.*', 'user.house_qa.*')) open @endif>
        <summary class="nav-link">
          <span data-feather="book-open"></span>{{ __('app.nav.rules') }}
          <span class="sidebar-group-arrow"><span data-feather="chevron-down"></span></span>
        </summary>
        <ul class="nav flex-column sidebar-submenu">
          <li class="nav-item">
            <a class="nav-link{{ request()->route()->named('user.house_rules.index') ? ' active' : '' }}"
              href="{{ route('user.house_rules.index') }}">{{ __('app.nav.rules_view') }}</a>
          </li>
          {{-- Q&A(LLM機能) --}}
          <li class="nav-item">
            <a class="nav-link{{ request()->route()->named('user.house_qa.index') ? ' active' : '' }}"
              href="{{ route('user.house_qa.index') }}">{{ __('app.nav.rules_ask') }}</a>
          </li>
        </ul>
      </details>
    </li>


    <!--
    ・hrefはGETのURLの指定　route()内の引数へクリックしたら移動する。
    ・named()は現状の受信済みの現状のリクエストがどのルートでマッチしたかを紹介している
    -->
  </ul>

  {{-- 自分のアイコン（クリックで自分の詳細ページへ。画像が未登録なら名前の頭文字を表示する） --}}
  @php $myName = $myResident?->name ?? auth()->user()->name; @endphp
  <a class="sidebar-me" @if($myResident) href="{{ route('user.residents.show', $myResident) }}" @endif>
    @if($myResident?->image_path)
      <img src="{{ asset('storage/' . $myResident->image_path) }}" alt="" class="sidebar-me-icon">
    @else
      <span class="sidebar-me-icon sidebar-me-initial" aria-hidden="true">{{ mb_substr($myName, 0, 1) }}</span>
    @endif
    <span class="sidebar-me-name">{{ $myName }}</span>
  </a>
  {{-- ログイン用のメールアドレスやパスワードの変更 --}}
  <a class="sidebar-account{{ request()->route()->named('profile.edit') ? ' active' : '' }}" href="{{ route('profile.edit') }}">
    <span data-feather="settings"></span>{{ __('app.account.title') }}
  </a>
</div>
</nav>
