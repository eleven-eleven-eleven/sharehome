@extends('layouts.admin')
@section('title', 'ホームルール Q&A')
@section('hide_title', '1')

@section('content')
{{-- カードの見た目は管理画面の資料登録ページ（.rules-*）と共通 --}}
<div class="rules-page">
    {{-- 質問フォーム --}}
    <section class="card-panel">
        <div class="rules-head">
            <span class="rules-icon"><span data-feather="message-circle"></span></span>
            <div>
                <h2><label for="question">質問を入力してください</label></h2>
                <p>ホームルールと、管理者が登録した資料をもとにAIが回答します。</p>
            </div>
        </div>
        <form id="qaForm">
            @csrf
            <textarea id="question" name="question" rows="3" maxlength="500" placeholder="例：ゲストの宿泊は何日までですか？" required></textarea>
            {{-- 押すと入力欄に入る質問の例 --}}
            <div class="qa-examples">
                @foreach(['ゴミ出しの曜日は？', 'ゲストは何日まで泊まれますか？', '夜に洗濯機を使えますか？'] as $example)
                    <button type="button" class="qa-example">{{ $example }}</button>
                @endforeach
            </div>
            <div class="rules-actions">
                <span class="rules-note"><span id="questionCount">0</span> / 500</span>
                <button type="submit" id="qaSubmit" class="btn btn-brand">質問する</button>
            </div>
        </form>
    </section>

    {{-- 質問と回答（質問を送信すると表示する） --}}
    <section id="qaResult" class="card-panel" aria-live="polite" hidden>
        <p id="responseQuestion" class="qa-question"></p>
        <div class="qa-answer">
            <span class="rules-icon"><span data-feather="home"></span></span>
            <div class="qa-answer-body">
                <div id="loading" class="qa-loading">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    回答を作成しています…（数十秒かかることがあります）
                </div>
                <div id="responseAnswer" class="qa-answer-text"></div>
                <div id="error" class="alert alert-danger mb-0" role="alert" hidden></div>
                <div id="responseTime" class="rules-note"></div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('script')
<script>
    (function () {
        const byId = (id) => document.getElementById(id);
        const question = byId('question');
        const updateCount = () => { byId('questionCount').textContent = question.value.length; };
        question.addEventListener('input', updateCount);
        updateCount();

        document.querySelectorAll('.qa-example').forEach((button) => {
            button.addEventListener('click', () => {
                question.value = button.textContent;
                updateCount();
                question.focus();
            });
        });

        // LLMが返す **太字** だけを太字にする。HTMLとしては解釈せず、文字として追加する
        const showAnswer = (text) => {
            byId('responseAnswer').replaceChildren(...text.split(/\*\*(.+?)\*\*/).map((part, i) => {
                if (i % 2 === 0) return document.createTextNode(part);
                const strong = document.createElement('strong');
                strong.textContent = part;
                return strong;
            }));
        };

        const showError = (message) => {
            byId('error').textContent = message;
            byId('error').hidden = false;
        };

        byId('qaForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = question.value;

            // 前回の回答を消して、回答待ちの表示にする。待っている間は二重に送信できないようにする
            byId('responseQuestion').textContent = text;
            byId('responseAnswer').replaceChildren();
            byId('responseTime').textContent = '';
            byId('error').hidden = true;
            byId('loading').hidden = false;
            byId('qaResult').hidden = false;
            byId('qaSubmit').disabled = true;

            try {
                const response = await fetch('{{ route("user.house_qa.ask") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json', // 入力エラーをリダイレクトではなくJSONで受け取る
                        'X-CSRF-TOKEN': document.querySelector('#qaForm input[name="_token"]').value,
                    },
                    body: JSON.stringify({ question: text }),
                });
                const data = await response.json();

                if (response.ok) {
                    showAnswer(data.answer);
                    byId('responseTime').textContent = '回答時刻: ' + new Date(data.timestamp).toLocaleString('ja-JP');
                    // 待っている間に次の質問を書き始めていた場合は消さない
                    if (question.value === text) {
                        question.value = '';
                        updateCount();
                    }
                } else if (response.status === 429) {
                    showError('質問の回数が多すぎます。1分ほど待ってからもう一度試してください。');
                } else {
                    showError(data.message || '入力内容を確認してください');
                }
            } catch (error) {
                console.error('Error:', error);
                showError('エラーが発生しました。もう一度試してください。');
            } finally {
                byId('loading').hidden = true;
                byId('qaSubmit').disabled = false;
            }
        });
    })();
</script>
@endsection
