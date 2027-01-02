<?php

namespace App\Services\Line;

use App\Jobs\SendLineNotification;
use App\Models\House;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class LineNotifyService
{
    /**
     * ハウスごとに登録されたLINEグループへの通知をキューに入れる（未設定のハウスでは何もしない）
     * 実際の送信はワーカーが行うため、画面の表示はLINEの応答を待たない
     */
    public function queueMessage(?House $house, string $message): void
    {
        if (! $house?->hasLineSettings()) {
            return;
        }

        try {
            SendLineNotification::dispatch($house->id, $message);
        } catch (Throwable $e) {
            //キューに入れられなくても、リマインドの登録自体は続ける
            Log::error('LINE通知をキューに登録できませんでした: '.$e->getMessage(), ['house_id' => $house->id]);
        }
    }

    /**
     * LINEへ送信する（SendLineNotificationジョブから呼ばれる）
     * 時間をおけば成功する可能性がある失敗だけ例外を投げ、キューに再送信させる
     */
    public function send(?House $house, string $message, string $retryKey): void
    {
        if (! $house?->hasLineSettings()) {
            return;
        }

        //接続できない場合やタイムアウトは、ここで例外になる
        $response = Http::timeout(10)->withToken($house->line_channel_access_token)
            ->withHeaders(['X-Line-Retry-Key' => $retryKey])
            ->post('https://api.line.me/v2/bot/message/push', [
                'to' => $house->line_group_id,
                'messages' => [
                    ['type' => 'text', 'text' => $message],
                ],
            ]);

        //409は「同じキーの通知を受付済み」という意味なので、送信できている
        if ($response->successful() || $response->status() === 409) {
            return;
        }

        //LINE側の一時的な不具合
        if ($response->serverError()) {
            $response->throw();
        }

        //設定の入力間違いなどは、再送信しても結果が変わらないため記録だけする（トークンはログに残さない）
        Log::warning('LINE通知に失敗しました', ['house_id' => $house->id, 'status' => $response->status()]);
    }
}
