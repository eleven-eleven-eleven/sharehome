@extends('layouts.admin')

@section('sidebar')
  @include('components.admin-console-sidebar')
@endsection

@section('title', __('app.admin.invite.title'))
@section('hide_title', '1')

@section('content')
<div class="rules-page">
<section class="card-panel">
    <div class="rules-head">
        <span class="rules-icon"><span data-feather="key"></span></span>
        <div>
            <h2>{{ __('app.admin.invite.title') }}</h2>
            <p>{{ __('app.admin.invite.description') }}</p>
        </div>
    </div>
    <div style="font-size:32px; font-weight:700; letter-spacing:.15em;">{{ $house->invite_code }}</div>
    @if ($house->inviteCodeExpired())
        <div style="font-size:14px; font-weight:600; color:#c62828;">{{ __('app.admin.invite.expired') }}</div>
    @else
        <div style="font-size:14px;">{{ __('app.admin.invite.expires_at', ['date' => $house->invite_code_expires_at->format('Y/m/d H:i')]) }}</div>
    @endif
    <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:16px;">
        <input type="text" id="invite-link" value="{{ route('register', ['code' => $house->invite_code]) }}" readonly aria-label="{{ __('app.admin.invite.link') }}" style="flex:1 1 240px; min-width:0;">
        <button type="button" id="invite-copy" class="btn btn-brand" @disabled($house->inviteCodeExpired()) data-copied="{{ __('app.admin.invite.copied') }}">{{ __('app.admin.invite.copy') }}</button>
        <form action="{{ route('admin.invite_code.reissue') }}" method="POST" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('app.admin.invite.reissue_confirm') }}">
            @csrf
            <button type="submit" class="btn btn-brand-outline">{{ __('app.admin.invite.reissue') }}</button>
        </form>
    </div>
</section>
</div>
@endsection

@section('script')
<script>
    //招待リンクをコピーする（navigator.clipboardはhttpsかlocalhostでしか使えないため、選択してコピーする方法を使う）
    document.getElementById('invite-copy').addEventListener('click', function () {
        document.getElementById('invite-link').select();
        if (document.execCommand('copy')) {
            this.textContent = this.dataset.copied;
        }
    });
</script>
@endsection
