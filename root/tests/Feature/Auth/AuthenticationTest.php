<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertSee(__('auth.intro_title'))
            ->assertSee('aria-controls="app_intro"', false)
            ->assertSee('aria-label="ShareHome"', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'login_type' => 'user',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('user.index'));
    }

    public function test_admins_can_authenticate_using_the_admin_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'login_type' => 'admin',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.houses.select'));
    }

    public function test_users_can_not_authenticate_using_the_admin_form(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'login_type' => 'admin',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email' => trans('auth.wrong_form_admin')]);

        //エラーで戻ったときは、管理ユーザーのフォームが開いたままになる
        $this->get('/login')->assertSee("{ type: 'admin' }", false)->assertSee(trans('auth.wrong_form_admin'));
    }

    public function test_admins_can_not_authenticate_using_the_user_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'login_type' => 'user',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email' => trans('auth.wrong_form_user')]);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'login_type' => 'admin',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email' => trans('auth.failed')]);
    }
}
