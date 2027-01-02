{{-- アイコン画像が未登録の人に表示する、匿名ユーザーのマーク（大きさは呼び出し側のclassで決める） --}}
<svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ __('app.residents.no_icon') }}" {{ $attributes }}>
    <rect width="40" height="40" fill="#e0e0e0"/>
    {{-- 頭と肩 --}}
    <circle cx="20" cy="15.5" r="7" fill="#9e9e9e"/>
    <path d="M6 40c0-8.5 6-14 14-14s14 5.5 14 14Z" fill="#9e9e9e"/>
</svg>
