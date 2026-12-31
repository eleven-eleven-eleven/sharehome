<?php

namespace App\Services\AI;

use App\Models\House;
use App\Services\HouseRule\HouseRuleService;
use OpenAI\Client;
use Illuminate\Support\Facades\Log;

class HouseRuleAIService
{
    private Client $client;

    public function __construct(
        private HouseRuleService $houseRuleService
    ) {
        $this->client = \OpenAI::client(config('services.openai.api_key'));
    }

    //$houseId: 質問した住民のハウス。「ルールを確認する」画面に登録されているルールをもとに回答する
    public function answer(string $question, ?int $houseId): string
    {
        try {
            $response = $this->client->chat()->create([
                'model' => 'gpt-4o-mini', // コスト重視なら gpt-4o-mini
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->systemPrompt($houseId)
                    ],
                    [
                        'role' => 'user',
                        'content' => $question
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 1000, // 管理者が長めの文字数を指定しても途中で切れにくいようにする
            ]);

            return $response->choices[0]->message->content;

        } catch (\Exception $e) {
            \Log::error('HouseRuleAI Error: ' . $e->getMessage());
            return 'すみません。現在回答システムが利用できません。管理者にお問い合わせください。';
        }
    }

    //LLMへの指示文を作る。ハウスルールと、管理者が登録した回答のしかた（文字数・文体など）を含める
    public function systemPrompt(?int $houseId): string
    {
        $prompt = "あなたはシェアハウスの管理アシスタントです。以下のハウスルールに基づいて、住民の質問に丁寧に答えてください。ルールに書いていないことについては、『ハウスルールに記載されていないため、管理者にご相談ください』と答えてください。\n\n【ハウスルール】\n"
            .$this->houseRuleService->toText($houseId);

        $instructions = House::find($houseId)?->answer_instructions;
        if ($instructions) {
            $prompt .= "\n\n【回答のしかた】\n次の指定に従って答えてください。ただし、ルールに書いていないことを推測で答えてはいけません。\n".$instructions;
        }

        return $prompt;
    }
}
