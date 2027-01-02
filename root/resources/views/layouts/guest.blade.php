<!DOCTYPE html>
{{-- ログイン前のページ骨格
Tailwind CSS 使用
--}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gradient-to-b from-green-50 to-gray-100">
            <div class="flex flex-col items-center">
                <a href="/">
                    <x-application-logo class="w-16 h-16 fill-current text-green-700" />
                </a>
                <span class="mt-2 text-lg font-bold text-green-800 tracking-wide">ShareHome</span>
            </div>

            {{-- ロゴの下に置くアプリの紹介文（ログイン画面のみ） --}}
            @isset($intro)
                <div class="w-full sm:max-w-md mt-4 px-6 sm:px-0 text-center text-sm text-gray-600">{{ $intro }}</div>
            @endisset

            {{-- カードの上に置く要素（ログイン画面の「新規ワークスペース」ボタンなど） --}}
            @isset($top)
                <div class="w-full sm:max-w-md mt-6 px-6 sm:px-0">{{ $top }}</div>
            @endisset

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white shadow-xl overflow-hidden sm:rounded-xl border border-gray-100">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
