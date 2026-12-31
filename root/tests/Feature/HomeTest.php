<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\HouseRule;
use App\Models\Remind;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_reminds_and_forecast(): void
    {
        //外部の天気APIは呼ばない
        Http::fake(['api.openweathermap.org/*' => Http::response(['list' => [[
            'dt' => now()->setTime(12, 0)->timestamp,
            'main' => ['temp_min' => 3, 'temp_max' => 11],
            'weather' => [['main' => 'Rain', 'description' => '雨']],
        ]]])]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/user')
            ->assertOk()
            ->assertDontSee('こんにちは')
            ->assertDontSee('<h1 class="h2">', false)
            ->assertSee('data-feather="home"', false)
            ->assertSee('class="home-main"', false)
            ->assertSee(__('app.home.recent_reminds_title'))
            ->assertSee('11°');
    }

    public function test_news_shows_this_months_schedules_and_new_rules_of_own_house(): void
    {
        Http::fake(['api.openweathermap.org/*' => Http::response(['list' => []])]);
        $this->travelTo('2026-12-15 12:00:00');

        $house = House::create(['name' => 'テストハウス']);
        $other = House::create(['name' => '別ハウス']);
        $user = User::factory()->create(['house_id' => $house->id]);

        foreach ([['今月の会', '2026-12-31', $house], ['来月の会', '2027-01-01', $house], ['別ハウスの会', '2026-12-31', $other]] as [$title, $date, $owner]) {
            Schedule::create(['title' => $title, 'date' => $date, 'house_id' => $owner->id]);
        }
        foreach ([['新しいルール', now(), $house], ['古いルール', now()->subDays(31), $house], ['取り込み済みルール', null, $house], ['別ハウスのルール', now(), $other]] as [$content, $createdAt, $owner]) {
            $rule = HouseRule::create(['category' => 'その他', 'content' => $content, 'house_id' => $owner->id]);
            HouseRule::whereKey($rule->id)->update(['created_at' => $createdAt]);
        }

        $this->actingAs($user)->get('/user')
            ->assertOk()
            ->assertSeeInOrder(['NEWS', '新着リマインド', '今月の予定', '今月の会', '新規ルール', '新しいルール'])
            ->assertDontSee('来月の会')
            ->assertDontSee('別ハウスの会')
            ->assertDontSee('古いルール')
            ->assertDontSee('取り込み済みルール')
            ->assertDontSee('別ハウスのルール');
    }

    public function test_only_news_groups_with_data_are_open_by_default(): void
    {
        Http::fake(['api.openweathermap.org/*' => Http::response(['list' => []])]);
        $house = House::create(['name' => 'テストハウス']);
        $user = User::factory()->create(['house_id' => $house->id]);

        //各グループが開いているか（リマインド・予定・ルールの順）
        $openStates = function () use ($user) {
            $html = $this->actingAs($user)->get('/user')->assertOk()->getContent();
            preg_match_all('/<details class="home-news-group"([^>]*)>/', $html, $matches);

            return array_map(fn ($attributes) => trim($attributes) === 'open', $matches[1]);
        };

        $this->assertSame([false, false, false], $openStates());

        Schedule::create(['title' => 'BBQ', 'date' => now()->toDateString(), 'house_id' => $house->id]);
        $this->assertSame([false, true, false], $openStates());

        Remind::create(['title' => 'A', 'comment' => '-', 'category' => 'Trash', 'remind_date' => now()->toDateString(), 'house_id' => $house->id]);
        HouseRule::create(['category' => 'その他', 'content' => 'B', 'house_id' => $house->id]);
        $this->assertSame([true, true, true], $openStates());
    }
}
