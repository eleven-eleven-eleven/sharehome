{{-- アカウントの削除。誤操作を防ぐため、開いてからパスワードを入力しないと削除できない --}}
<section class="card-panel">
    <div class="rules-head">
        <span class="rules-icon account-danger-icon"><span data-feather="trash-2"></span></span>
        <div>
            <h2>{{ __('app.account.delete_title') }}</h2>
            <p>{{ __('app.account.delete_description') }}</p>
        </div>
    </div>
    <details class="account-delete" @if($errors->userDeletion->isNotEmpty()) open @endif>
        <summary>{{ __('app.account.delete_open') }}</summary>
        <form method="post" action="{{ route('profile.destroy') }}">
            @csrf
            @method('delete')
            <div class="account-field">
                <label for="delete_password">{{ __('app.account.delete_password') }}</label>
                <input type="password" id="delete_password" name="password" required autocomplete="current-password">
                @error('password', 'userDeletion')<p class="account-error">{{ $message }}</p>@enderror
            </div>
            <div class="rules-actions">
                <button type="submit" class="btn btn-danger">{{ __('app.account.delete_submit') }}</button>
            </div>
        </form>
    </details>
</section>
