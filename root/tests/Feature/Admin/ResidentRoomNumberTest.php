<?php

namespace Tests\Feature\Admin;

use App\Models\House;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentRoomNumberTest extends TestCase
{
    use RefreshDatabase;

    private House $house;

    protected function setUp(): void
    {
        parent::setUp();

        $this->house = House::create(['name' => 'テストハウス']);
    }

    private function resident(array $data = []): Resident
    {
        return Resident::create([
            'name' => '住民A', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '', 'house_id' => $this->house->id, ...$data,
        ]);
    }

    private function actingAsRole(string $role = 'admin'): static
    {
        return $this->actingAs(User::factory()->create(['role' => $role, 'house_id' => $this->house->id]))
            ->withSession(['selected_house_id' => $this->house->id]);
    }

    public function test_admin_can_set_change_and_clear_a_room_number(): void
    {
        $resident = $this->resident();
        $url = "/admin/residents/{$resident->id}/room";

        $this->actingAsRole()->get('/admin/residents')->assertOk()->assertSee('action="'.url($url).'"', false);

        //絞り込みの条件を保ったまま一覧へ戻る
        $this->from('/admin/residents?floor=2')->patch($url, ['room_number' => '205'])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/residents?floor=2');
        $this->assertSame(205, $resident->fresh()->room_number);
        $this->get('/admin/residents?floor=2')->assertSee('住民A')->assertSee('value="205"', false);

        $this->patch($url, ['room_number' => '301'])->assertSessionHasNoErrors();
        $this->assertSame(301, $resident->fresh()->room_number);

        $this->patch($url, ['room_number' => ''])->assertSessionHasNoErrors();
        $this->assertNull($resident->fresh()->room_number);
    }

    public function test_invalid_room_numbers_are_rejected(): void
    {
        $resident = $this->resident(['room_number' => 101]);

        foreach (['abc', '0', '-1', '10000', '10.5'] as $value) {
            $this->actingAsRole()->from('/admin/residents')
                ->patch("/admin/residents/{$resident->id}/room", ['room_number' => $value])
                ->assertRedirect('/admin/residents')->assertSessionHasErrorsIn('room', 'room_number');
        }
        $this->assertSame(101, $resident->fresh()->room_number);

        //エラーは表示するが、無関係な「新規住民の作成」は開かない
        $this->get('/admin/residents')->assertSee('alert-danger', false)->assertDontSee('new-resident"  open', false);
    }

    public function test_only_the_admin_of_the_house_can_change_it(): void
    {
        $other = $this->resident(['house_id' => House::create(['name' => '別'])->id, 'room_number' => 101]);
        $this->actingAsRole()->patch("/admin/residents/{$other->id}/room", ['room_number' => 202])->assertForbidden();

        $own = $this->resident(['room_number' => 101]);
        $this->actingAsRole('user')->patch("/admin/residents/{$own->id}/room", ['room_number' => 202])->assertForbidden();

        $this->assertSame([101, 101], [$other->fresh()->room_number, $own->fresh()->room_number]);
    }

    public function test_room_number_can_be_set_when_creating_a_resident(): void
    {
        $input = ['name' => '新しい住民', 'email' => 'new@example.com', 'password' => 'first-password'];

        $this->actingAsRole()->post('/admin/residents', [...$input, 'room_number' => 'abc'])->assertSessionHasErrors('room_number');
        $this->post('/admin/residents', [...$input, 'room_number' => '203'])->assertSessionHasNoErrors();

        $this->assertSame(203, User::where('email', 'new@example.com')->firstOrFail()->resident->room_number);
    }

    public function test_room_numbers_below_100_do_not_make_a_floor_filter(): void
    {
        $this->resident(['room_number' => 5]);
        $this->resident(['room_number' => 101]);

        $this->actingAsRole()->get('/admin/residents')->assertOk()
            ->assertSee('name="floor" value="1"', false)
            ->assertDontSee('name="floor" value="0"', false);
    }
}
