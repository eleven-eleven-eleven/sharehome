<?php

namespace App\Services\AI;

use App\Models\House;
use App\Services\HouseDocument\DocumentExcerptService;
use App\Services\HouseRule\HouseRuleService;
use Illuminate\Support\Facades\Log;

class HouseRuleAIService
{
    public function __construct(
        private HouseRuleService $houseRuleService,
        private DocumentExcerptService $documentExcerptService,
        private LlmClient $llmClient
    ) {
    }

    //$houseId: 質問した住民のハウス。「ルールを確認する」画面のルールと、管理者が登録した資料をもとに回答する
    public function answer(string $question, ?int $houseId): string
    {
        try {
            //OpenAIとOllamaのどちらに送るかはLlmClientが .env の設定を見て決める
            return $this->llmClient->chat([
                [
                    'role' => 'system',
                    'content' => $this->systemPrompt($houseId, $question)
                ],
                [
                    'role' => 'user',
                    'content' => $question
                ]
            ], [
                'temperature' => 0.7,
                'max_tokens' => 1000, // 管理者が長めの文字数を指定しても途中で切れにくいようにする
            ]);

        } catch (\Throwable $e) {
            Log::error('HouseRuleAI Error: ' . $e->getMessage());
            return 'すみません。現在回答システムが利用できません。管理者にお問い合わせください。';
        }
    }

    //LLMへの指示文を作る。ハウスルール、資料（長い場合は質問に関係する部分）、管理者が登録した回答のしかたを含める
    public function systemPrompt(?int $houseId, string $question = ''): string
    {
        $prompt = "あなたはシェアハウスの管理アシスタントです。以下のハウスルールと資料に基づいて、住民の質問に丁寧に答えてください。ハウスルールにも資料にも書いていないことは付け足さず、『ハウスルールや資料に記載されていないため、管理者にご相談ください』と答えてください。\n\n【ハウスルール】\n"
            .$this->houseRuleService->toText($houseId);

        $documents = $this->documentExcerptService->toText($houseId, $question);
        if ($documents !== '') {
            $prompt .= "\n\n【資料】\n".$documents;
        }

        $instructions = House::find($houseId)?->answer_instructions;
        if ($instructions) {
            $prompt .= "\n\n【回答のしかた】\n次の指定に従って答えてください。ただし、ハウスルールにも資料にも書いていないことを推測で答えてはいけません。\n".$instructions;
        }

        return $prompt;
    }
}
