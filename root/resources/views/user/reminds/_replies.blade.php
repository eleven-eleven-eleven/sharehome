{{-- リマインドへの匿名の返信。見出しを押すと、返信の一覧と入力欄が開く（$remind を受け取る。$open が true なら最初から開く） --}}
<details class="remind-replies" @if ($open ?? false) open @endif>
    <summary>💬 {{ $remind->replies->isEmpty() ? __('app.reminds.replies.write') : __('app.reminds.replies.count', ['count' => $remind->replies->count()]) }}</summary>
    @foreach ($remind->replies as $reply)
        <div class="remind-reply">
            <div class="remind-reply-meta">{{ $reply->created_at->format('n/j H:i') }}</div>
            <div class="remind-reply-body">{{ $reply->body }}</div>
        </div>
    @endforeach
    <form action="{{ route('user.reminds.reply', $remind) }}" method="POST" class="remind-reply-form">
        @csrf
        <textarea name="body" rows="2" maxlength="500" required placeholder="{{ __('app.reminds.replies.placeholder') }}" aria-label="{{ __('app.reminds.replies.label') }}"></textarea>
        <button type="submit" class="btn btn-brand">{{ __('app.reminds.replies.submit') }}</button>
    </form>
    <div class="category-error remind-reply-error" role="alert" hidden></div>
</details>
