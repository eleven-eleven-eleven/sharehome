{{-- 予定のリアクションボタン。1人1つまでで、別の絵文字を押すと切り替わり、同じ絵文字を押すと外れる（$schedule を受け取る） --}}
@php
    $grouped = $schedule->reactions->groupBy('reaction');
    //名前とアイコンは住人情報のものを使い、なければログインアカウントの名前を使う
    $nameOf = fn ($item) => $item->user?->resident?->name ?? $item->user?->name ?? '';
@endphp
<form action="{{ route('user.schedules.react', $schedule) }}" method="POST" class="schedule-reactions">
    @csrf
    @foreach (\App\Models\ScheduleReaction::TYPES as $key => $emoji)
        @php
            $items = $grouped->get($key, collect());
            $mine = $items->contains('user_id', auth()->id());
            $names = $items->map($nameOf)->filter()->join(', ');
        @endphp
        <button type="submit" name="reaction" value="{{ $key }}" class="schedule-reaction {{ $mine ? 'active' : '' }}"
            aria-pressed="{{ $mine ? 'true' : 'false' }}" aria-label="{{ trim("{$emoji} {$items->count()} {$names}") }}">
            <span aria-hidden="true">{{ $emoji }}</span>
            @if ($items->isNotEmpty())
                <span class="schedule-reaction-count">{{ $items->count() }}</span>
                {{-- マウスを乗せると、押した人のアイコンと名前が出る --}}
                <span class="schedule-reactors">
                    @foreach ($items as $item)
                        @include('user.schedules._person', ['user' => $item->user])
                    @endforeach
                </span>
            @endif
        </button>
    @endforeach
</form>
