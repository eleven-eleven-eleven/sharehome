<?php

namespace App\Jobs;

use App\Models\House;
use App\Services\Line\LineNotifyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

//LINE通知を画面の処理とは別に送るジョブ（ShouldQueueを付けると、キューに入ってワーカーが実行する）
class SendLineNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    //最初の1回を含めた送信回数の上限
    public int $tries = 3;

    //再送信のときもLINEが「同じ通知」と判断できるようにするキー。二重に届くのを防ぐ
    public string $retryKey;

    //トークンがキューのテーブルに残らないよう、ハウスはIDだけを渡し、設定は送信するときに読み込む
    public function __construct(
        public int $houseId,
        public string $message
    ) {
        $this->retryKey = (string) Str::uuid();
    }

    //失敗したときに、次の送信まで待つ秒数（1回目の失敗後は10秒、2回目の失敗後は60秒）
    public function backoff(): array
    {
        return [10, 60];
    }

    //handle()の引数は、ワーカーがDIで渡してくれる
    public function handle(LineNotifyService $lineNotifyService): void
    {
        //送信を待つ間にハウスが削除された場合はnullになり、何も送らない
        $lineNotifyService->send(House::find($this->houseId), $this->message, $this->retryKey);
    }

    //上限まで送信しても失敗したときに呼ばれる
    public function failed(?Throwable $e): void
    {
        Log::error('LINE通知を送信できませんでした: '.$e?->getMessage(), ['house_id' => $this->houseId]);
    }
}
