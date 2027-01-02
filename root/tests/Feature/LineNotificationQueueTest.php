<?php

namespace Tests\Feature;

use App\Jobs\SendLineNotification;
use App\Models\House;
use App\Models\Remind;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class LineNotificationQueueTest extends TestCase
{
    use RefreshDatabase;

    private House $house;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['queue.default' => 'database']);
        $this->house = House::create(['name' => 'テストハウス', 'line_channel_access_token' => 'secret-token', 'line_group_id' => 'C123']);
    }

    private function postRemind(): void
    {
        $this->actingAs(User::factory()->create(['house_id' => $this->house->id]))
            ->post('/user/reminds', ['title' => 'お知らせ', 'comment' => '-', 'category' => 'Trash', 'notify_line' => 1])
            ->assertSessionHasNoErrors()->assertRedirect(route('user.reminds.index'));
    }

    private function work(): void
    {
        Artisan::call('queue:work', ['--once' => true, '--sleep' => 0]);
    }

    public function test_remind_is_saved_without_waiting_for_line_and_the_worker_sends_it(): void
    {
        Http::fake(['api.line.me/*' => Http::response([])]);

        $this->postRemind();
        Http::assertNothingSent();
        $this->assertDatabaseCount('jobs', 1);
        //トークンはキューのテーブルに残さない
        $this->assertStringNotContainsString('secret-token', DB::table('jobs')->value('payload'));

        $this->work();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['to'] === 'C123' && str_contains($request['messages'][0]['text'], 'お知らせ'));
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_temporary_errors_are_retried_with_the_same_key_up_to_three_times(): void
    {
        $keys = [];
        Http::fake(function ($request) use (&$keys) {
            $keys[] = $request->header('X-Line-Retry-Key')[0];

            return count($keys) === 1 ? throw new ConnectionException('timeout') : Http::response([], 500);
        });

        $this->postRemind();
        $this->work();
        //待ち時間が過ぎるまでは再送信しない
        $this->work();
        $this->assertCount(1, $keys);

        $this->travel(11)->seconds();
        $this->work();
        $this->travel(61)->seconds();
        $this->work();

        $this->assertCount(3, $keys);
        $this->assertCount(1, array_unique($keys));
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);
        $this->assertSame(1, Remind::count());
    }

    private function sendOnceWithStatus(int $status): void
    {
        Log::spy();
        Http::fake(['api.line.me/*' => Http::response([], $status)]);
        SendLineNotification::dispatch($this->house->id, 'x');
        $this->work();

        Http::assertSentCount(1);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_wrong_settings_are_logged_without_retrying(): void
    {
        $this->sendOnceWithStatus(401);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_already_accepted_notification_is_treated_as_sent(): void
    {
        $this->sendOnceWithStatus(409);
        Log::shouldNotHaveReceived('warning');
    }

    public function test_nothing_is_sent_when_the_house_or_settings_are_gone(): void
    {
        Http::fake();

        SendLineNotification::dispatch($this->house->id, 'x');
        $this->house->update(['line_channel_access_token' => null, 'line_group_id' => null]);
        $this->work();
        SendLineNotification::dispatch($this->house->id, 'x');
        $this->house->delete();
        $this->work();

        Http::assertNothingSent();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_remind_is_saved_even_if_sending_fails_without_a_worker(): void
    {
        //syncはその場で送信する設定（テストや、ワーカーを使わない環境）
        config(['queue.default' => 'sync']);
        Http::fake(['api.line.me/*' => Http::response([], 500)]);

        $this->postRemind();
        $this->assertSame(1, Remind::count());
    }
}
