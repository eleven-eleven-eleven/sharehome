<?php

namespace Tests\Feature\Admin;

use App\Models\House;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HouseUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_rename_a_house(): void
    {
        $house = House::create(['name' => '旧ハウス']);
        $code = $house->invite_code;
        $this->actingAs(User::factory()->create(['role' => 'admin', 'house_id' => $house->id]));

        $this->get('/admin/houses')->assertOk()->assertSee('data-default="旧ハウス"', false);
        $this->followingRedirects()
            ->patch(route('admin.houses.update', $house), ['house_name' => '新ハウス'])
            ->assertOk()
            ->assertSee(__('app.admin.houses.renamed', ['name' => '新ハウス']));

        //名前だけが変わり、招待コードはそのまま使える
        $this->assertSame(['新ハウス', $code], [$house->fresh()->name, $house->fresh()->invite_code]);
    }

    public function test_invalid_names_are_rejected(): void
    {
        $house = House::create(['name' => '旧ハウス']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['', str_repeat('あ', 101)] as $name) {
            $this->patch(route('admin.houses.update', $house), ['house_name' => $name])->assertSessionHasErrors('house_name');
        }
        $this->assertSame('旧ハウス', $house->fresh()->name);
    }

    public function test_only_managers_of_the_house_can_rename_it(): void
    {
        $house = House::create(['name' => '旧ハウス']);
        $other = House::create(['name' => '別ハウス']);

        foreach ([['role' => 'user', 'house_id' => $house->id], ['role' => 'admin', 'house_id' => $other->id]] as $attributes) {
            $this->actingAs(User::factory()->create($attributes))
                ->patch(route('admin.houses.update', $house), ['house_name' => '新ハウス'])->assertForbidden();
        }
        $this->assertSame('旧ハウス', $house->fresh()->name);
    }

    public function test_house_name_opens_the_management_screen(): void
    {
        $house = House::create(['name' => 'Epkot']);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'house_id' => $house->id]));

        $this->get('/admin/houses')->assertOk()
            ->assertSeeInOrder(['action="'.route('admin.houses.choose', $house).'"', '<button type="submit" class="card-panel"', 'Epkot'], false)
            ->assertDontSee('このハウスを管理する');
        $this->post(route('admin.houses.choose', $house))
            ->assertRedirect(route('admin.residents.index'))
            ->assertSessionHas('selected_house_id', $house->id);
    }
}
