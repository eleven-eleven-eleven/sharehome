<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private array $input = [
        'workspace_name' => '新しいハウス', 'name' => '管理者', 'email' => 'owner@example.com',
        'password' => 'password-123',
    ];

    public function test_login_screen_links_to_the_create_screen(): void
    {
        $this->get('/login')->assertOk()->assertSeeInOrder([route('workspace.create'), '新規ワークスペース', '<form'], false);
        $this->get('/workspaces/create')->assertOk()->assertSee('name="workspace_name"', false)
            ->assertDontSee('name="address"', false)
            ->assertDontSee('name="password_confirmation"', false);
    }

    public function test_workspace_and_its_admin_are_created(): void
    {
        $this->post('/workspaces', $this->input)->assertRedirect(route('admin.residents.index'));

        $house = House::where('name', '新しいハウス')->firstOrFail();
        $user = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isAdmin());
        $this->assertSame($house->id, $user->house_id);
        //作成直後の画面に招待コードが表示される
        $this->assertMatchesRegularExpression('/\A[A-Z2-9]{8}\z/', $house->invite_code);
        $this->get('/admin/residents')->assertOk()->assertSee('新しいハウス')
            ->assertSee(route('register', ['code' => $house->invite_code]));
    }

    public function test_invalid_input_creates_nothing(): void
    {
        $count = House::count();

        $this->post('/workspaces', ['password' => 'short'] + $this->input)->assertSessionHasErrors('password');
        $this->post('/workspaces', [])->assertSessionHasErrors(['workspace_name', 'name', 'email', 'password']);

        $this->assertGuest();
        $this->assertSame($count, House::count());
    }

    public function test_workspace_admin_can_not_manage_other_houses(): void
    {
        $other = House::create(['name' => '他人のハウス']);
        $resident = Resident::create(['name' => 'A', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '', 'house_id' => $other->id]);
        $this->post('/workspaces', $this->input);

        $this->get('/admin/houses')->assertOk()->assertSee('新しいハウス')->assertDontSee('他人のハウス');
        $this->post("/admin/houses/{$other->id}/select")->assertForbidden();
        $this->delete("/admin/residents/{$resident->id}")->assertForbidden();
        $this->withSession(['selected_house_id' => $other->id])->get('/admin/residents')->assertRedirect(route('admin.houses.select'));
        $this->assertModelExists($resident);
    }

    public function test_existing_admin_without_house_can_manage_all_houses(): void
    {
        $house = House::create(['name' => 'どのハウスも']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post("/admin/houses/{$house->id}/select")->assertRedirect(route('admin.residents.index'));
        $this->get('/admin/residents')->assertOk();
    }

    public function test_space_name_is_shown_at_the_top_left(): void
    {
        $brand = fn ($name) => 'title="'.$name.'">'.$name.'</a>';
        $house = House::create(['name' => 'Epkot']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs(User::factory()->create(['house_id' => $house->id]))
            ->get('/user/schedules')->assertOk()->assertSee($brand('Epkot'), false);

        $this->actingAs($admin)->withSession(['selected_house_id' => $house->id])
            ->get('/admin/residents')->assertOk()->assertSee($brand('Epkot'), false);

        //ハウスに所属していない場合はアプリ名
        $this->get('/user/schedules')->assertOk()->assertSee($brand(config('app.name')), false);
    }
}
