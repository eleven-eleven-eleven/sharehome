@extends('layouts.admin')
@section('title', __('app.schedules.title'))

@php
    $locale = app()->getLocale();
    $today = now()->toDateString();
    //今月を表示中なら今日、それ以外の月なら1日を登録フォームの初期値にする
    $defaultDate = $month->isSameMonth(now()) ? $today : $month->toDateString();
@endphp

@section('content')
<div class="schedule-toolbar">
    <div class="schedule-month-nav">
        <a href="{{ route('user.schedules.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-brand-outline" aria-label="{{ __('app.schedules.prev_month') }}">‹</a>
        <span class="schedule-month">{{ $month->copy()->locale($locale)->isoFormat(__('app.schedules.month_format')) }}</span>
        <a href="{{ route('user.schedules.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-brand-outline" aria-label="{{ __('app.schedules.next_month') }}">›</a>
        <a href="{{ route('user.schedules.index') }}" class="btn btn-brand-outline">{{ __('app.schedules.this_month') }}</a>
    </div>
    <button type="button" class="btn btn-brand" data-schedule-date="{{ $defaultDate }}">{{ __('app.schedules.new') }}</button>
</div>

{{-- カレンダー（日付を押すと、その日の登録フォームが開く） --}}
<div class="card-panel" style="padding:0; overflow:hidden; margin-bottom:24px;">
    <table class="schedule-calendar">
        <thead>
            <tr>
                @foreach ($weeks->first() as $day)
                    <th class="{{ $day['date']->isSunday() ? 'is-holiday' : ($day['date']->isSaturday() ? 'is-saturday' : '') }}">{{ $day['date']->copy()->locale($locale)->isoFormat('dd') }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($weeks as $week)
                <tr>
                    @foreach ($week as $day)
                        <td class="{{ $day['inMonth'] ? '' : 'is-outside' }}">
                            <button type="button" data-schedule-date="{{ $day['date']->toDateString() }}"
                                    class="schedule-day {{ $day['date']->toDateString() === $today ? 'is-today' : '' }} {{ $day['isHoliday'] ? 'is-holiday' : ($day['date']->isSaturday() ? 'is-saturday' : '') }}"
                                    aria-label="{{ __('app.schedules.add_on', ['date' => $day['date']->format('n/j')]) }}">{{ $day['date']->day }}</button>
                            @foreach ($day['schedules'] as $schedule)
                                <div class="schedule-item-wrap">
                                    <a href="#schedule-{{ $schedule->id }}" class="schedule-item">
                                        @if ($schedule->start_time){{ substr($schedule->start_time, 0, 5) }}@endif
                                        {{ $schedule->title }}
                                    </a>
                                    {{-- マウスを乗せると、省略されていないタイトルと、登録した人のアイコンと名前が出る --}}
                                    <div class="schedule-reactors">
                                        <strong>{{ $schedule->title }}</strong>
                                        @if ($schedule->user)
                                            @include('user.schedules._person', ['user' => $schedule->user])
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- この月の予定一覧 --}}
<h3 style="font-weight:700; margin-bottom:12px;">{{ __('app.schedules.list_title') }}</h3>
<div class="card-panel" style="margin-bottom:24px;">
    @forelse ($schedules as $schedule)
        <div id="schedule-{{ $schedule->id }}" class="schedule-row">
            <div class="schedule-row-date">
                {{ $schedule->date->copy()->locale($locale)->isoFormat('M/D (dd)') }}
                <div style="font-size:12px; font-weight:400; color:var(--text-muted);">{{ $schedule->timeLabel() ?? __('app.schedules.all_day') }}</div>
            </div>
            <div style="flex:1; min-width:0; overflow-wrap:anywhere;">
                <div style="font-weight:600;">{{ $schedule->title }}</div>
                @if ($schedule->memo)
                    <div style="white-space:pre-line;">{{ $schedule->memo }}</div>
                @endif
                @if ($schedule->user)
                    {{-- 名前は住人情報のものを使い（変更するとここにも反映される）、なければログインアカウントの名前を使う --}}
                    <div style="font-size:12px; color:var(--text-muted);">{{ __('app.schedules.created_by', ['name' => $schedule->user->resident?->name ?? $schedule->user->name]) }}</div>
                @endif
                @include('user.schedules._reactions')
            </div>
            {{-- 削除できるのは登録した本人のみ --}}
            @if ($schedule->user_id === auth()->id())
                <form action="{{ route('user.schedules.destroy', $schedule) }}" method="POST" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('app.schedules.delete_confirm') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="background:none; border:none; padding:0; color:#c62828; cursor:pointer;">{{ __('app.schedules.delete') }}</button>
                </form>
            @endif
        </div>
    @empty
        <div style="color:var(--text-muted);">{{ __('app.schedules.empty') }}</div>
    @endforelse
</div>

{{-- 予定の登録モーダル --}}
<div class="modal fade" id="scheduleModal" tabindex="-1" role="dialog" aria-labelledby="scheduleModalTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('user.schedules.store') }}" method="POST" class="modal-content" style="border-radius:12px; border:none;">
            @csrf
            <div class="modal-header" style="border-bottom:1px solid var(--border);">
                <h5 class="modal-title" id="scheduleModalTitle" style="font-weight:700;">{{ __('app.schedules.create_title') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul style="margin:0; padding-left:1.2rem;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="form-group">
                    <label for="schedule-title">{{ __('app.schedules.label_title') }}</label>
                    <input type="text" id="schedule-title" name="title" value="{{ old('title') }}" maxlength="100" required style="width:100%;">
                </div>
                <div class="form-group">
                    <label for="schedule-date">{{ __('app.schedules.label_date') }}</label>
                    <input type="date" id="schedule-date" name="date" value="{{ old('date', $defaultDate) }}" required style="width:100%;">
                </div>
                <div style="display:flex; gap:12px;">
                    <div class="form-group" style="flex:1;">
                        <label for="schedule-start">{{ __('app.schedules.label_start_time') }}</label>
                        <input type="time" id="schedule-start" name="start_time" value="{{ old('start_time') }}" style="width:100%;">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label for="schedule-end">{{ __('app.schedules.label_end_time') }}</label>
                        <input type="time" id="schedule-end" name="end_time" value="{{ old('end_time') }}" style="width:100%;">
                    </div>
                </div>
                <p style="font-size:12px; color:var(--text-muted);">{{ __('app.schedules.time_note') }}</p>
                <div class="form-group">
                    <label for="schedule-memo">{{ __('app.schedules.label_memo') }}</label>
                    <textarea id="schedule-memo" name="memo" rows="3" maxlength="500" style="width:100%;">{{ old('memo') }}</textarea>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--border);">
                <button type="button" class="btn btn-brand-outline" data-dismiss="modal">{{ __('app.schedules.cancel') }}</button>
                <button type="submit" class="btn btn-brand">{{ __('app.schedules.submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script>
    //日付または「新規」ボタンを押したら、その日付を入れて登録モーダルを開く
    $('[data-schedule-date]').on('click', function () {
        document.getElementById('schedule-date').value = this.dataset.scheduleDate;
        $('#scheduleModal').modal('show');
    });

    //リアクションを画面の再読み込みなしで反映する（JSが使えない場合は通常のフォーム送信になる）
    document.addEventListener('submit', async function (event) {
        const form = event.target;
        const button = event.submitter;
        if (!form.matches('.schedule-reactions') || !button) return;

        event.preventDefault();
        if (form.dataset.sending) return; //連打による二重送信を防ぐ
        form.dataset.sending = '1';

        const body = new FormData(form);
        body.set('reaction', button.value);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: body,
            });
            if (!response.ok) throw new Error(response.status);

            //サーバーが返した最新のボタン一式に差し替える
            const template = document.createElement('template');
            template.innerHTML = (await response.json()).html.trim();
            const updated = template.content.firstElementChild;
            form.replaceWith(updated);
            updated.querySelector('button[value="' + button.value + '"]').focus();
        } catch (error) {
            delete form.dataset.sending;
            alert(@json(__('app.schedules.reaction_failed')));
        }
    });

    //入力エラーで戻ってきたときは、モーダルを開いた状態にする
    @if ($errors->any())
        $('#scheduleModal').modal('show');
    @endif
</script>
@endsection
