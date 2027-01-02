{{-- カテゴリ1件分のボタン（$category と、選択済みにするかどうかの $checked を受け取る） --}}
<div class="choice-pill-item">
    <label class="choice-pill">
        <input type="radio" name="category" value="{{ $category->name }}" required @checked($checked)>
        <span>{{ $category->name }}</span>
    </label>
    @if ($category->exists)
        <button type="button" class="choice-pill-delete" data-delete-url="{{ route('user.reminds.categories.destroy', $category) }}"
            data-confirm="{{ __('app.reminds.create.category_delete_confirm', ['name' => $category->name]) }}"
            aria-label="{{ __('app.reminds.create.category_delete', ['name' => $category->name]) }}"
            title="{{ __('app.reminds.create.category_delete', ['name' => $category->name]) }}">&times;</button>
    @endif
</div>
