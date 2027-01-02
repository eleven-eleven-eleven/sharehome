<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Remind;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RemindReplyTest extends TestCase
{
    use RefreshDatabase;

    private Remind $remind;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $house = House::create(['name' => 'テストハウス']);
        $this->remind = Remind::create([
            'title' => 'ゴミ出し', 'comment' => '-', 'category' => 'Trash',
            'remind_date' => now()->toDateString(), 'house_id' => $house->id,
        ]);
        $this->user = User::factory()->create(['house_id' => $house->id, 'name' => '返信した人']);
    }

    public function test_reply_is_anonymous_and_shown_to_the_house(): void
    {
        Http::fake(['api.openweathermap.org/*' => Http::response(['list' => []])]);

        $html = $this->actingAs($this->user)->postJson("/user/reminds/{$this->remind->id}/replies", ['body' => '<b>了解です</b>'])
            ->assertOk()->json('html');
        $this->assertStringContainsString('&lt;b&gt;了解です', $html);
        $this->assertStringNotContainsString('返信した人', $html);

        //投稿者につながる情報は保存しない
        $this->assertEqualsCanonicalizing(['id', 'remind_id', 'body', 'created_at', 'updated_at'], Schema::getColumnListing('remind_replies'));

        //同じハウスの別の住民には、一覧とNEWSの両方で見えるが、名前は分からない
        $this->actingAs(User::factory()->create(['house_id' => $this->user->house_id]));
        foreach (['/user/reminds', '/user'] as $page) {
            $this->get($page)->assertOk()->assertSee('了解です')->assertSee('返信 1件')->assertDontSee('返信した人');
        }
    }

    public function test_invalid_reply_and_other_house_are_rejected(): void
    {
        $url = "/user/reminds/{$this->remind->id}/replies";
        $this->actingAs($this->user)->postJson($url, ['body' => ''])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => str_repeat('あ', 501)])->assertJsonValidationErrors('body');

        $outsider = User::factory()->create(['house_id' => House::create(['name' => '別ハウス'])->id]);
        $this->actingAs($outsider)->postJson($url, ['body' => 'A'])->assertForbidden();
        $this->assertDatabaseCount('remind_replies', 0);
    }

    public function test_replies_are_deleted_with_the_remind(): void
    {
        $this->actingAs($this->user)->from('/user/reminds')
            ->post("/user/reminds/{$this->remind->id}/replies", ['body' => 'A'])->assertRedirect('/user/reminds');
        $this->assertDatabaseCount('remind_replies', 1);

        $this->delete("/user/reminds/{$this->remind->id}");
        $this->assertDatabaseCount('remind_replies', 0);
    }
}
