# 本番環境へのデプロイ手順

## 構成

```
利用者 ─HTTPS→ Cloudflare（DNS・SSL）─Tunnel→ AWS EC2（Docker Compose）
                                                ├ cloudflared：Cloudflareとの接続
                                                ├ web：PHP 8.3 + Apache（Laravel）
                                                ├ queue：LINE通知を送るワーカー
                                                └ db：MySQL 8.0
```

- サーバーは外部からの接続を受け付けるポートを開けない。公開はCloudflare Tunnel、サーバーの操作はAWSのSession Managerで行う
- 開発用とはファイルが分かれている

| ファイル | 内容 |
|------|------|
| `docker-compose.prod.yml` | 本番用の構成 |
| `docker/prod/` | 本番用イメージ（Xdebug・Debugbar・Node.jsなどの開発用ツールを含まない） |
| `.env.production.example` | 本番用の設定のひな形 |
| `deploy/deploy.sh` | 初回の公開と更新に使うスクリプト |

## 1. ドメインの準備（Cloudflare）

1. Cloudflareのアカウントを作り、2段階認証を有効にする
2. ドメインを用意する（Cloudflare Registrarで取得するか、他社で取得したドメインをCloudflareに追加する）

## 2. サーバーの準備（AWS）

1. AWSのアカウントを作り、ルートユーザーの多要素認証（MFA）を有効にする
2. AWS Budgetsで予算アラートを設定する（例：月$10を超えたらメール）
3. IAMロールを作る。信頼するサービスは「EC2」、ポリシーは `AmazonSSMManagedInstanceCore` だけを付ける
4. EC2インスタンスを作る

| 項目 | 設定 |
|------|------|
| リージョン | 東京（ap-northeast-1） |
| OS | Ubuntu Server 24.04 LTS（x86） |
| インスタンスタイプ | t3.small（メモリ2GB） |
| キーペア | なし（Session Managerで接続するため） |
| パブリックIP | 自動割り当てを有効（サーバーから外部へ通信するために必要） |
| セキュリティグループ | **インバウンドルールをすべて削除**。アウトバウンドは初期設定のまま |
| ストレージ | 20GB（gp3、暗号化を有効） |
| IAMインスタンスプロフィール | 手順3のロール |

5. EC2の画面で「接続」→「セッションマネージャー」から接続し、次を実行する

```bash
sudo -iu ubuntu

# スワップ（イメージの作成時などにメモリが足りなくなるのを防ぐ）
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile
sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab

# Docker
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker ubuntu
exit   # もう一度 sudo -iu ubuntu を実行すると、dockerが使えるようになる
```

## 3. Tunnelの作成（Cloudflare）

1. CloudflareのZero Trustの画面で、Tunnel（種類はCloudflared）を作る
2. 表示されたコマンドの中の、長いトークンだけを控える（コマンドは実行しない）
3. 公開するホスト名（例：`sharehome.example.com`）を追加し、接続先のサービスを `http://web:80` にする
4. ドメインのSSL/TLS設定で「常にHTTPSを使用」を有効にする

トークンを知っている人は、このTunnelに接続できる。Gitやチャットに貼らない。

## 4. 公開

```bash
git clone https://github.com/eleven-eleven-eleven/sharehome.git
cd sharehome
cp .env.production.example .env.production
chmod 600 .env.production

echo "base64:$(openssl rand -base64 32)"   # APP_KEY に使う
openssl rand -hex 24                       # DB_PASSWORD に使う
nano .env.production                       # 値を入れる

./deploy/deploy.sh
```

終わったら `APP_URL` のアドレスを開き、「新規ワークスペース」から最初の管理ユーザーを作る。本番ではテスト用のアカウントは作られない。

`DB_PASSWORD` はDBの初回作成時にだけ設定される。後から `.env.production` だけを変えると接続できなくなる。

## 更新

```bash
cd ~/sharehome && git pull && ./deploy/deploy.sh
```

切り替えのとき、数秒から数十秒ほど表示できなくなる。

## 困ったとき

```bash
cd ~/sharehome
alias prod='docker compose --env-file .env.production -f docker-compose.prod.yml'
prod ps                    # 動いているか
prod logs --tail 100 web   # Laravelのエラー
prod logs --tail 100 queue # LINE通知の送信
prod exec web php artisan queue:failed   # 送信できなかった通知
prod logs cloudflared      # Cloudflareとの接続
```

`prod down -v` は、DBとアップロードされたファイルも**すべて削除する**ので使わない。
