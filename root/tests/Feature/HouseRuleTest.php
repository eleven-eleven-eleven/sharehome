<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\HouseRule;
use App\Models\User;
use App\Services\AI\HouseRuleAIService;
use App\Services\HouseRule\HouseRuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HouseRuleTest extends TestCase
{
    use RefreshDatabase;

    private House $house;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->house = House::create(['name' => 'テストハウス']);
        $this->user = User::factory()->create(['house_id' => $this->house->id]);
    }

    private function rule(string $content, ?House $house = null, string $category = 'ゴミ出し'): HouseRule
    {
        return HouseRule::create(['category' => $category, 'content' => $content, 'house_id' => ($house ?? $this->house)->id]);
    }

    public function test_user_can_view_rules_of_own_house(): void
    {
        $this->rule('可燃ゴミは火曜日');
        $this->rule('別ハウスのルール', House::create(['name' => '別']));

        $this->actingAs($this->user)->get('/user/house_rules')
            ->assertOk()
            ->assertSee('可燃ゴミは火曜日')
            ->assertDontSee('別ハウスのルール')
            ->assertSee('ルールを確認する')
            ->assertSee('LLM質問機能')
            ->assertSee('href="'.route('user.house_qa.index').'"', false)
            ->assertSee('<details class="sidebar-group"  open', false);
    }

    public function test_user_can_add_a_rule(): void
    {
        $this->actingAs($this->user)
            ->post('/user/house_rules', ['category' => '駐輪場', 'content' => '1人1台まで'])
            ->assertRedirect('/user/house_rules');

        $this->assertDatabaseHas('house_rules', ['category' => '駐輪場', 'content' => '1人1台まで', 'house_id' => $this->house->id]);

        $this->post('/user/house_rules', [])->assertSessionHasErrors(['category', 'content']);
    }

    public function test_user_can_delete_only_rules_of_own_house(): void
    {
        $own = $this->rule('A');
        $other = $this->rule('B', House::create(['name' => '別']));

        $this->actingAs($this->user)->delete("/user/house_rules/{$own->id}")->assertRedirect('/user/house_rules');
        $this->delete("/user/house_rules/{$other->id}")->assertForbidden();

        $this->assertModelMissing($own);
        $this->assertModelExists($other);
    }

    public function test_checked_rule_disappears_from_home_only_for_that_user(): void
    {
        Http::fake(['api.openweathermap.org/*' => Http::response(['list' => []])]);
        $rule = $this->rule('駐輪は1人1台');
        $other = $this->rule('B', House::create(['name' => '別']));

        $this->actingAs($this->user)->get('/user')->assertSee('駐輪は1人1台')->assertDontSee('すべて見る');
        $this->from('/user')->patch("/user/house_rules/{$rule->id}/check")->assertRedirect('/user');
        //二重に押してもエラーにならない
        $this->from('/user')->patch("/user/house_rules/{$rule->id}/check")->assertRedirect('/user');
        $this->patch("/user/house_rules/{$other->id}/check")->assertForbidden();

        $this->get('/user')->assertOk()->assertDontSee('駐輪は1人1台');
        $this->get('/user/house_rules')->assertSee('駐輪は1人1台');

        //同じハウスの別の住民には引き続き表示される
        $this->actingAs(User::factory()->create(['house_id' => $this->house->id]))
            ->get('/user')->assertSee('駐輪は1人1台');

        //チェック済みのルールも削除できる
        $this->delete("/user/house_rules/{$rule->id}")->assertRedirect();
        $this->assertModelMissing($rule);
    }

    public function test_llm_uses_the_registered_rules_of_own_house(): void
    {
        $this->rule('可燃ゴミは火曜日');
        $this->rule('別ハウスのルール', House::create(['name' => '別']));

        $this->assertSame("【ゴミ出し】\n- 可燃ゴミは火曜日", app(HouseRuleService::class)->toText($this->house->id));
    }

    public function test_question_is_answered(): void
    {
        //外部APIは呼ばず、質問者のハウスIDが渡ることだけを確認する
        $this->mock(HouseRuleAIService::class)
            ->shouldReceive('answer')->once()->with('ゴミの日は？', $this->house->id)->andReturn('火曜日です');

        $this->actingAs($this->user)->postJson('/user/house_qa', ['question' => 'ゴミの日は？'])
            ->assertOk()->assertJson(['answer' => '火曜日です']);
    }
}
