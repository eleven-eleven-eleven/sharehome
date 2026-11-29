@extends('layouts.admin')
@section('title', __('app.reminds.create.title'))

@section('content')
<h1>{{ __('app.reminds.create.title') }}</h1>

<div class="card-panel" style="max-width:480px;">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0; padding-left:1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="remind-form" action="{{ route('user.reminds.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-group">
            <label>{{ __('app.reminds.create.label_image') }}</label>
            <input type="file" name="image" accept="image/*">
        </div>
        <div class="form-group">
            <label>{{ __('app.reminds.create.label_title') }}</label>
            <input type="text" name="title" value="{{ old('title') }}" style="width:100%;">
        </div>
        <div class="form-group">
            <label>{{ __('app.reminds.create.label_category') }}</label>
            <select name="category" style="width:100%;">
                <option value=""></option>
                <option value="Kitchen"     {{ old('category') == 'Kitchen' ? 'selected':''}}>Kitchen</option>
                <option value="Shower Room"     {{ old('category') == 'Shower Room' ? 'selected':''}}>Shower Room</option>
                <option value="Work Space"     {{ old('category') == 'Work Space' ? 'selected':''}}>Work Space</option>
                <option value="Trash"     {{ old('category') == 'Trash' ? 'selected':''}}>Trash</option>
                <option value="The other"     {{ old('category') == 'The other' ? 'selected':''}}>The other</option>
                {{-- old('')はバリデーションエラー時に選択肢を保持するため --}}
            </select>
        </div>
        <div class="form-group">
            <label>{{ __('app.reminds.create.label_comment') }}</label>
            <textarea name="comment" rows="4" style="width:100%;">{{ old('comment') }}</textarea>
        </div>
        <div class="form-group">
            <label style="display:flex; align-items:center; gap:8px; font-weight:400; cursor:pointer;">
                <input type="checkbox" id="notify_line" name="notify_line" value="1" style="width:auto;" {{ old('notify_line') ? 'checked' : '' }}>
                {{ __('app.reminds.create.label_line_notify') }}
            </label>
        </div>
        <input type="hidden" id="notify_line_confirmed" name="notify_line_confirmed" value="0">

        <button type="submit" class="btn btn-brand">{{ __('app.reminds.create.submit') }}</button>
    </form>
</div>

{{-- LINE通知確認モーダル --}}
<div class="modal fade" id="lineNotifyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius:12px; border:none;">
            <div class="modal-header" style="border-bottom:1px solid var(--border);">
                <h5 class="modal-title" style="font-weight:700;">{{ __('app.reminds.create.modal_title') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                {{ __('app.reminds.create.modal_body') }}
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--border);">
                <button type="button" class="btn btn-brand-outline" id="lineNotifyNo">{{ __('app.reminds.create.no') }}</button>
                <button type="button" class="btn btn-brand" id="lineNotifyYes">{{ __('app.reminds.create.yes') }}</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('remind-form').addEventListener('submit', function (e) {
        var notifyChecked = document.getElementById('notify_line').checked;
        var confirmed = document.getElementById('notify_line_confirmed').value === '1';

        if (notifyChecked && !confirmed) {
            e.preventDefault();
            $('#lineNotifyModal').modal('show');
        }
    });

    document.getElementById('lineNotifyYes').addEventListener('click', function () {
        document.getElementById('notify_line_confirmed').value = '1';
        $('#lineNotifyModal').modal('hide');
        document.getElementById('remind-form').submit();
    });

    document.getElementById('lineNotifyNo').addEventListener('click', function () {
        // LINEには通知しないが登録自体は行う
        document.getElementById('notify_line').checked = false;
        document.getElementById('notify_line_confirmed').value = '1';
        $('#lineNotifyModal').modal('hide');
        document.getElementById('remind-form').submit();
    });
</script>
@endsection