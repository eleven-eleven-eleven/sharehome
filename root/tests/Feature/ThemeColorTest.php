<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeColorTest extends TestCase
{
    use RefreshDatabase;

    private function login(User $user): void
    {
        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'login_type' => 'user'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_theme_color_is_kept_after_logging_out_and_in_again(): void
    {
        $house = House::create(['name' => 'テストハウス']);
        $user = User::factory()->create(['house_id' => $house->id]);
        $other = User::factory()->create(['house_id' => $house->id]);
        $purple = '--brand: '.config('theme.colors.purple.main');
        $default = '--brand: '.config('theme.colors.'.config('theme.default').'.main');

        $this->login($user);
        $this->get('/user/schedules')->assertOk()->assertSee($default, false);
        $this->get('/theme/purple')->assertRedirect();
        $this->get('/user/schedules')->assertOk()->assertSee($purple, false);
        $this->post('/logout')->assertRedirect('/');

        //同じブラウザで別の人がログインしても、その人の画面には影響しない
        $this->login($other);
        $this->get('/user/schedules')->assertOk()->assertSee($default, false);
        $this->post('/logout')->assertRedirect('/');

        $this->login($user);
        $this->get('/user/schedules')->assertOk()->assertSee($purple, false);
    }

    public function test_admin_house_select_page_uses_the_saved_color(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'theme_color' => 'purple']);

        $this->actingAs($admin)->get(route('admin.houses.select'))
            ->assertOk()->assertSee('--brand: '.config('theme.colors.purple.main'), false);
    }

    public function test_unknown_color_is_not_saved(): void
    {
        $user = User::factory()->create(['theme_color' => 'blue']);

        $this->actingAs($user)->get('/theme/unknown')->assertRedirect();
        $this->assertSame('blue', $user->fresh()->theme_color);
    }

    public function test_guest_can_switch_without_error(): void
    {
        $this->get('/theme/purple')->assertRedirect()->assertSessionHas('theme_color', 'purple');
    }
}
