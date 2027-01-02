<div id="top"></div>

## 使用技術一覧

<p style="display: inline">
  <!-- フロントエンド -->
  <img src="https://img.shields.io/badge/-Bootstrap%204-7952B3.svg?style=for-the-badge&amp;logo=bootstrap&amp;logoColor=white" alt="Bootstrap 4">
  <img src="https://img.shields.io/badge/-Tailwind%20CSS-06B6D4.svg?style=for-the-badge&amp;logo=tailwindcss&amp;logoColor=white" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/-Alpine.js-2D3441.svg?style=for-the-badge&amp;logo=alpinedotjs&amp;logoColor=8BC0D0" alt="Alpine.js">
  <img src="https://img.shields.io/badge/-Vite-646CFF.svg?style=for-the-badge&amp;logo=vite&amp;logoColor=white" alt="Vite">
  <!-- バックエンド -->
  <img src="https://img.shields.io/badge/-PHP%208.3-777BB4.svg?style=for-the-badge&amp;logo=php&amp;logoColor=white" alt="PHP 8.3">
  <img src="https://img.shields.io/badge/-Laravel%2012-FF2D20.svg?style=for-the-badge&amp;logo=laravel&amp;logoColor=white" alt="Laravel 12">
  <!-- ミドルウェア -->
  <img src="https://img.shields.io/badge/-Apache-D22128.svg?style=for-the-badge&amp;logo=apache&amp;logoColor=white" alt="Apache">
  <img src="https://img.shields.io/badge/-MySQL%208.0-4479A1.svg?style=for-the-badge&amp;logo=mysql&amp;logoColor=white" alt="MySQL 8.0">
  <!-- インフラ -->
  <img src="https://img.shields.io/badge/-Docker-2496ED.svg?style=for-the-badge&amp;logo=docker&amp;logoColor=white" alt="Docker">
  <img src="https://img.shields.io/badge/-Ubuntu-E95420.svg?style=for-the-badge&amp;logo=ubuntu&amp;logoColor=white" alt="Ubuntu">
  <!-- 外部API・AI -->
  <img src="https://img.shields.io/badge/-LINE%20Messaging%20API-00C300.svg?style=for-the-badge&amp;logo=line&amp;logoColor=white" alt="LINE Messaging API">
  <img src="https://img.shields.io/badge/-OpenAI%20API-412991.svg?style=for-the-badge" alt="OpenAI API">
  <img src="https://img.shields.io/badge/-OpenWeatherMap%20API-EB6E4B.svg?style=for-the-badge" alt="OpenWeatherMap API">
</p>

# アプリ概要

アプリ名：ShareHome(シェアホーム)

概要：シェアハウスなどを行うユーザーらの円滑な共同生活を手助けするコミニケーションアプリ

名前の由来：「house」は物理的な建築物としての意味合いが強い。せっかく知り合って一緒に生活をする方には「ただの場所(house)」ではなく「心が落ち着く居場所(home)」を作りたいと思い命名。

想定ユーザー

- シェアハウスを行う方
- 気になることや言いづらいことがある方
- 目標を宣言したり、誰かと一緒に行きたいイベントがある方

## 技術スタック

| 項目 | 内容 |
|------|------|
| バックエンド | PHP 8.3 / Laravel 12 / FormRequest / Eager Loading / Laravel Breeze |
| フロントエンド | Blade / Bootstrap 4・独自CSS（ログイン後の画面） / Tailwind CSS・Alpine.js・Vite（ログイン・登録画面） |
| データベース | MySQL 8.0 / Eloquent ORM |
| インフラ | Docker（Ubuntu環境） |
| 外部API | OpenWeatherMap API、LINE Messaging API、OpenAI API（ローカルのOllamaにも切り替え可能） |
| AIモデル | アプリ内のホームルールQ&A：gpt-4o-mini または qwen3:4b-instruct（Ollama） / 開発支援：Claude Sonnet 5.5 |
| テスト | PHPUnit |

---

## 実装機能

### ログイン・登録

- 一般ユーザー用と管理ユーザー用に分かれたログインフォーム
- 新規ホームの作成（管理ユーザーと招待コードを同時に発行。登録済みの管理ユーザーでも作成でき、1人で複数のホームを管理できる）
- 招待コード・招待リンクによる住民のアカウント登録（コードの有効期限は発行から7日間）
- 登録なしで試せるデモアカウント（一般ユーザー用・管理ユーザー用）。利用のたびにサンプルデータ入りの専用ホームを作るため、他の人の操作の影響を受けない。有効期限は24時間で、期限切れのデータは次にデモが作られたときに削除される

### 一般ユーザー側

表示されるのは、自分が所属するホームのデータだけです。

- Home：NEWS（新着リマインド・今月の予定・新規ルール）と東京の天気予報の表示（予報は30分間キャッシュ）。リマインドとルールは確認ボタンで消せる（確認した本人の画面からだけ消える）
- 住民：現住民の一覧（階数での絞り込み）、プロフィール詳細（登録メールアドレスを含む）、自分のプロフィール編集（アイコン画像の位置・大きさの調整とプレビュー、写真の追加）
- リマインド：匿名での投稿（画像添付可）と匿名の返信、カテゴリの追加・削除（ホームごと。ルールと共用）、月別・カテゴリ別の履歴表示、グループLINEへの通知（投稿時に選択。同じカテゴリが6件以上になったときは自動。キューで送信し、一時的な失敗は自動で再送信する）
- スケジュール：カレンダーへの予定の追加・閲覧（追加は誰でも、削除は登録者だけ）、リアクション（✅👍💡✨🔥から1人1つ）
- ホームルール：ルールの閲覧・追加・削除、登録済みのルールと、管理者が登録した資料をもとに答えるLLM質問機能（資料が長い場合は質問に関係する部分だけを参照）
- アカウント設定：ログイン用の名前・メールアドレス・パスワードの変更、アカウントの削除（パスワードの入力が必要）
- 表示設定：日本語／英語の切り替え、テーマカラーの変更（10色）、左メニューの表示／非表示（言語と色はアカウントに保存され、次回ログイン時も同じ設定になる）

### 管理ユーザー側

- ホームの選択・名前の変更・削除
- 左メニューから Residents（住民）・Rules（資料）・Code（招待コード）・LINE（通知の設定）の各ページへ移動
- 招待コードの確認・リンクのコピー・再発行
- 新規住民のアカウント作成（招待コードを使わず、管理者が初期パスワードを決めて作成）
- LINE通知の設定（ホームごとにチャネルアクセストークンとグループIDを登録）
- 資料（PDF・TXT）の登録・削除と、LLM質問機能の回答のしかたの設定
- 現住民の一覧（階数での絞り込み）と人数の表示
- 部屋番号の登録・変更（新規住民の作成時と、一覧の中で入力）
- 住民の削除（1人ずつ・一括）。ログインアカウントも同時に削除される

ホームを削除すると、所属する住民のアカウント、リマインド、予定、ルールもすべて削除され、元に戻せません。管理ユーザーのアカウントは、ほかに管理するホームがない場合だけ一緒に削除されます。誤操作を防ぐため、削除時にホーム名の入力が必要です。

## 環境構築

Laravel本体は `root/` にあります。

1. リポジトリ直下の `.env.example` を `.env` にコピーし、Dockerの設定（`NAME_PREFIX`、`IP`、`PORT_WEB`、`PORT_DB`、`PORT_PHPMYADMIN`、`DB_HOST_NAME`、`DB_ROOT_PASSWORD`など）を入力して、コンテナを起動する

```bash
docker compose up -d
```

2. `root/.env.example` を `root/.env` にコピーし、`DB_*` をDockerの設定に合わせる。外部APIを使う場合は次の項目も設定する

| 項目 | 用途 |
|------|------|
| `OPENWEATHER_API_KEY` | Homeの天気予報 |
| `LLM_PROVIDER` | ホームルールのLLM質問機能で使うLLM（`openai` または `ollama`） |
| `OPENAI_API_KEY`、`OPENAI_MODEL` | OpenAIを使う場合のキーとモデル |
| `OLLAMA_BASE_URL`、`OLLAMA_MODEL` | Ollamaを使う場合の接続先とモデル（キーは不要） |

`QUEUE_CONNECTION=database` にすると、LINE通知は `queue` コンテナ（ワーカー）が送ります。ワーカーの状態は `docker compose logs queue`、送信できなかった通知は `docker compose exec web php artisan queue:failed` で確認できます。コードを変更したときは `docker compose restart queue` で読み込み直してください。

アプリはDockerのコンテナ内で動くため、PC側で起動したOllamaの接続先は `localhost` ではなく `http://host.docker.internal:11434/v1` にします。モデルは `ollama pull qwen3:4b-instruct` で取得します。

3. 依存パッケージの導入とデータベースの準備

```bash
docker compose exec web composer install
docker compose exec web php artisan key:generate
docker compose exec web php artisan migrate --seed
docker compose exec web php artisan storage:link
```

4. ログイン・登録画面のCSS/JSをビルドする（Node.jsが必要）

```bash
cd root
npm install
npm run build
```

`http://localhost:（PORT_WEBの値）/login` を開きます（以下の例では81番）。`APP_ENV=local` でシーダーを実行すると、全ホームを管理できるテスト用管理ユーザー（`admin@example.com` / `password`）が作られます。住民のアカウントは、管理画面に表示される招待コードから登録してください。

## 本番環境

AWS EC2とCloudflare Tunnelで公開するための構成です。手順は [docs/deploy.md](docs/deploy.md) を参照してください。

## テスト

`root/.env.testing` で指定したデータベースは、テスト実行時に**中身がすべて消えます**。開発用とは別のデータベース（初期設定は `laravel_test`）を先に作成し、指定してください。

```bash
docker compose exec -e DB_HOST=db web php artisan test
```

# UI画面

スクリーンショットは以前の画面のものを含み、現在の表示とは異なる場合があります。

## 一般ユーザー側

### 1.ログイン画面(http://localhost:81/login)
![ログイン画面](image.png)

### 2.Home画面(http://localhost:81/user)
![Home画面](home.png)

### 3.住民一覧画面(http://localhost:81/user/residents)
![住民一覧画面](residents.png)

### 4.自分のプロフィールの編集画面(http://localhost:81/user/residents/住民id/edit)
![プロフィール編集画面](residents_edit.png)

### 5.住民詳細画面(http://localhost:81/user/residents/住民id)
![住民詳細画面](residents_detail.png)

### 6.リマインド一覧画面(http://localhost:81/user/reminds)
![リマインド一覧画面](reminds.png)

### 7.リマインド登録画面(http://localhost:81/user/reminds/create)
![リマインド登録画面](reminds_create.png)

### 8.LLM質問画面(http://localhost:81/user/house_qa)
![LLM質問画面](rule.png)

### 9.その他の画面（スクリーンショット未掲載）
- スケジュール画面(http://localhost:81/user/schedules)
- ホームルール画面(http://localhost:81/user/house_rules)
- アカウント登録画面(http://localhost:81/register)

## 管理ユーザー側

### 1.ホームの選択画面(http://localhost:81/admin/houses)
![ホームの選択画面](houses.png)

### 2.住民管理画面(http://localhost:81/admin/residents)
![住民管理画面](admin_residents.png)

### 3.リマインド一覧画面(http://localhost:81/admin/reminds)
![管理側のリマインド一覧画面](reminds-2.png)

### 4.その他の画面（スクリーンショット未掲載）
- 新規ホーム作成画面(http://localhost:81/workspaces/create)
- 招待コード画面(http://localhost:81/admin/invite-code)
- LINE通知の設定画面(http://localhost:81/admin/line-settings)

## 工夫したポイント

1.EagerLoadを使用して使うクエリの本数を節約してパフォーマンス面を意識した開発を行った

2.ハウスパーティを開く際にトラブル防止用に食べられない食べ物を必須項目にした

3.ホーム内で誰かが我慢しないようにリマインド機能は匿名性を加えた

4.外国人が楽しんで操作を行ってもらえるよう四季に合わせて画面遷移のUIを変更する仕様にした

5.招待コードに7日間の有効期限と再発行機能を付け、退去者や外部の人が後から登録できないようにした

6.ホームごとにデータを分け、他のホームの住民情報やリマインドを見たり操作したりできないようにした

## 対応中

- 詳細画面からの画像追加エラー対処
- `/profile` を開くとエラーになる不具合の修正
