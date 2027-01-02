{{-- アイコンと名前。住人情報のものを使い、なければログインアカウントの名前と頭文字を表示する（$user を受け取る） --}}
@php $personName = $user?->resident?->name ?? $user?->name ?? ''; @endphp
<span class="schedule-reactor">
    @if ($user?->resident?->image_path)
        <img src="{{ asset('storage/' . $user->resident->image_path) }}" alt="" class="schedule-reactor-icon">
    @else
        <span class="schedule-reactor-icon">{{ mb_substr($personName, 0, 1) }}</span>
    @endif
    <span class="schedule-reactor-name">{{ $personName }}</span>
</span>
