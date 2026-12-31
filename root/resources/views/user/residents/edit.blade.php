@extends('layouts.admin')
@section('title', __('app.residents.edit.title'))
@section('hide_title', '1')

@section('content')
<form action="{{ route('user.residents.update', $resident) }}" method="POST" enctype="multipart/form-data" class="profile-edit">
    @csrf
    @method('PATCH')

{{-- 入力カード --}}
<div class="card-panel profile-edit-main">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0; padding-left:1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

        <div class="form-group">
            <label>{{ __('app.residents.edit.label_name') }}</label>
            <input type="text" name="name" value="{{ old('name', $resident->name) }}" style="width:100%;">
            @error('name') <span style="color:#c62828; font-size:.8rem;">{{ $message }}</span> @enderror
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_work') }}</label>
            <input type="text" name="job" value="{{ old('job', $resident->job) }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_likes') }}</label>
            <input type="text" name="likes" value="{{ old('likes', $resident->likes) }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_cant_eat') }}</label>
            <input type="text" name="cant_eat" value="{{ old('cant_eat', $resident->cant_eat) }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_birthplace') }}</label>
            <input type="text" name="birthplace" value="{{ old('birthplace', $resident->birthplace) }}" style="width:100%;">
        </div>

        {{-- 部屋番号はユーザー側では編集できない（管理側のみの項目） --}}

        <div class="form-group">
            <label>{{ __('app.residents.edit.label_bio') }}</label>
            <textarea name="bio" rows="6" style="width:100%;">{{old('bio',$resident->bio)}}</textarea>
        </div>

        {{-- 退去日はユーザー側では操作できない（管理側のみの項目） --}}

        {{-- formタグに enctype="multipart/form-data" があるか確認（既存の画像アップがあるなら多分ある） --}}
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_photos') }}</label>
            <input type="file" name="photos[]" multiple accept="image/*">
        </div>

        <button type="submit" class="btn btn-brand">{{ __('app.residents.edit.submit') }}</button>
</div>

{{-- アイコン画像カード（選んだ画像を、保存前に実際の表示と同じ丸い形で確認できる） --}}
<div class="card-panel profile-edit-icon">
    <div class="profile-edit-icon-title">{{ __('app.residents.edit.label_picture') }}</div>
    <img id="icon-preview" class="profile-icon" alt="{{ __('app.residents.edit.picture_preview') }}"
         @if($resident->image_path) src="{{ asset('storage/' . $resident->image_path) }}" @else hidden @endif>
    <div id="icon-initial" class="profile-icon profile-icon-initial" @if($resident->image_path) hidden @endif>{{ mb_substr($resident->name, 0, 1) }}</div>
    <div id="icon-status" class="profile-edit-icon-note" data-selected="{{ __('app.residents.edit.picture_selected') }}">{{ __('app.residents.edit.picture_hint') }}</div>
    <label for="icon-input" class="btn btn-brand-outline profile-edit-icon-button">{{ __('app.residents.edit.picture_choose') }}</label>
    <input type="file" id="icon-input" name="image" accept="image/*" class="sr-only">
    @error('image') <div style="color:#c62828; font-size:.8rem;">{{ $message }}</div> @enderror
</div>
</form>
@endsection

@section('script')
<script>
    //選んだアイコン画像をその場で表示する（選択を取り消したら、登録済みの画像か頭文字に戻す）
    (function () {
        var input = document.getElementById('icon-input');
        var preview = document.getElementById('icon-preview');
        var initial = document.getElementById('icon-initial');
        var status = document.getElementById('icon-status');
        var savedSrc = preview.getAttribute('src');
        var hint = status.textContent;
        var objectUrl = null;

        input.addEventListener('change', function () {
            var file = input.files[0];
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = file ? URL.createObjectURL(file) : null;

            var src = objectUrl || savedSrc;
            if (src) {
                preview.src = src;
            } else {
                preview.removeAttribute('src');
            }
            preview.hidden = !src;
            initial.hidden = !!src;
            status.textContent = file ? status.dataset.selected : hint;
        });
    })();
</script>
@endsection
