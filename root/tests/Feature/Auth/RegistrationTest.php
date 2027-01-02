<?php

namespace Tests\Feature\Auth;

use App\Models\House;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    private function register(string $code)
    {
        return $this->post('/register', [
            'invite_code' => $code,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
    }

    public function test_new_users_join_the_house_of_the_invite_code(): void
    {
        $house = House::create(['name' => 'テストハウス']);

        Http::fake(['api.openweathermap.org/*' => Http::response(['list' => []])]);

        $this->get('/register?code='.$house->invite_code)->assertSee('value="'.$house->invite_code.'"', false);
        $this->register(' '.strtolower($house->invite_code))->assertRedirect(RouteServiceProvider::HOME);

        $this->assertAuthenticated();
        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame($house->id, $user->house_id);
        $this->assertFalse($user->fresh()->isAdmin());

        //登録直後から、自分のプロフィールを編集でき、住民一覧にも載る
        $resident = $user->resident;
        $this->assertSame($house->id, $resident->house_id);
        $this->get('/user')->assertSee('href="'.route('user.residents.edit', $resident).'"', false);
        $this->get('/user/residents')->assertOk()->assertSee('Test User');
        $this->get(route('user.residents.edit', $resident))->assertOk();
        $this->patch(route('user.residents.update', $resident), ['name' => '新しい名前', 'likes' => '読書', 'cant_eat' => 'なし', 'bio' => ''])
            ->assertSessionHasNoErrors()->assertRedirect(route('user.residents.show', $resident));
        $this->get(route('user.residents.show', $resident))->assertOk()->assertSee('新しい名前')->assertSee('読書');
    }

    public function test_invalid_invite_code_is_rejected(): void
    {
        $this->register('WRONG')->assertSessionHasErrors('invite_code');
        $this->register('')->assertSessionHasErrors('invite_code');
        $this->assertGuest();
    }

    public function test_reissued_code_replaces_the_old_one(): void
    {
        $house = House::create(['name' => 'テストハウス']);
        $old = $house->invite_code;
        $admin = User::factory()->create(['role' => 'admin', 'house_id' => $house->id]);

        $this->actingAs($admin)->withSession(['selected_house_id' => $house->id])
            ->post('/admin/invite-code')->assertRedirect(route('admin.invite_code.index'));
        $this->assertNotSame($old, $house->fresh()->invite_code);

        $this->post('/logout');
        $this->register($old)->assertSessionHasErrors('invite_code');
    }

    public function test_invite_code_expires_after_seven_days_and_reissue_renews_it(): void
    {
        $this->freezeSecond();
        $house = House::create(['name' => 'テストハウス']);
        $admin = User::factory()->create(['role' => 'admin', 'house_id' => $house->id]);
        $session = ['selected_house_id' => $house->id];
        $expiresAt = now()->addDays(7);
        $this->assertTrue($house->fresh()->invite_code_expires_at->equalTo($expiresAt));

        $this->actingAs($admin)->withSession($session)->get('/admin/invite-code')->assertOk()
            ->assertSee(__('app.admin.invite.expires_at', ['date' => $expiresAt->format('Y/m/d H:i')]));

        //期限の直前までは有効、過ぎたら登録できない
        $this->travelTo($expiresAt->copy()->subSecond());
        $this->assertFalse($house->fresh()->inviteCodeExpired());
        $this->travelTo($expiresAt->copy()->addSecond());
        $this->withSession($session)->get('/admin/invite-code')->assertOk()->assertSee(__('app.admin.invite.expired'));
        $this->post('/logout');
        $this->register($house->invite_code)->assertSessionHasErrors(['invite_code' => __('app.invite.expired')]);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);

        //再発行すると、そこから7日間有効になる
        $this->actingAs($admin)->withSession($session)->post('/admin/invite-code');
        $house->refresh();
        $this->assertTrue($house->invite_code_expires_at->equalTo(now()->addDays(7)));
        $this->post('/logout');
        $this->register($house->invite_code)->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }
}
