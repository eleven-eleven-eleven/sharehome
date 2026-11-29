{{--
    画面切替時に2秒ほど表示する季節のトランジション画面
    3-5月: 桜が舞う / 6-8月: 麦わら帽子の子供が歩く夏の森 / 9-11月: 紅葉が舞う / 12-2月: 雪が降る
--}}
@php
    $seasonalMonth = now()->month;
    $season = match (true) {
        in_array($seasonalMonth, [3, 4, 5]) => 'spring',
        in_array($seasonalMonth, [6, 7, 8]) => 'summer',
        in_array($seasonalMonth, [9, 10, 11]) => 'autumn',
        default => 'winter',
    };
    $seasonalEmoji = [
        'spring' => '🌸',
        'autumn' => '🍁',
        'winter' => '❄️',
    ];
@endphp

<div id="seasonal-transition" class="seasonal-transition seasonal-{{ $season }}">
    @if($season === 'summer')
        <div class="summer-scene">
            <span class="summer-tree" style="left:6%;">🌳</span>
            <span class="summer-tree" style="left:16%; bottom:8%; font-size:48px;">🌲</span>
            <span class="summer-tree" style="left:78%;">🌲</span>
            <span class="summer-tree" style="left:88%; bottom:9%; font-size:52px;">🌳</span>
            <span class="summer-walker">🧒</span>
        </div>
    @else
        @for ($i = 0; $i < 22; $i++)
            <span class="falling-piece" style="
                left: {{ rand(0, 100) }}%;
                font-size: {{ rand(18, 34) }}px;
                animation-delay: {{ rand(0, 10) / 10 }}s;
                animation-duration: {{ rand(16, 24) / 10 }}s;
                --drift: {{ rand(-60, 60) }}px;
            ">{{ $seasonalEmoji[$season] }}</span>
        @endfor
    @endif
</div>

<script>
    (function () {
        var overlay = document.getElementById('seasonal-transition');
        if (!overlay) return;
        setTimeout(function () {
            overlay.classList.add('seasonal-transition-hide');
            setTimeout(function () { overlay.style.display = 'none'; }, 600);
        }, 2000);
    })();
</script>
