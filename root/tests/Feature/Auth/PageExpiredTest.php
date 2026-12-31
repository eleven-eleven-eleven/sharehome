<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageExpiredTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        //テスト中は省略されるCSRFトークンの確認を、本番と同じように行わせる
        $this->app->bind(VerifyCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends VerifyCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    public function test_guest_returns_to_the_login_form_with_input_kept(): void
    {
        $this->post('/login', ['_token' => 'old', 'login_type' => 'admin', 'email' => 'a@example.com', 'password' => 'secret'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('auth.page_expired'))
            ->assertSessionHasInput(['login_type' => 'admin', 'email' => 'a@example.com']);
        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();
    }

    public function test_logged_in_user_is_told_which_account_is_in_use(): void
    {
        foreach (['user' => 'user.index', 'admin' => 'admin.houses.select'] as $role => $route) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->post('/login', ['_token' => 'old'])
                ->assertRedirect(route($route))
                ->assertSessionHas('messages.warning', __('auth.page_expired_logged_in', ['name' => $user->name]));
            $this->assertAuthenticatedAs($user);
            //移動先の画面にメッセージが実際に表示される
            $this->get(route($route))->assertOk()->assertSee(__('auth.page_expired_logged_in', ['name' => $user->name]));
        }
    }

    public function test_json_requests_still_receive_419(): void
    {
        $this->postJson('/login', ['_token' => 'old'])->assertStatus(419);
    }
}
