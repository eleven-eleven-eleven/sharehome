@extends('layouts.admin')
@section('title', __('app.residents.edit.title'))

@section('content')
<h1>{{ __('app.residents.edit.title') }}</h1>

<div class="card-panel" style="max-width:560px;">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0; padding-left:1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('user.residents.update', $resident) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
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

        <div class="form-group">
            <label>{{ __('app.residents.edit.label_picture') }}</label>
            @if($resident->image_path)
                <div style="margin-bottom:8px;">
                    <img src="{{ asset('storage/' . $resident->image_path) }}" class="table-img-thumb" style="width:80px; height:80px;">
                    <p style="font-size:.75rem; color:var(--text-muted); margin:4px 0 0;">{{ __('app.residents.edit.picture_note') }}</p>
                </div>
            @endif
            <input type="file" name="image" accept="image/*">
        </div>

        {{-- 退去日はユーザー側では操作できない（管理側のみの項目） --}}

        {{-- formタグに enctype="multipart/form-data" があるか確認（既存の画像アップがあるなら多分ある） --}}
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_photos') }}</label>
            <input type="file" name="photos[]" multiple accept="image/*">
        </div>

        <button type="submit" class="btn btn-brand">{{ __('app.residents.edit.submit') }}</button>
    </form>
</div>
@endsection