<?php

namespace Tests\Feature;

use App\Services\Weather\WeatherService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class WeatherCacheTest extends TestCase
{
    private function response(float $temp)
    {
        return Http::response(['list' => [
            ['dt' => now()->timestamp, 'main' => ['temp_min' => $temp, 'temp_max' => $temp], 'weather' => [['main' => 'Clear', 'description' => '晴天']]],
        ]]);
    }

    private function maxTemp(): ?float
    {
        return app(WeatherService::class)->getTokyoForecast()[0]['temp_max'] ?? null;
    }

    public function test_forecast_is_reused_for_30_minutes(): void
    {
        Http::fakeSequence()->pushResponse($this->response(10))->pushResponse($this->response(20));

        $this->assertEquals(10, $this->maxTemp());
        $this->travel(29)->minutes();
        $this->assertEquals(10, $this->maxTemp());
        Http::assertSentCount(1);

        $this->travel(2)->minutes();
        $this->assertEquals(20, $this->maxTemp());
        Http::assertSentCount(2);
    }

    public function test_failure_is_kept_for_only_one_minute(): void
    {
        Http::fakeSequence()->push([], 500)->pushResponse($this->response(10));

        $this->assertNull($this->maxTemp());
        $this->assertNull($this->maxTemp());
        Http::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->assertEquals(10, $this->maxTemp());
    }

    public function test_api_key_is_not_written_to_the_log(): void
    {
        Log::spy();
        Http::fake(fn () => throw new ConnectionException('timeout for https://api.openweathermap.org/data/2.5/forecast?q=Tokyo&appid=secret-key&units=metric'));

        $this->assertNull($this->maxTemp());
        Log::shouldHaveReceived('error')->once()->withArgs(fn ($message) => ! str_contains($message, 'secret-key') && str_contains($message, 'timeout'));
    }
}
