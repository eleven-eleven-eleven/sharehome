<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Resident;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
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

    private function schedule(array $data = []): Schedule
    {
        return Schedule::create([
            'title' => 'BBQ', 'date' => '2026-12-31', 'user_id' => $this->user->id, 'house_id' => $this->house->id, ...$data,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/user/schedules')->assertRedirect('/login');
    }

    public function test_any_user_can_add_a_schedule(): void
    {
        $this->actingAs($this->user)->post('/user/schedules', [
            'title' => '鍋パーティー', 'date' => '2026-12-31', 'start_time' => '18:00', 'end_time' => '20:00', 'memo' => '1階キッチン',
        ])->assertRedirect(route('user.schedules.index', ['month' => '2026-12']));

        //同じハウスの別の住民にも表示される
        $this->actingAs(User::factory()->create(['house_id' => $this->house->id]))
            ->get('/user/schedules?month=2026-12')
            ->assertOk()
            ->assertSee('<h1 class="h2">スケジュール</h1>', false)
            ->assertSee('2026年12月')
            ->assertSee('鍋パーティー')
            ->assertSee('18:00〜20:00')
            ->assertSee($this->user->name)
            ->assertDontSee('name="_method" value="DELETE"', false);
    }

    public function test_only_schedules_of_own_house_and_month_are_shown(): void
    {
        $this->schedule(['title' => '別ハウスの予定', 'house_id' => House::create(['name' => '別'])->id]);
        $this->schedule(['title' => '来月の予定', 'date' => '2027-01-01']);

        $this->actingAs($this->user)->get('/user/schedules?month=2026-12')
            ->assertOk()
            ->assertDontSee('別ハウスの予定')
            ->assertDontSee('来月の予定');
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->post('/user/schedules', ['title' => '', 'date' => '2026-13-01', 'start_time' => '20:00', 'end_time' => '18:00'])
            ->assertSessionHasErrors(['title', 'date', 'end_time']);
        $this->post('/user/schedules', ['title' => 'A', 'date' => '2026-12-31', 'end_time' => '18:00'])
            ->assertSessionHasErrors('start_time');
        $this->assertSame(0, Schedule::count());

        $this->get('/user/schedules?month=invalid')->assertOk();
        $this->get('/user/schedules?month[]=2026-12')->assertOk();
    }

    public function test_only_the_creator_can_delete_a_schedule(): void
    {
        $schedule = $this->schedule();

        $this->actingAs(User::factory()->create(['house_id' => $this->house->id]))
            ->delete("/user/schedules/{$schedule->id}")->assertForbidden();
        $this->assertModelExists($schedule);

        $this->actingAs($this->user)->delete("/user/schedules/{$schedule->id}")->assertRedirect();
        $this->assertModelMissing($schedule);
    }

    public function test_each_user_can_put_only_one_reaction(): void
    {
        $schedule = $this->schedule();
        $url = route('user.schedules.react', $schedule);
        $other = User::factory()->create(['house_id' => $this->house->id]);
        $this->actingAs($other)->postJson($url, ['reaction' => 'like'])->assertOk();

        $html = $this->actingAs($this->user)->postJson($url, ['reaction' => 'like'])->assertOk()->json('html');
        $this->assertStringContainsString('<span class="schedule-reaction-count">2</span>', $html);

        //別の絵文字を押すと、増えずに切り替わる
        $html = $this->postJson($url, ['reaction' => 'fire'])->assertOk()->json('html');
        $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));
        $this->assertSame(['fire'], $schedule->reactions()->where('user_id', $this->user->id)->pluck('reaction')->all());

        $this->get('/user/schedules?month=2026-12')->assertOk()->assertSee('aria-label="🔥 1 '.e($this->user->name).'"', false);

        //同じ絵文字をもう一度押すと外れ、他の人の分は残る
        $this->post($url, ['reaction' => 'fire'])->assertRedirect(route('user.schedules.index', ['month' => '2026-12']));
        $this->assertSame([$other->id], $schedule->reactions()->pluck('user_id')->all());

        //予定を削除するとリアクションも消える
        $this->delete("/user/schedules/{$schedule->id}")->assertRedirect();
        $this->assertDatabaseCount('schedule_reactions', 0);
    }

    public function test_calendar_shows_who_registered_the_schedule(): void
    {
        Resident::create(['name' => '登録した人', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => 'residents/icon.jpg', 'user_id' => $this->user->id, 'house_id' => $this->house->id]);
        $this->schedule();
        //登録者のアカウントが削除された予定も、エラーにならず表示できる
        $this->schedule(['title' => '登録者なし', 'user_id' => null]);

        $html = $this->actingAs($this->user)->get('/user/schedules?month=2026-12')->assertOk()->assertSee('登録者なし')->getContent();
        $calendar = strstr(strstr($html, '<table class="schedule-calendar">'), '</table>', true);

        $this->assertSame(1, substr_count($calendar, 'storage/residents/icon.jpg'));
        $this->assertSame(1, substr_count($calendar, '<span class="schedule-reactor-name">登録した人</span>'));
    }

    public function test_creator_name_in_the_list_follows_resident_name_change(): void
    {
        $resident = Resident::create(['name' => '変更前の名前', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '', 'user_id' => $this->user->id, 'house_id' => $this->house->id]);
        $this->schedule();

        $this->actingAs($this->user)->get('/user/schedules?month=2026-12')->assertOk()->assertSee('登録者：変更前の名前');

        //住人情報の名前を変更すると、登録済みの予定の表示も変わる
        $resident->update(['name' => '変更後の名前']);
        $this->actingAs($this->user->fresh())->get('/user/schedules?month=2026-12')->assertOk()
            ->assertSee('登録者：変更後の名前')
            ->assertDontSee('変更前の名前');
    }

    public function test_reactor_name_and_icon_are_shown(): void
    {
        $url = route('user.schedules.react', $this->schedule());
        Resident::create(['name' => 'アイコンの人', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => 'residents/icon.jpg', 'user_id' => $this->user->id, 'house_id' => $this->house->id]);
        $noIcon = User::factory()->create(['house_id' => $this->house->id, 'name' => '山田']);

        $this->actingAs($noIcon)->postJson($url, ['reaction' => 'like'])->assertOk();
        $html = $this->actingAs($this->user)->postJson($url, ['reaction' => 'fire'])->assertOk()->json('html');

        foreach ([$html, $this->get('/user/schedules?month=2026-12')->getContent()] as $content) {
            $this->assertStringContainsString('<span class="schedule-reactor-name">アイコンの人</span>', $content);
            $this->assertStringContainsString('storage/residents/icon.jpg" alt="" class="schedule-reactor-icon"', $content);
            //アイコンが未登録の人は、名前の1文字目を表示する
            $this->assertStringContainsString('<span class="schedule-reactor-icon">山</span>', $content);
        }
    }

    public function test_invalid_reaction_and_other_house_are_rejected(): void
    {
        $url = route('user.schedules.react', $this->schedule());
        $this->actingAs($this->user)->postJson($url, ['reaction' => 'unknown'])->assertUnprocessable();

        $outsider = User::factory()->create(['house_id' => House::create(['name' => '別'])->id]);
        $this->actingAs($outsider)->postJson($url, ['reaction' => 'like'])->assertForbidden();
        $this->assertDatabaseCount('schedule_reactions', 0);
    }
}
