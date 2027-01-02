<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\HouseDocument;
use App\Models\HouseRule;
use App\Models\User;
use App\Services\AI\HouseRuleAIService;
use App\Services\HouseDocument\DocumentExcerptService;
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
        $this->actingAs($this->user)->postJson('/user/remind_categories', ['name' => '駐輪場'])->assertCreated();
        $this->post('/user/house_rules', ['category' => '駐輪場', 'content' => '1人1台まで'])
            ->assertRedirect('/user/house_rules');

        $this->assertDatabaseHas('house_rules', ['category' => '駐輪場', 'content' => '1人1台まで', 'house_id' => $this->house->id]);

        $this->post('/user/house_rules', [])->assertSessionHasErrors(['category', 'content']);
    }

    public function test_categories_are_shared_with_reminds(): void
    {
        $this->rule('残るルール', null, 'Trash');
        $this->actingAs($this->user)->postJson('/user/remind_categories', ['name' => '騒音'])->assertCreated();
        foreach (['/user/house_rules', '/user/reminds/create'] as $page) {
            $this->get($page)->assertOk()->assertSee('value="騒音"', false)->assertSee('value="Trash"', false);
        }

        //削除すると両方の選択肢から消え、登録済みのルールは残る
        $this->deleteJson('/user/remind_categories/'.$this->house->remindCategories()->where('name', 'Trash')->value('id'))->assertNoContent();
        foreach (['/user/house_rules', '/user/reminds/create'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('value="Trash"', false);
        }
        $this->get('/user/house_rules')->assertSee('残るルール');
        $this->post('/user/house_rules', ['category' => 'Trash', 'content' => 'A'])->assertSessionHasErrors('category');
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

    private function document(string $content, ?House $house = null, string $name = '規約.txt'): void
    {
        HouseDocument::create(['house_id' => ($house ?? $this->house)->id, 'original_name' => $name, 'file_path' => 'x', 'content' => $content]);
    }

    public function test_llm_is_given_both_rules_and_documents_of_own_house(): void
    {
        $this->rule('可燃ゴミは火曜日');
        $this->document('駐輪場は1人1台まで');
        $this->document('別ハウスの資料', House::create(['name' => '別']));
        config(['llm.provider' => 'ollama']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => '1台です']]]])]);

        $this->actingAs($this->user)->postJson('/user/house_qa', ['question' => '自転車は何台？'])
            ->assertOk()->assertJson(['answer' => '1台です']);

        Http::assertSent(function ($request) {
            $prompt = $request['messages'][0]['content'];

            return str_contains($prompt, '可燃ゴミは火曜日') && str_contains($prompt, "《規約.txt》\n駐輪場は1人1台まで")
                && ! str_contains($prompt, '別ハウスの資料');
        });
    }

    public function test_only_related_parts_of_long_documents_are_given_to_the_llm(): void
    {
        config(['llm.document_chars' => 700]);
        $filler = implode("\n", array_fill(0, 200, '共用廊下の照明と空調の点検について定めます。'));
        $this->document($filler."\n粗大ごみ は事前に市へ申し込みます。\n".$filler);

        $text = app(DocumentExcerptService::class)->toText($this->house->id, '粗大ゴミの捨て方は？');
        $this->assertStringContainsString('粗大ごみ は事前に市へ申し込みます。', $text);
        $this->assertLessThan(800, mb_strlen($text));

        //関係する部分がなければ資料は渡さない
        $this->assertSame('', app(DocumentExcerptService::class)->toText($this->house->id, 'XYZ'));
    }

    public function test_question_is_answered(): void
    {
        //外部APIは呼ばず、質問者のハウスIDが渡ることだけを確認する
        $this->mock(HouseRuleAIService::class)
            ->shouldReceive('answer')->once()->with('ゴミの日は？', $this->house->id)->andReturn('火曜日です');

        $this->actingAs($this->user)->postJson('/user/house_qa', ['question' => 'ゴミの日は？'])
            ->assertOk()->assertJson(['answer' => '火曜日です']);
    }

    public function test_question_page_has_no_heading_above_the_form(): void
    {
        $this->actingAs($this->user)->get('/user/house_qa')->assertOk()
            ->assertSee('id="qaForm"', false)
            ->assertDontSee('<h1', false);
    }
}
