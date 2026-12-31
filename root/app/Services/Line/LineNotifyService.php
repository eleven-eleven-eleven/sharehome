<?php

namespace App\Services\Line;

use App\Models\House;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LineNotifyService
{
    /**
     * ハウスごとに登録されたLINEグループへ送信する（未設定のハウスでは何もしない）
     */
    public function sendMessage(?House $house, string $message): void
    {
        if (! $house?->hasLineSettings()) {
            return;
        }

        try {
            $response = Http::timeout(10)->withToken($house->line_channel_access_token)
                ->post('https://api.line.me/v2/bot/message/push', [
                    'to' => $house->line_group_id,
                    'messages' => [
                        ['type' => 'text', 'text' => $message],
                    ],
                ]);

            //設定の入力間違いなどに気づけるよう記録する（トークンはログに残さない）
            if ($response->failed()) {
                Log::warning('LINE通知に失敗しました', ['house_id' => $house->id, 'status' => $response->status()]);
            }
        } catch (\Exception $e) {
            //LINEに接続できなくても、リマインドの登録自体は続ける
            Log::error('LINE通知エラー: '.$e->getMessage(), ['house_id' => $house->id]);
        }
    }
}
