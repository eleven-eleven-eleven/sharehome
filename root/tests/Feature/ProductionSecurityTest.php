<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AI\HouseRuleAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProductionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-For' => '203.0.113.5',
        'X-Forwarded-Host' => 'evil.example',
    ];

    private function seen(): array
    {
        Route::get('/_seen', fn () => ['secure' => request()->secure(), 'ip' => request()->ip(), 'host' => request()->getHost()]);

        return $this->get('/_seen', self::HEADERS)->json();
    }

    public function test_forwarded_https_and_ip_are_used_behind_the_trusted_proxy(): void
    {
        config(['app.trusted_proxies' => '*']);

        $this->assertSame(['secure' => true, 'ip' => '203.0.113.5', 'host' => 'localhost'], $this->seen());
    }

    public function test_forwarded_headers_are_ignored_without_a_trusted_proxy(): void
    {
        config(['app.trusted_proxies' => null]);

        $this->assertSame(['secure' => false, 'ip' => '127.0.0.1', 'host' => 'localhost'], $this->seen());
    }

    public function test_questions_to_the_llm_are_limited_per_user(): void
    {
        $this->mock(HouseRuleAIService::class)->shouldReceive('answer')->times(11)->andReturn('回答');

        $this->actingAs(User::factory()->create());
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/user/house_qa', ['question' => 'Q'])->assertOk();
        }
        $this->postJson('/user/house_qa', ['question' => 'Q'])->assertStatus(429);

        //ほかの住民は引き続き質問できる
        $this->actingAs(User::factory()->create())->postJson('/user/house_qa', ['question' => 'Q'])->assertOk();
    }
}
