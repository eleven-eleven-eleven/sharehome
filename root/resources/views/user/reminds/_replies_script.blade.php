{{-- 返信を画面の再読み込みなしで反映する（JSが使えない場合は通常のフォーム送信になる） --}}
<script>
document.addEventListener('submit', async function (event) {
    const form = event.target;
    if (!form.matches('.remind-reply-form')) return;

    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled) return; // 連打による二重投稿を防ぐ
    button.disabled = true;

    const replies = form.closest('.remind-replies');
    let message = @json(__('app.reminds.replies.failed'));
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json' }, // 入力エラーをリダイレクトではなくJSONで受け取る
            body: new FormData(form),
        });
        if (response.ok) {
            // サーバーが返した最新の返信一覧に差し替える
            const template = document.createElement('template');
            template.innerHTML = (await response.json()).html.trim();
            replies.replaceWith(template.content.firstElementChild);
            return;
        }
        if (response.status === 422) message = (await response.json()).errors.body[0];
        if (response.status === 429) message = @json(__('app.reminds.replies.too_many'));
    } catch (e) {}

    // 失敗したときは、書いた内容を残したままエラーを表示する
    const error = replies.querySelector('.remind-reply-error');
    error.textContent = message;
    error.hidden = false;
    button.disabled = false;
});
</script>
