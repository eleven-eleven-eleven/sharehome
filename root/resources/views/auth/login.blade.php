{{--
    ログイン画面
    一般ユーザー用と管理ユーザー用で入力フォームを分け、タブで切り替える
    どちらのフォームから送信されたかは login_type で判別する（権限との照合はLoginRequestで行う）
--}}
@php
    //入力エラーで戻ってきたときは、直前に送信したフォームを開いた状態にする
    $activeType = old('login_type') === 'admin' ? 'admin' : 'user';
@endphp

<x-guest-layout>
    <x-slot name="intro">
        {{-- 見出しは常に表示し、押すと下の紹介文が開閉する --}}
        <div x-data="{ open: false }">
            <button type="button" class="font-semibold text-gray-800 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600"
                    aria-controls="app_intro" aria-expanded="false" :aria-expanded="open.toString()" @click="open = !open">
                {{ __('auth.intro_title') }}
                <span class="text-green-700" aria-hidden="true" x-text="open ? '▴' : '▾'">▾</span>
            </button>
            <p id="app_intro" class="mt-2" x-show="open" style="display: none;">{{ __('auth.intro_text') }}</p>
        </div>
    </x-slot>

    <x-slot name="top">
        <a href="{{ route('workspace.create') }}"
           class="block w-full py-2 text-center text-sm font-semibold text-green-700 bg-white border border-green-700 rounded-full shadow-sm hover:bg-green-50 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600">
            {{ __('app.workspace.new') }}
        </a>
        {{-- 招待コードを持っている人向けのアカウント登録リンク --}}
        <div class="mt-4 text-center">
            <a class="underline text-sm text-gray-600 hover:text-green-700" href="{{ route('register') }}">{{ __('app.invite.register_link') }}</a>
        </div>
    </x-slot>

    <h1 class="text-xl font-bold text-gray-800 mb-4">ログイン</h1>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div x-data="{ type: '{{ $activeType }}' }">
        <!-- フォーム切替タブ -->
        <div class="flex mb-6 border-b border-gray-200" role="tablist">
            @foreach (['user', 'admin'] as $type)
                <button type="button" role="tab" id="tab_{{ $type }}" aria-controls="panel_{{ $type }}"
                        class="flex-1 py-2 text-sm font-semibold border-b-2 transition focus:outline-none focus:ring-2 focus:ring-green-600 {{ $activeType === $type ? 'border-green-700 text-green-700' : 'border-transparent text-gray-500' }}"
                        :class="{ 'border-green-700 text-green-700': type === '{{ $type }}', 'border-transparent text-gray-500': type !== '{{ $type }}' }"
                        aria-selected="{{ $activeType === $type ? 'true' : 'false' }}"
                        :aria-selected="(type === '{{ $type }}').toString()"
                        @click="type = '{{ $type }}'">
                    {{ __('auth.login_type_'.$type) }}
                </button>
            @endforeach
        </div>

        @foreach (['user', 'admin'] as $type)
            <form method="POST" action="{{ route('login') }}"
                  id="panel_{{ $type }}" role="tabpanel" aria-labelledby="tab_{{ $type }}"
                  x-show="type === '{{ $type }}'" @if ($activeType !== $type) style="display: none;" @endif>
                @csrf
                <input type="hidden" name="login_type" value="{{ $type }}">

                <!-- Email Address -->
                <div>
                    <x-input-label for="email_{{ $type }}" :value="__('Email')" />
                    <x-text-input id="email_{{ $type }}" class="block mt-1 w-full" type="email" name="email" :value="$activeType === $type ? old('email') : ''" required :autofocus="$activeType === $type" autocomplete="username" />
                    @if ($activeType === $type)
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    @endif
                </div>

                <!-- Password -->
                <div class="mt-4">
                    <x-input-label for="password_{{ $type }}" :value="__('Password')" />

                    <x-text-input id="password_{{ $type }}" class="block mt-1 w-full"
                                    type="password"
                                    name="password"
                                    required autocomplete="current-password" />

                    @if ($activeType === $type)
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    @endif
                </div>

                <!-- Remember Me -->
                <div class="block mt-4">
                    <label for="remember_me_{{ $type }}" class="inline-flex items-center">
                        <input id="remember_me_{{ $type }}" type="checkbox" class="rounded border-gray-300 text-green-700 shadow-sm focus:ring-green-600" name="remember">
                        <span class="ml-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
                    </label>
                </div>

                <div class="flex items-center justify-end mt-4">
                    @if (Route::has('password.request'))
                        <a class="underline text-sm text-gray-600 hover:text-green-700 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600" href="{{ route('password.request') }}">
                            {{ __('Forgot your password?') }}
                        </a>
                    @endif

                    <x-primary-button class="ml-3">
                        {{ __('Log in') }}
                    </x-primary-button>
                </div>
            </form>

            {{-- 登録なしで試せるデモアカウント（選んでいるタブの種類で作成する） --}}
            <form method="POST" action="{{ route('demo.store', $type) }}" class="mt-6 pt-6 border-t border-gray-200 text-center"
                  x-show="type === '{{ $type }}'" @if ($activeType !== $type) style="display: none;" @endif>
                @csrf
                <button type="submit" class="block w-full py-2 text-center text-sm font-semibold text-green-700 bg-white border border-green-700 rounded-full shadow-sm hover:bg-green-50 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600">
                    {{ __('auth.demo_'.$type) }}
                </button>
                <p class="mt-2 text-sm text-gray-600">{{ __('auth.demo_note') }}</p>
            </form>
        @endforeach
    </div>
</x-guest-layout>
