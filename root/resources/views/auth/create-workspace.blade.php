<x-guest-layout>
    <h1 class="text-xl font-bold text-gray-800 mb-2">{{ __('app.workspace.title') }}</h1>
    <p class="text-sm text-gray-600 mb-4">{{ __('app.workspace.description') }}</p>

    <form method="POST" action="{{ route('workspace.store') }}">
        @csrf

        @foreach ([
            ['workspace_name', 'text', true, 'organization'],
            ['name', 'text', true, 'name'],
            ['email', 'email', true, 'username'],
            ['password', 'password', true, 'new-password'],
        ] as [$field, $type, $required, $autocomplete])
            <div class="mt-4">
                <x-input-label :for="$field" :value="__('app.workspace.label_'.$field)" />
                <x-text-input :id="$field" class="block mt-1 w-full" :type="$type" :name="$field" :value="$type === 'password' ? '' : old($field)" :required="$required" :autofocus="$loop->first" :autocomplete="$autocomplete" />
                <x-input-error :messages="$errors->get($field)" class="mt-2" />
            </div>
        @endforeach

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-green-700 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600" href="{{ route('login') }}">
                {{ __('app.workspace.back_to_login') }}
            </a>

            <x-primary-button class="ml-4">
                {{ __('app.workspace.submit') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
