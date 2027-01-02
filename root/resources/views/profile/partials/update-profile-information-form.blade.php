{{-- ログインに使う名前・メールアドレスの変更 --}}
<section class="card-panel">
    <div class="rules-head">
        <span class="rules-icon"><span data-feather="mail"></span></span>
        <div>
            <h2>{{ __('app.account.info_title') }}</h2>
            <p>{{ __('app.account.info_description') }}</p>
        </div>
    </div>
    @if (session('status') === 'profile-updated')
        <div class="alert alert-success" role="status">{{ __('app.account.info_saved') }}</div>
    @endif
    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')
        <div class="account-field">
            <label for="name">{{ __('app.account.name') }}</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name">
            @error('name')<p class="account-error">{{ $message }}</p>@enderror
        </div>
        <div class="account-field">
            <label for="email">{{ __('app.account.email') }}</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="username">
            @error('email')<p class="account-error">{{ $message }}</p>@enderror
        </div>
        <div class="rules-actions">
            <button type="submit" class="btn btn-brand">{{ __('app.account.save') }}</button>
        </div>
    </form>
</section>
