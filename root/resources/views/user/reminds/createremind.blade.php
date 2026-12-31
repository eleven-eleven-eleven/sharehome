@extends('layouts.admin')
@section('title', __('app.reminds.create.title'))

@section('content')
<div class="card-panel remind-form-card">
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
        <div class="remind-field">
            <label for="remind-title">{{ __('app.reminds.create.label_title') }}</label>
            <input type="text" id="remind-title" name="title" value="{{ old('title') }}" maxlength="100" required style="width:100%;">
        </div>

        {{-- カテゴリはボタン型のラジオボタンで選ぶ --}}
        <fieldset class="remind-field">
            <legend>{{ __('app.reminds.create.label_category') }}</legend>
            <div class="choice-pills">
                @foreach (['Kitchen', 'Shower Room', 'Work Space', 'Trash', 'The other'] as $category)
                    <label class="choice-pill">
                        {{-- old('')はバリデーションエラー時に選択肢を保持するため --}}
                        <input type="radio" name="category" value="{{ $category }}" required @checked(old('category') === $category)>
                        <span>{{ $category }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="remind-field">
            <label for="remind-comment">{{ __('app.reminds.create.label_comment') }}</label>
            <textarea id="remind-comment" name="comment" rows="4" maxlength="1000" required style="width:100%;">{{ old('comment') }}</textarea>
        </div>

        <div class="remind-field">
            <label class="remind-line-notify">
                <input type="checkbox" id="notify_line" name="notify_line" value="1" @checked($lineEnabled && old('notify_line')) @disabled(! $lineEnabled)>
                {{ __('app.reminds.create.label_line_notify') }}
                @unless ($lineEnabled)
                    <small style="color:var(--text-muted);">{{ __('app.reminds.create.line_not_configured') }}</small>
                @endunless
            </label>
        </div>
        <input type="hidden" id="notify_line_confirmed" name="notify_line_confirmed" value="0">

        {{-- 透明なファイル選択欄を枠全体に重ね、クリックでもドラッグ＆ドロップでも選べるようにする --}}
        <div class="remind-field">
            <label for="remind-image">{{ __('app.reminds.create.label_image') }}</label>
            <div class="image-drop">
                <input type="file" id="remind-image" name="image" accept="image/*">
                <img id="remind-image-preview" alt="" hidden>
                <div id="remind-image-empty">
                    <span data-feather="image"></span>
                    <div>{{ __('app.reminds.create.image_prompt') }}</div>
                </div>
                <div id="remind-image-name" class="image-drop-note">{{ __('app.reminds.create.image_note') }}</div>
            </div>
        </div>

        <button type="submit" class="btn btn-brand remind-submit">{{ __('app.reminds.create.submit') }}</button>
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
    //選んだ画像のプレビューとファイル名を表示する（選択を取り消したら元の表示に戻す）
    (function () {
        var input = document.getElementById('remind-image');
        var preview = document.getElementById('remind-image-preview');
        var empty = document.getElementById('remind-image-empty');
        var name = document.getElementById('remind-image-name');
        var note = name.textContent;

        input.addEventListener('change', function () {
            var file = input.files[0];
            if (preview.src) URL.revokeObjectURL(preview.src);
            if (file) {
                preview.src = URL.createObjectURL(file);
            } else {
                preview.removeAttribute('src');
            }
            preview.hidden = !file;
            empty.hidden = !!file;
            name.textContent = file ? file.name : note;
        });
    })();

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