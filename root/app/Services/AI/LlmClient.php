<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

//LLMの呼び出し口。OpenAIとOllamaのどちらを使うかは .env の LLM_PROVIDER で切り替える（設定は config/llm.php）
//OllamaはOpenAI互換のAPI（/v1）を持っているので、接続先・モデル・キーを差し替えるだけで同じ処理で呼び出せる
//（openai-php/client 0.4系は接続先が https:// に固定されていてOllamaにつながらないため、LaravelのHttpを使う）
class LlmClient
{
    //$messages: [['role' => 'system', 'content' => '...'], ['role' => 'user', 'content' => '...']] の形で渡す
    //$options: temperature や max_tokens など。設定の不備や通信の失敗は例外になるので、呼び出し側で処理する
    public function chat(array $messages, array $options = []): string
    {
        $provider = config('llm.provider');
        $settings = config("llm.providers.$provider");

        if (! is_array($settings)) {
            throw new InvalidArgumentException("LLM_PROVIDERの値が正しくありません: {$provider}（openai か ollama を指定してください）");
        }

        $request = Http::acceptJson()
            ->connectTimeout(5) // Ollamaが起動していないときに長く待たせない
            ->timeout(config('llm.timeout'));

        //Ollamaはキー不要なので、キーが必要な呼び出し先のときだけ確認して付ける
        if ($settings['requires_api_key']) {
            if (blank($settings['api_key'])) {
                throw new RuntimeException("LLMのAPIキーが設定されていません: $provider");
            }
            $request->withToken($settings['api_key']);
        }

        $answer = $request->post(rtrim($settings['base_url'], '/').'/chat/completions', [
            ...$options,
            'model' => $settings['model'],
            'messages' => $messages,
        ])->throw()->json('choices.0.message.content');

        if (blank($answer)) {
            throw new RuntimeException("LLMから回答が返りませんでした: $provider");
        }

        return $answer;
    }
}
