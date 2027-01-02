{{-- ShareHomeのロゴ（家のマーク）。色は呼び出し側のfill-currentと文字色に合わせて変わる --}}
<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-label="ShareHome" role="img" {{ $attributes }}>
    {{-- 屋根と煙突 --}}
    <path d="M12 2.2 1.6 11.3a1 1 0 0 0 1.3 1.5L12 4.9l9.1 7.9a1 1 0 0 0 1.3-1.5L19 8.3V4a1 1 0 0 0-1-1h-1.5a1 1 0 0 0-1 1v1.3Z"/>
    {{-- 壁。evenoddで、中のハートの部分をくり抜く --}}
    <path fill-rule="evenodd" d="M12 6.8 4.5 13.3V20a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-6.7ZM12 18.6l-3.1-3a2 2 0 0 1 2.8-2.9l.3.3.3-.3a2 2 0 0 1 2.8 2.9Z"/>
</svg>
