<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_PROTO;
        //利用者が自由に書けるX-Forwarded-Hostは信頼しない（パスワード再設定メールなどのURLを偽のサイトに変えられてしまうため）

    //信頼する転送元は環境ごとに .env の TRUSTED_PROXIES で指定する（本番はCloudflare Tunnelを通すため必要。開発では空）
    protected function proxies()
    {
        return config('app.trusted_proxies');
    }
}
