<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Remind;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemindIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-31 12:00:00');
        $house = House::create(['name' => 'テストハウス']);
        $other = House::create(['name' => '別ハウス']);
        foreach ([
            ['今月の連絡', '2026-12-31', 'Trash', $house],
            ['今月の台所', '2026-12-01', 'Kitchen', $house],
            ['先月の連絡', '2026-11-30', 'Trash', $house],
            ['別ハウスの連絡', '2026-12-31', 'Trash', $other],
        ] as [$title, $date, $category, $owner]) {
            Remind::create(['title' => $title, 'comment' => '-', 'category' => $category, 'remind_date' => $date, 'house_id' => $owner->id]);
        }
        $this->actingAs(User::factory()->create(['house_id' => $house->id]));
    }

    public function test_current_month_is_shown_without_search_and_create_button(): void
    {
        $response = $this->get('/user/reminds')->assertOk()
            ->assertDontSee('<h1 class="h2">', false)
            ->assertSee('2026年12月')
            ->assertSeeInOrder(['今月の連絡', '今月の台所'])
            ->assertDontSee('先月の連絡')
            ->assertDontSee('別ハウスの連絡')
            ->assertDontSee('name="keyword"', false)
            ->assertSee('month=2026-11', false)
            ->assertDontSee('month=2027-01', false);

        //緑のボタンは、表示中のリマインド2件の返信ボタンだけ（新規登録ボタンなどは置かない）
        $this->assertSame(2, substr_count($response->getContent(), 'class="btn btn-brand"'));
    }

    public function test_history_can_be_viewed_by_month_and_category(): void
    {
        $this->get('/user/reminds?month=2026-11')->assertOk()
            ->assertSee('先月の連絡')
            ->assertDontSee('今月の連絡')
            ->assertSee('month=2026-10', false)
            ->assertSee('month=2026-12', false);

        //月を移動してもカテゴリの選択は保たれる
        $this->get('/user/reminds?month=2026-12&category=Kitchen')->assertOk()
            ->assertSee('今月の台所')
            ->assertDontSee('今月の連絡')
            ->assertSee('month=2026-11&amp;category=Kitchen', false);

        $this->get('/user/reminds?month=invalid')->assertOk()->assertSee('2026年12月');
    }
}
