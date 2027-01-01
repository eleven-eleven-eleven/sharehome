@extends('layouts.admin')
@section('title', __('app.account.title'))
@section('hide_title', '1')

@section('content')
{{-- カードの見た目は、LLM質問画面や管理画面の資料登録ページ（.rules-*）と共通 --}}
<div class="rules-page">
    @include('profile.partials.update-profile-information-form')
    @include('profile.partials.update-password-form')
    @include('profile.partials.delete-user-form')
</div>
@endsection
