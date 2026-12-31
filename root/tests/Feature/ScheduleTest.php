<?php

namespace Tests\Feature;

use App\Models\House;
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
}
