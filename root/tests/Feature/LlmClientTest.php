<?php

namespace Tests\Feature;

use App\Services\AI\HouseRuleAIService;
use App\Services\AI\LlmClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LlmClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests(); // テストから実際のLLMへ送信しない
        //手元の .env の値に左右されないように固定する
        config([
            'llm.providers.openai' => ['base_url' => 'https://api.openai.com/v1', 'model' => 'gpt-4o-mini', 'api_key' => 'dummy-key', 'requires_api_key' => true],
            'llm.providers.ollama' => ['base_url' => 'http://host.docker.internal:11434/v1/', 'model' => 'qwen3:4b-instruct', 'requires_api_key' => false],
        ]);
    }

    private function ask(): string
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['role' => 'assistant', 'content' => '火曜日です']]]])]);

        return app(LlmClient::class)->chat([['role' => 'user', 'content' => 'ゴミの日は？']], ['max_tokens' => 10]);
    }

    public function test_openai_is_called_with_the_api_key(): void
    {
        config(['llm.provider' => 'openai']);
        $this->assertSame('火曜日です', $this->ask());

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer dummy-key')
            && $request['model'] === 'gpt-4o-mini'
            && $request['max_tokens'] === 10
            && $request['messages'][0]['content'] === 'ゴミの日は？');
    }

    public function test_ollama_is_called_without_the_openai_key(): void
    {
        config(['llm.provider' => 'ollama']);
        $this->assertSame('火曜日です', $this->ask());

        Http::assertSent(fn (Request $request) => $request->url() === 'http://host.docker.internal:11434/v1/chat/completions'
            && ! $request->hasHeader('Authorization')
            && $request['model'] === 'qwen3:4b-instruct');
    }

    public function test_wrong_settings_show_the_fallback_message_without_sending(): void
    {
        Http::fake();
        $answer = fn () => app(HouseRuleAIService::class)->answer('ゴミの日は？', null);

        config(['llm.provider' => 'unknown']);
        $this->assertStringContainsString('回答システムが利用できません', $answer());

        config(['llm.provider' => 'openai', 'llm.providers.openai.api_key' => null]);
        $this->assertStringContainsString('回答システムが利用できません', $answer());

        Http::assertNothingSent();

        //原因がログから分かるように、例外には間違っている値を入れる
        config(['llm.provider' => 'unknown']);
        $this->expectExceptionMessage('LLM_PROVIDERの値が正しくありません: unknown（');
        app(LlmClient::class)->chat([]);
    }

    public function test_api_errors_show_the_fallback_message(): void
    {
        config(['llm.provider' => 'ollama']);
        Http::fake(['*' => Http::response(['error' => ['message' => 'model not found']], 404)]);

        $this->assertStringContainsString('回答システムが利用できません', app(HouseRuleAIService::class)->answer('ゴミの日は？', null));
    }
}
