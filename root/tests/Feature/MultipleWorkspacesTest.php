<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultipleWorkspacesTest extends TestCase
{
    use RefreshDatabase;

    private House $first;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->first = House::create(['name' => '1つ目のハウス']);
        $this->admin = User::factory()->create(['role' => 'admin', 'house_id' => $this->first->id, 'email' => 'owner@example.com']);
    }

    private function createAsExisting(array $data = [])
    {
        return $this->from('/workspaces/create')->post('/workspaces', [
            'account_type' => 'existing', 'workspace_name' => '2つ目のハウス', 'email' => 'owner@example.com', 'password' => 'password', ...$data,
        ]);
    }

    public function test_existing_admin_can_create_another_workspace_before_login(): void
    {
        $this->get('/workspaces/create')->assertOk()->assertSee('登録済みの管理者');
        $users = User::count();

        $this->createAsExisting()->assertSessionHasNoErrors()->assertRedirect(route('admin.invite_code.index'));

        $second = House::where('name', '2つ目のハウス')->firstOrFail();
        $this->assertAuthenticatedAs($this->admin);
        $this->assertSame($users, User::count());
        $this->assertSame($second->id, session('selected_house_id'));
        $this->get('/admin/invite-code')->assertOk()->assertSee($second->invite_code);

        //両方のハウスを切り替えて管理でき、他人のハウスは管理できない
        $other = House::create(['name' => '他人のハウス']);
        $this->get('/admin/houses')->assertOk()->assertSee('1つ目のハウス')->assertSee('2つ目のハウス')->assertDontSee('他人のハウス');
        foreach ([$this->first, $second] as $house) {
            $this->post("/admin/houses/{$house->id}/select")->assertRedirect(route('admin.residents.index'));
            $this->get('/admin/residents')->assertOk();
        }
        $this->post("/admin/houses/{$other->id}/select")->assertForbidden();
    }

    public function test_logged_in_admin_needs_only_the_workspace_name(): void
    {
        $this->actingAs($this->admin)->get('/admin/houses')->assertSee('href="'.route('workspace.create').'"', false);
        $this->get('/workspaces/create')->assertOk()->assertDontSee('name="password"', false);

        foreach (['2つ目', '3つ目'] as $name) {
            $this->post('/workspaces', ['workspace_name' => $name])->assertSessionHasNoErrors()->assertRedirect(route('admin.invite_code.index'));
        }
        $this->assertSame(2, House::where('owner_id', $this->admin->id)->count());
        $this->assertSame($this->first->id, $this->admin->fresh()->house_id);
        $this->post('/workspaces', ['workspace_name' => ''])->assertSessionHasErrors('workspace_name');
    }

    public function test_wrong_password_and_general_users_are_rejected(): void
    {
        User::factory()->create(['email' => 'resident@example.com', 'house_id' => $this->first->id]);
        $count = House::count();

        $this->createAsExisting(['password' => 'wrong'])->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->createAsExisting(['email' => 'unknown@example.com'])->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->createAsExisting(['email' => 'resident@example.com', 'password' => 'wrong'])->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->createAsExisting(['email' => 'resident@example.com'])->assertSessionHasErrors(['email' => __('app.workspace.not_admin')]);
        //「新しい管理者」で登録済みのメールアドレスを使った場合は、選び直すよう案内する
        $this->createAsExisting(['account_type' => 'new', 'name' => 'A', 'password' => 'password-123'])->assertSessionHasErrors(['email' => __('app.workspace.email_taken')]);

        $this->assertGuest();
        $this->assertSame($count, House::count());
    }

    public function test_logged_in_general_user_can_not_create_a_workspace(): void
    {
        $this->actingAs(User::factory()->create(['house_id' => $this->first->id]));

        $this->get('/workspaces/create')->assertRedirect('/user/');
        $this->post('/workspaces', ['workspace_name' => '不正'])->assertForbidden();
        $this->assertDatabaseMissing('houses', ['name' => '不正']);
    }

    public function test_admin_account_is_kept_until_the_last_workspace_is_deleted(): void
    {
        $this->createAsExisting();
        $second = House::where('name', '2つ目のハウス')->firstOrFail();

        $this->delete(route('admin.houses.destroy', $this->first), ['house_name' => '1つ目のハウス'])
            ->assertRedirect(route('admin.houses.select'));
        $this->assertModelMissing($this->first);

        //残ったハウスだけを管理できる（全ハウスを管理できる状態にはならない）
        $admin = $this->admin->fresh();
        $this->assertSame($second->id, $admin->house_id);
        House::create(['name' => '他人のハウス']);
        $this->actingAs($admin)->get('/admin/houses')->assertOk()->assertSee('2つ目のハウス')->assertDontSee('他人のハウス');

        $this->delete(route('admin.houses.destroy', $second), ['house_name' => '2つ目のハウス'])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertModelMissing($admin);
    }

    public function test_workspace_created_in_a_demo_expires_with_the_demo(): void
    {
        $this->post('/demo/admin');
        $demo = auth()->user();
        $this->post('/workspaces', ['workspace_name' => 'デモの2つ目'])->assertSessionHasNoErrors();
        $this->assertEquals($demo->house->demo_expires_at, House::where('name', 'デモの2つ目')->firstOrFail()->demo_expires_at);
        $this->post('/logout');

        $this->travel(25)->hours();
        $this->post('/demo/user');
        $this->assertDatabaseMissing('houses', ['name' => 'デモの2つ目']);
        $this->assertModelMissing($demo);
        $this->assertModelExists($this->first);
    }
}
