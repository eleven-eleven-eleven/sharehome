<?php

namespace Tests\Feature\Admin;

use App\Models\House;
use App\Models\HouseDocument;
use App\Models\HouseRule;
use App\Models\Remind;
use App\Models\Resident;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HouseDestroyTest extends TestCase
{
    use RefreshDatabase;

    //アカウント・住民・リマインド・予定・ルールを1件ずつ持つハウスを作る
    private function houseWithData(string $name): House
    {
        $house = House::create(['name' => $name]);
        $user = User::factory()->create(['house_id' => $house->id]);
        $resident = Resident::create([
            'name' => $name, 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => "residents/$name.jpg",
            'house_id' => $house->id, 'user_id' => $user->id,
        ]);
        $resident->images()->create(['image_path' => "resident_photos/$name.jpg"]);
        Remind::create(['title' => $name, 'comment' => '-', 'category' => 'Trash', 'remind_date' => '2026-12-31', 'image_path' => "reminds/$name.jpg", 'house_id' => $house->id]);
        Schedule::create(['title' => $name, 'date' => '2026-12-31', 'house_id' => $house->id, 'user_id' => $user->id]);
        HouseRule::create(['category' => '-', 'content' => $name, 'house_id' => $house->id])->checkedUsers()->attach($user);

        foreach (['residents', 'resident_photos', 'reminds'] as $directory) {
            Storage::disk('public')->put("$directory/$name.jpg", 'x');
        }

        Storage::disk('local')->put("house_documents/$name.txt", 'x');
        HouseDocument::create(['house_id' => $house->id, 'original_name' => 'a.txt', 'file_path' => "house_documents/$name.txt", 'content' => 'x']);

        return $house;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_house_is_deleted_with_all_of_its_data_only(): void
    {
        $house = $this->houseWithData('a');
        $keep = $this->houseWithData('b');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/houses')->assertOk()
            ->assertSee('action="'.route('admin.houses.destroy', $house).'"', false);
        $this->withSession(['selected_house_id' => $house->id])
            ->delete(route('admin.houses.destroy', $house), ['house_name' => 'a'])
            ->assertRedirect(route('admin.houses.select'))
            ->assertSessionHas('messages.success')
            ->assertSessionMissing('selected_house_id');

        $this->assertModelMissing($house);
        foreach ([Resident::class, Remind::class, Schedule::class, HouseRule::class, HouseDocument::class] as $model) {
            $this->assertSame(0, $model::where('house_id', $house->id)->count());
            $this->assertSame(1, $model::where('house_id', $keep->id)->count());
        }
        $this->assertSame(0, User::where('house_id', $house->id)->count());
        $this->assertSame(1, User::where('house_id', $keep->id)->count());
        $this->assertModelExists($admin);
        foreach (['residents', 'resident_photos', 'reminds'] as $directory) {
            Storage::disk('public')->assertMissing("$directory/a.jpg");
            Storage::disk('public')->assertExists("$directory/b.jpg");
        }

        Storage::disk('local')->assertMissing('house_documents/a.txt');
        Storage::disk('local')->assertExists('house_documents/b.txt');

        //別のブラウザで削除済みのハウスを選んだままでも、エラーにならず選択画面へ戻る
        $this->withSession(['selected_house_id' => $house->id])->get('/admin/residents')
            ->assertRedirect(route('admin.houses.select'));
    }

    public function test_wrong_name_deletes_nothing(): void
    {
        $house = $this->houseWithData('a');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['', 'x'] as $name) {
            $this->delete(route('admin.houses.destroy', $house), ['house_name' => $name])->assertSessionHasErrors('house_name');
        }
        $this->assertModelExists($house);
        $this->assertSame(1, Resident::count());
    }

    public function test_workspace_admin_deletes_own_house_and_is_logged_out(): void
    {
        $house = $this->houseWithData('a');
        $other = $this->houseWithData('b');
        $admin = User::factory()->create(['role' => 'admin', 'house_id' => $house->id]);
        $this->actingAs($admin);

        $this->delete(route('admin.houses.destroy', $other), ['house_name' => 'b'])->assertForbidden();
        $this->assertModelExists($other);

        $this->delete(route('admin.houses.destroy', $house), ['house_name' => 'a'])
            ->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();
        $this->assertModelMissing($house);
        $this->assertModelMissing($admin);
    }

    public function test_general_users_can_not_delete_a_house(): void
    {
        $house = $this->houseWithData('a');

        $this->actingAs(User::where('house_id', $house->id)->first())
            ->delete(route('admin.houses.destroy', $house), ['house_name' => 'a'])->assertForbidden();
        $this->assertModelExists($house);
    }
}
