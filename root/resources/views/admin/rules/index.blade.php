@extends('layouts.admin')

@section('sidebar')
  @include('components.admin-console-sidebar')
@endsection

@section('title', __('app.admin.rules.title'))
@section('hide_title', '1')

@section('content')
<div class="rules-page">
{{-- LLM質問機能の回答のしかた（文字数・文体など） --}}
<section class="card-panel">
    <div class="rules-head">
        <span class="rules-icon"><span data-feather="message-circle"></span></span>
        <div>
            <h2><label for="answer-instructions">{{ __('app.admin.rules.instructions_title') }}</label></h2>
            <p>{{ __('app.admin.rules.instructions_description') }}</p>
        </div>
    </div>
    @error('answer_instructions')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    <form action="{{ route('admin.rules.answer_instructions.update') }}" method="POST">
        @csrf
        @method('PATCH')
        <textarea id="answer-instructions" name="answer_instructions" rows="4" maxlength="1000" placeholder="{{ __('app.admin.rules.instructions_placeholder') }}">{{ old('answer_instructions', $house->answer_instructions) }}</textarea>
        <div class="rules-actions">
            <span class="rules-note"><span id="answer-instructions-count">0</span> / 1000</span>
            <button type="submit" class="btn btn-brand">{{ __('app.admin.rules.instructions_submit') }}</button>
        </div>
    </form>
</section>

{{-- 資料の登録フォーム --}}
<section class="card-panel">
    <div class="rules-head">
        <span class="rules-icon"><span data-feather="upload"></span></span>
        <div>
            <h2><label for="document-file">{{ __('app.admin.rules.title') }}</label></h2>
            <p>{{ __('app.admin.rules.description') }}</p>
        </div>
    </div>
    @error('file')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    <form action="{{ route('admin.rules.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        {{-- 透明なファイル選択欄を枠全体に重ね、クリックでもドラッグ＆ドロップでも選べるようにする --}}
        <div class="image-drop">
            <input type="file" id="document-file" name="file" accept=".pdf,.txt" required data-too-large="{{ __('app.admin.rules.too_large') }}">
            <span data-feather="file-text"></span>
            <div id="document-file-name" class="rules-file-name">{{ __('app.admin.rules.file_prompt') }}</div>
            <div class="image-drop-note">{{ __('app.admin.rules.file_hint') }}</div>
        </div>
        <div class="rules-actions">
            <button type="submit" class="btn btn-brand">{{ __('app.admin.rules.submit') }}</button>
        </div>
    </form>
</section>

{{-- 登録済みの資料。取り出した文字を開いて確認できる --}}
<section class="card-panel">
    <h2 class="rules-list-title">{{ __('app.admin.rules.list_title') }} <span class="rules-count">{{ $documents->count() }}</span></h2>
    @forelse ($documents as $document)
        <div class="rules-item">
            <span class="rules-type">{{ strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION)) }}</span>
            <div class="rules-item-body">
                <div class="rules-item-name">{{ $document->original_name }}</div>
                <div class="rules-note">
                    {{ $document->created_at->format('Y/m/d') }} ・ {{ __('app.admin.rules.characters', ['count' => number_format(mb_strlen($document->content))]) }}
                </div>
                <details>
                    <summary>{{ __('app.admin.rules.show_text') }}</summary>
                    <div class="rules-text">{{ $document->content }}</div>
                </details>
            </div>
            <form action="{{ route('admin.rules.destroy', $document) }}" method="POST"
                  onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('app.admin.rules.delete_confirm', ['name' => $document->original_name]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="rules-delete" aria-label="{{ __('app.admin.rules.delete') }}" title="{{ __('app.admin.rules.delete') }}"><span data-feather="trash-2"></span></button>
            </form>
        </div>
    @empty
        <div class="remind-empty">{{ __('app.admin.rules.empty') }}</div>
    @endforelse
</section>
</div>

<script>
    (function () {
        //回答のしかたの文字数を表示する
        var textarea = document.getElementById('answer-instructions');
        var count = document.getElementById('answer-instructions-count');
        function updateCount() {
            count.textContent = textarea.value.length;
        }
        textarea.addEventListener('input', updateCount);
        updateCount();

        //選んだファイル名を枠の中に表示し、大きすぎるファイルは送信する前に知らせる
        var input = document.getElementById('document-file');
        var name = document.getElementById('document-file-name');
        var prompt = name.textContent;
        input.addEventListener('change', function () {
            var file = input.files[0];
            var tooLarge = file && file.size > 10 * 1024 * 1024;
            name.textContent = file ? file.name : prompt;
            input.setCustomValidity(tooLarge ? input.dataset.tooLarge : '');
            if (tooLarge) {
                input.reportValidity();
            }
        });
    })();
</script>
@endsection
