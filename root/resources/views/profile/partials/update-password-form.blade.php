{{-- パスワードの変更（エラーは、ほかのフォームと混ざらないようupdatePasswordという名前で分けて受け取る） --}}
<section class="card-panel">
    <div class="rules-head">
        <span class="rules-icon"><span data-feather="lock"></span></span>
        <div>
            <h2>{{ __('app.account.password_title') }}</h2>
            <p>{{ __('app.account.password_description') }}</p>
        </div>
    </div>
    @if (session('status') === 'password-updated')
        <div class="alert alert-success" role="status">{{ __('app.account.password_saved') }}</div>
    @endif
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')
        @foreach (['current_password' => 'current-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'] as $field => $autocomplete)
            <div class="account-field">
                <label for="{{ $field }}">{{ __('app.account.'.$field) }}</label>
                <input type="password" id="{{ $field }}" name="{{ $field }}" required autocomplete="{{ $autocomplete }}">
                @error($field, 'updatePassword')<p class="account-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="rules-actions">
            <button type="submit" class="btn btn-brand">{{ __('app.account.password_submit') }}</button>
        </div>
    </form>
</section>
