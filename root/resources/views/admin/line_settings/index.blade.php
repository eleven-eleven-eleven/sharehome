@extends('layouts.admin')

@section('sidebar')
  @include('components.admin-console-sidebar')
@endsection

@section('title', __('app.admin.line.title'))
@section('hide_title', '1')

@section('content')
<div class="rules-page">
{{-- LINE通知の設定（ハウスごと）。トークンは秘密情報のため、保存済みでも画面には表示しない --}}
<section class="card-panel">
    <div class="rules-head">
        <span class="rules-icon"><span data-feather="message-square"></span></span>
        <div>
            <h2>{{ __('app.admin.line.title') }}</h2>
            <p>{{ __('app.admin.line.description') }}</p>
        </div>
    </div>
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div style="margin-bottom:16px; font-size:14px; font-weight:600;">{{ __($house->hasLineSettings() ? 'app.admin.line.status_on' : 'app.admin.line.status_off') }}</div>
    <form action="{{ route('admin.line_settings.update') }}" method="POST">
        @csrf
        @method('PATCH')
        <div class="form-group">
            <label for="line_channel_access_token">{{ __('app.admin.line.label_token') }}</label>
            <input type="password" id="line_channel_access_token" name="line_channel_access_token" maxlength="1000" autocomplete="new-password" style="width:100%;"
                   placeholder="{{ $house->line_channel_access_token ? __('app.admin.line.token_saved') : '' }}">
        </div>
        <div class="form-group">
            <label for="line_group_id">{{ __('app.admin.line.label_group_id') }}</label>
            <input type="text" id="line_group_id" name="line_group_id" value="{{ old('line_group_id', $house->line_group_id) }}" maxlength="100" autocomplete="off" style="width:100%;">
        </div>
        <div class="rules-actions">
            <button type="submit" class="btn btn-brand">{{ __('app.admin.line.submit') }}</button>
        </div>
    </form>
</section>
</div>
@endsection
