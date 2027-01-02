<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Remind;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RemindCheckTest extends TestCase
{
    use RefreshDatabase;

    private House $house;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
        $this->house = House::create(['name' => 'テストハウス']);
    }

    private function remind(string $title): Remind
    {
        return Remind::create(['title' => $title, 'comment' => '-', 'category' => 'Trash', 'remind_date' => now()->toDateString(), 'house_id' => $this->house->id]);
    }

    public function test_checked_remind_disappears_from_home_only_for_that_user(): void
    {
        [$user, $other] = User::factory()->count(2)->create(['house_id' => $this->house->id]);
        $remind = $this->remind('ゴミ出しのお願い');

        //2回押しても1件だけ記録する
        $this->actingAs($user)->patch("/user/reminds/{$remind->id}/check")->assertRedirect();
        $this->patch("/user/reminds/{$remind->id}/check")->assertRedirect();
        $this->assertDatabaseCount('remind_checks', 1);

        $this->get('/user')->assertOk()->assertDontSee('ゴミ出しのお願い');
        //リマインド自体は残り、履歴では見られる
        $this->get('/user/reminds')->assertOk()->assertSee('ゴミ出しのお願い');
        $this->actingAs($other)->get('/user')->assertOk()->assertSee('ゴミ出しのお願い');

        $this->delete("/user/reminds/{$remind->id}")->assertRedirect();
        $this->assertDatabaseCount('remind_checks', 0);
    }

    public function test_new_residents_do_not_see_old_reminds(): void
    {
        $this->travel(-31)->days();
        $this->remind('昔のリマインド');
        $this->travelBack();
        $this->travel(-10)->days();
        $this->remind('最近のリマインド');
        $this->travelBack();

        $this->actingAs(User::factory()->create(['house_id' => $this->house->id]))->get('/user')->assertOk()
            ->assertSee('最近のリマインド')->assertDontSee('昔のリマインド');
    }
}
