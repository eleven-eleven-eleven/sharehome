
# アプリ概要
アプリ名：Share.app

概要：シェアハウス用の住民間の交流用のWEBアプリ

## 想定ユーザー

住民(一般ユーザー)
- 性別・国籍不問の50人規模のシェアハウスに住む20〜40代の住民

管理会社(管理ユーザー)
- 21個のシェアハウスを運営・管理する小規模のシェアハウス管理会社

## 技術スタック

| 項目 | 内容 |
|------|------|
| バックエンド | PHP 8.1/ Laravel 9 /FormRequest / Eager Loading / Laravel Breeze |
| フロントエンド | Blade / CSS(Bootstrap) |
| データベース | MySQL / QueryBuilder |
| インフラ | Docker（Ubuntu環境） |
| 外部API | OpenWeatherMap API、LINE Messaging API |
| AIモデル | Claude Sonnet 5.5 |

---

# 実装機能

## 一般ユーザー側

- ログイン・認証機能
- 現住民のプロフィール一覧機能
- 自分のプロフィールの編集機能(画像追加・削除機能あり)
- 匿名でのリマインド投稿機能
- 特に注目して欲しいリマインドは指定すればグループLINEへも通知する機能

## 管理ユーザー側
- ログイン・認証機能
- 新規住民の登録・削除機能
- 現住民・過去住民のプロフィール一覧機能

# UI画面(一般ユーザー側)

### 1.ログイン前画面(https://localhost/login)
![alt text](image.png)

### 2.ログイン後 Home画面(https://localhost/user)
![alt text](home.png)

### 3.住民一覧画面(https://localhost/user/residents)
![alt text](residents.png)

### 4.自身の住民情報の編集画面(https://localhost/user/residents/住民id/edit)
![alt text](residents_edit.png)

### 5.住民詳細画面(https://localhost/user/住民id番号)
![alt text](residents_detail.png)

### 6.リマインド一覧画面(https://localhost/user/reminds)
![alt text](reminds.png)

### 7.リマインド登録画面(https://localhost/user/reminds)
![alt text](reminds_create.png)

### 8.Q&A ページ画面(https://localhost/user/house_qa)
![alt text](rule.png)

# UI画面(管理ユーザー側)

### 1.ログイン前画面(https://localhost/login)
![alt text](image.png)

### 2.管理ハウスの選択画面(https://localhost/admin/houses)
![alt text](houses.png)

### 3.管理ハウスの住民一覧画面(https://localhost/admin/residents)
![alt text](admin_residents.png)

### 4.管理ハウスの住民新規登録画面(https://localhost/admin/residents/create)
![alt text](residents_create.png)

### 5.管理ハウスのリマインド一覧画面(https://localhost/admin/remainds)
![alt text](reminds-2.png)



## 工夫したポイント

1.EagerLoadを使用して使うクエリの本数を節約してパフォーマンス面を意識した開発を行った

2.ハウスパーティを開く際にトラブル防止用に食べられない食べ物を必須項目にした

3.ハウス内で誰かが我慢しないようにリマインド機能は匿名性を加えた

4.外国人が楽しんで操作を行ってもらえるよう四季に合わせて画面遷移のUIを変更する仕様にした

5.よく注意されることは時間帯によって固定でHome画面にリマインドが表示されるようにした(「土日は洗濯したい人多いから洗濯物はすぐ出して」や「食べ終わったお皿は拭いて元の位置に戻して」など)

## 対応中
- LLM機能
- 詳細画面からの画像追加エラー対処
- PHPUnit によるテストの追加
- アカウント追加機能(現状DBから直接アカウント管理)