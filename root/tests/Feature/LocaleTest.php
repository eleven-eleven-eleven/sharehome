<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    private function login(User $user): void
    {
        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'login_type' => 'user'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_language_is_kept_after_logging_out_and_in_again(): void
    {
        $house = House::create(['name' => 'テストハウス']);
        $user = User::factory()->create(['house_id' => $house->id]);
        $other = User::factory()->create(['house_id' => $house->id]);

        $this->login($user);
        $this->get('/user/schedules')->assertOk()->assertSee('<html lang="ja"', false);
        $this->get('/locale/en')->assertRedirect();
        $this->get('/user/schedules')->assertOk()->assertSee('<html lang="en"', false);
        $this->post('/logout')->assertRedirect('/');

        //setLocale()は設定の初期値も書き換える。実際はリクエストごとに元へ戻るが、テストでは残るため戻しておく
        app()->setLocale('ja');

        //同じブラウザで別の人がログインしても、その人の画面には影響しない
        $this->login($other);
        $this->get('/user/schedules')->assertOk()->assertSee('<html lang="ja"', false);
        $this->post('/logout')->assertRedirect('/');

        $this->login($user);
        $this->get('/user/schedules')->assertOk()->assertSee('<html lang="en"', false);

        //日本語に戻した場合も保存される
        $this->get('/locale/ja')->assertRedirect();
        $this->assertSame('ja', $user->fresh()->locale);
        $this->get('/user/schedules')->assertOk()->assertSee('<html lang="ja"', false);
    }

    public function test_unknown_language_is_not_saved(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)->get('/locale/fr')->assertRedirect();
        $this->assertSame('en', $user->fresh()->locale);
    }

    public function test_guest_can_switch_without_error(): void
    {
        $this->get('/locale/en')->assertRedirect()->assertSessionHas('locale', 'en');
        $this->get('/login')->assertOk()->assertSee('<html lang="en"', false);
    }
}
