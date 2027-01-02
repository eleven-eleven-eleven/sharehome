{{-- カテゴリの選択・追加・削除。リマインドとルールの登録フォームの中で共用する（$categories を受け取る） --}}
<div class="choice-pills" id="category-list">
    @foreach ($categories as $category)
        {{-- old('')はバリデーションエラー時に選択肢を保持するため --}}
        @include('user.reminds._category', ['checked' => old('category') === $category->name])
    @endforeach
</div>
{{-- カテゴリの追加（入力途中でも、画面を切り替えずに追加できる） --}}
@if (auth()->user()->house_id)
    <div class="category-add">
        <input type="text" id="category-name" maxlength="50" autocomplete="off"
            placeholder="{{ __('app.reminds.create.category_placeholder') }}" aria-label="{{ __('app.reminds.create.category_placeholder') }}">
        <button type="button" id="category-add" class="btn btn-brand-outline">{{ __('app.reminds.create.category_add') }}</button>
    </div>
    <div id="category-error" class="category-error" role="alert" hidden></div>
@endif

<script>
    //カテゴリの追加・削除
    (function () {
        const input = document.getElementById('category-name');
        if (!input) return; //ハウスに所属していない場合は追加欄がない

        const list = document.getElementById('category-list');
        const addButton = document.getElementById('category-add');
        const error = document.getElementById('category-error');
        const failed = @json(__('app.reminds.create.category_failed'));

        const send = (url, method, body) => fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json', //入力エラーをリダイレクトではなくJSONで受け取る
                'X-CSRF-TOKEN': list.closest('form').querySelector('input[name="_token"]').value,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        const showError = (message) => {
            error.textContent = message;
            error.hidden = !message;
        };

        const add = async () => {
            const name = input.value.trim();
            if (!name || addButton.disabled) return;

            addButton.disabled = true;
            showError('');
            try {
                const response = await send(@json(route('user.reminds.categories.store')), 'POST', { name: name });
                const data = await response.json();
                if (response.ok) {
                    //追加したカテゴリは、そのまま選択した状態になる
                    list.insertAdjacentHTML('beforeend', data.html);
                    input.value = '';
                } else {
                    showError(response.status === 422 ? data.errors.name[0] : failed);
                }
            } catch (e) {
                showError(failed);
            }
            addButton.disabled = false;
        };

        addButton.addEventListener('click', add);
        input.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault(); //フォーム自体が送信されてしまうのを防ぐ
            if (!e.isComposing) add(); //日本語の変換を確定するEnterでは追加しない
        });

        list.addEventListener('click', async (e) => {
            const button = e.target.closest('.choice-pill-delete');
            if (!button || !confirm(button.dataset.confirm)) return;

            button.disabled = true;
            showError('');
            try {
                const response = await send(button.dataset.deleteUrl, 'DELETE');
                //404は他の人が先に削除していた場合なので、同じように画面から消す
                if (!response.ok && response.status !== 404) throw new Error(response.status);
                button.closest('.choice-pill-item').remove();
            } catch (e) {
                button.disabled = false;
                showError(failed);
            }
        });
    })();
</script>
