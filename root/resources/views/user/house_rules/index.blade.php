@extends('layouts.admin')
@section('title', __('app.house_rules.title'))

@section('content')
{{-- ルールの追加フォーム --}}
<div class="card-panel" style="max-width:720px; margin-bottom:24px;">
    <h3 style="font-weight:700; margin-bottom:12px;">{{ __('app.house_rules.create_title') }}</h3>
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0; padding-left:1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form action="{{ route('user.house_rules.store') }}" method="POST">
        @csrf
        <div class="form-group">
            <label for="rule-category">{{ __('app.house_rules.label_category') }}</label>
            {{-- datalist：既存のカテゴリから選ぶことも、新しいカテゴリを入力することもできる --}}
            <input type="text" id="rule-category" name="category" list="rule-categories" value="{{ old('category') }}" maxlength="50" required autocomplete="off" style="width:100%;">
            <datalist id="rule-categories">
                @foreach ($rulesByCategory->keys() as $category)
                    <option value="{{ $category }}"></option>
                @endforeach
            </datalist>
        </div>
        <div class="form-group">
            <label for="rule-content">{{ __('app.house_rules.label_content') }}</label>
            <input type="text" id="rule-content" name="content" value="{{ old('content') }}" maxlength="500" required style="width:100%;">
        </div>
        <button type="submit" class="btn btn-brand">{{ __('app.house_rules.submit') }}</button>
    </form>
</div>

{{-- カテゴリごとのルール一覧 --}}
@forelse ($rulesByCategory as $category => $rules)
    <div class="card-panel" style="max-width:720px; margin-bottom:16px;">
        <h3 style="font-weight:700; margin-bottom:8px;">{{ $category }}</h3>
        @foreach ($rules as $rule)
            <div style="display:flex; gap:16px; padding:8px 0; border-top:1px solid var(--border);">
                <div style="flex:1; min-width:0; overflow-wrap:anywhere;">{{ $rule->content }}</div>
                <form action="{{ route('user.house_rules.destroy', $rule) }}" method="POST" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('app.house_rules.delete_confirm') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="background:none; border:none; padding:0; color:#c62828; cursor:pointer; white-space:nowrap;">{{ __('app.house_rules.delete') }}</button>
                </form>
            </div>
        @endforeach
    </div>
@empty
    <div class="card-panel" style="max-width:720px; color:var(--text-muted);">{{ __('app.house_rules.empty') }}</div>
@endforelse
@endsection
