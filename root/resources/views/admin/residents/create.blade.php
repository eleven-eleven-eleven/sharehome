@extends('layouts.admin')

@section('sidebar')
  @include('components.admin-console-sidebar')
@endsection

@section('title', __('app.admin.residents.create_title'))

@section('content')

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

    <form action="{{ route('admin.residents.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_name') }}</label>
            <input type="text" name="name" value="{{ old('name') }}" style="width:100%;">
            @error('name') <span style="color:#c62828; font-size:.8rem;">{{ $message }}</span> @enderror
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_work') }}</label>
            <input type="text" name="job" value="{{ old('job') }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_likes') }}</label>
            <input type="text" name="likes" value="{{ old('likes') }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_cant_eat') }}</label>
            <input type="text" name="cant_eat" value="{{ old('cant_eat') }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_birthplace') }}</label>
            <input type="text" name="birthplace" value="{{ old('birthplace') }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.admin.residents.label_room_number') }}</label>
            <input type="number" name="room_number" value="{{ old('room_number') }}" style="width:100%;">
            @error('room_number') <span style="color:#c62828; font-size:.8rem;">{{ $message }}</span> @enderror
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_bio') }}</label>
            <textarea name="bio" rows="6" style="width:100%;">{{ old('bio') }}</textarea>
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_picture') }}</label>
            <input type="file" name="image" accept="image/*">
            @error('image') <span style="color:#c62828; font-size:.8rem;">{{ $message }}</span> @enderror
        </div>
        <div class="form-group">
            <label>{{ __('app.residents.edit.label_photos') }}</label>
            <input type="file" name="photos[]" multiple accept="image/*">
        </div>

        <button type="submit" class="btn btn-brand">{{ __('app.admin.residents.submit') }}</button>
    </form>
</div>
@endsection
