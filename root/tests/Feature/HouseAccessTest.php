<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Remind;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

//ユーザー側で、他のハウスや他人のデータを操作できないことを確認する
class HouseAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $housemate;
    private User $outsider;
    private Resident $resident;
    private Remind $remind;

    protected function setUp(): void
    {
        parent::setUp();

        $house = House::create(['name' => 'テストハウス']);
        $other = House::create(['name' => '別ハウス']);
        $this->owner = User::factory()->create(['house_id' => $house->id]);
        $this->housemate = User::factory()->create(['house_id' => $house->id]);
        $this->outsider = User::factory()->create(['house_id' => $other->id]);
        $this->resident = Resident::create([
            'name' => 'A', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '',
            'house_id' => $house->id, 'user_id' => $this->owner->id,
        ]);
        $this->remind = Remind::create([
            'title' => 'A', 'comment' => '-', 'category' => 'Trash', 'remind_date' => '2026-12-31', 'house_id' => $house->id,
        ]);
    }

    public function test_resident_detail_is_visible_only_within_the_house(): void
    {
        $url = "/user/residents/{$this->resident->id}";

        $this->actingAs($this->owner)->get($url)->assertOk();
        $this->actingAs($this->housemate)->get($url)->assertOk();
        $this->actingAs($this->outsider)->get($url)->assertForbidden();
    }

    public function test_only_the_owner_can_delete_a_resident(): void
    {
        $url = "/user/residents/{$this->resident->id}";

        $this->actingAs($this->outsider)->delete($url)->assertForbidden();
        $this->actingAs($this->housemate)->delete($url)->assertForbidden();
        $this->assertModelExists($this->resident);

        $this->actingAs($this->owner)->delete($url)->assertRedirect();
        $this->assertModelMissing($this->resident);
    }

    public function test_reminds_can_be_checked_and_deleted_only_within_the_house(): void
    {
        $url = "/user/reminds/{$this->remind->id}";

        $this->actingAs($this->outsider)->patch("{$url}/check")->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->assertDatabaseHas('reminds', ['id' => $this->remind->id, 'is_checked' => false]);

        $this->actingAs($this->housemate)->patch("{$url}/check")->assertRedirect();
        $this->assertDatabaseHas('reminds', ['id' => $this->remind->id, 'is_checked' => true]);
        $this->delete($url)->assertRedirect();
        $this->assertModelMissing($this->remind);
    }

    public function test_profile_edit_has_icon_card_inside_the_form_and_saves_the_image(): void
    {
        Storage::fake('public');
        $url = "/user/residents/{$this->resident->id}";

        $this->actingAs($this->owner)->get("{$url}/edit")->assertOk()
            ->assertDontSee('<h1', false)
            ->assertSeeInOrder(['class="profile-edit"', 'name="name"', 'profile-edit-icon', 'id="icon-preview"', 'name="image"', '</form>'], false);

        $this->patch($url, [
            'name' => 'A', 'likes' => '', 'cant_eat' => '-',
            'image' => UploadedFile::fake()->create('icon.png', 10, 'image/png'),
        ])->assertSessionHasNoErrors();

        $path = $this->resident->fresh()->image_path;
        Storage::disk('public')->assertExists($path);
        $this->get("{$url}/edit")->assertSee('src="'.asset('storage/'.$path).'"', false);
    }
}
