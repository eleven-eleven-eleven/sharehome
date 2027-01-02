{{--
    新規ワークスペースの作成画面
    ログイン前：新しい管理者を作るか、登録済みの管理者アカウントを使うかをタブで選ぶ
    ログイン中の管理者：そのアカウントで作成するため、ハウス名だけを入力する
--}}
@php
    $admin = auth()->user();
    $accountType = old('account_type') === 'existing' ? 'existing' : 'new';
@endphp

<x-guest-layout>
    <h1 class="text-xl font-bold text-gray-800 mb-2">{{ __('app.workspace.title') }}</h1>
    <p class="text-sm text-gray-600 mb-4">{{ $admin ? __('app.workspace.description_logged_in', ['name' => $admin->name]) : __('app.workspace.description') }}</p>

    <form method="POST" action="{{ route('workspace.store') }}" x-data="{ type: '{{ $accountType }}' }">
        @csrf

        <div class="mt-4">
            <x-input-label for="workspace_name" :value="__('app.workspace.label_workspace_name')" />
            <x-text-input id="workspace_name" class="block mt-1 w-full" type="text" name="workspace_name" :value="old('workspace_name')" maxlength="100" required autofocus autocomplete="organization" />
            <x-input-error :messages="$errors->get('workspace_name')" class="mt-2" />
        </div>

        @unless ($admin)
            <input type="hidden" name="account_type" value="{{ $accountType }}" :value="type">

            <div class="flex mt-4 border-b border-gray-200" role="group" aria-label="{{ __('app.workspace.account_type') }}">
                @foreach (['new', 'existing'] as $type)
                    <button type="button"
                            class="flex-1 py-2 text-sm font-semibold border-b-2 transition focus:outline-none focus:ring-2 focus:ring-green-600 {{ $accountType === $type ? 'border-green-700 text-green-700' : 'border-transparent text-gray-500' }}"
                            :class="{ 'border-green-700 text-green-700': type === '{{ $type }}', 'border-transparent text-gray-500': type !== '{{ $type }}' }"
                            aria-pressed="{{ $accountType === $type ? 'true' : 'false' }}"
                            :aria-pressed="(type === '{{ $type }}').toString()"
                            @click="type = '{{ $type }}'">
                        {{ __('app.workspace.account_'.$type) }}
                    </button>
                @endforeach
            </div>

            {{-- 名前は新しい管理者を作るときだけ使う（disabledにすると送信も必須チェックもされない） --}}
            <div class="mt-4" x-show="type === 'new'" @if ($accountType === 'existing') style="display: none;" @endif>
                <x-input-label for="name" :value="__('app.workspace.label_name')" />
                <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autocomplete="name" x-bind:disabled="type !== 'new'" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div class="mt-4">
                <x-input-label for="email" :value="__('app.workspace.label_email')" />
                <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <div class="mt-4">
                <x-input-label for="password" :value="__('app.workspace.label_password')" />
                <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" x-bind:autocomplete="type === 'new' ? 'new-password' : 'current-password'" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
        @endunless

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-green-700 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600" href="{{ $admin ? route('admin.houses.select') : route('login') }}">
                {{ $admin ? __('app.workspace.back_to_select') : __('app.workspace.back_to_login') }}
            </a>

            <x-primary-button class="ml-4">
                {{ __('app.workspace.submit') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
