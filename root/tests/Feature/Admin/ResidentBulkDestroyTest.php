<?php

namespace Tests\Feature\Admin;

use App\Models\House;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentBulkDestroyTest extends TestCase
{
    use RefreshDatabase;

    private House $house;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->house = House::create(['name' => 'テストハウス']);
    }

    private function resident(string $name, House $house, array $data = []): Resident
    {
        return Resident::create([
            'name' => $name, 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '', 'house_id' => $house->id, ...$data,
        ]);
    }

    private function bulkDelete(array $ids, string $role = 'admin')
    {
        return $this->actingAs(User::factory()->create(['role' => $role]))
            ->withSession(['selected_house_id' => $this->house->id])
            ->from('/admin/residents?floor=1')
            ->delete('/admin/residents', ['resident_ids' => $ids]);
    }

    public function test_index_shows_bulk_delete_form(): void
    {
        $resident = $this->resident('A', $this->house);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->withSession(['selected_house_id' => $this->house->id])
            ->get('/admin/residents')
            ->assertOk()
            ->assertSee('bulk-delete-form')
            ->assertDontSee('name="keyword"', false)
            ->assertDontSee('<h1 class="h2">', false)
            ->assertDontSee('href="'.route('admin.reminds.index').'"', false)
            ->assertSeeInOrder(['class="sidebar-bottom"', 'href="'.route('admin.houses.select').'"', 'ホーム選択に戻る'], false)
            ->assertSee('name="resident_ids[]" value="'.$resident->id.'"', false);
    }

    public function test_index_shows_anonymous_icon_only_for_residents_without_icon(): void
    {
        $this->resident('アイコンなし', $this->house);
        $this->resident('アイコンあり', $this->house, ['image_path' => 'residents/a.jpg']);

        $html = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->withSession(['selected_house_id' => $this->house->id])
            ->get('/admin/residents')
            ->assertOk()
            ->assertSeeInOrder(['aria-label="アイコン未登録"', 'アイコンなし', 'storage/residents/a.jpg', 'アイコンあり'], false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'aria-label="アイコン未登録"'));
    }

    public function test_index_has_no_status_filter(): void
    {
        $this->resident('住民さん', $this->house);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->withSession(['selected_house_id' => $this->house->id])
            ->get('/admin/residents?filter=former')
            ->assertOk()
            ->assertSee('住民さん')
            ->assertDontSee('filter=', false)
            ->assertDontSee('name="filter"', false);
    }

    public function test_admin_can_delete_selected_residents(): void
    {
        Storage::disk('public')->put('residents/a.jpg', 'x');
        $user = User::factory()->create();
        $a = $this->resident('A', $this->house, ['image_path' => 'residents/a.jpg', 'user_id' => $user->id]);
        $b = $this->resident('B', $this->house);
        $keep = $this->resident('C', $this->house);

        $this->bulkDelete([$a->id, $b->id])
            ->assertRedirect('/admin/residents?floor=1')
            ->assertSessionHas('messages.success', __('app.admin.residents.bulk_deleted', ['count' => 2]));

        $this->assertSame([$keep->id], Resident::pluck('id')->all());
        Storage::disk('public')->assertMissing('residents/a.jpg');
        //ログインアカウントも一緒に削除する
        $this->assertModelMissing($user);
    }

    public function test_single_delete_also_removes_the_login_account(): void
    {
        [$user, $keep] = User::factory()->count(2)->create(['house_id' => $this->house->id]);
        $resident = $this->resident('A', $this->house, ['user_id' => $user->id]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->withSession(['selected_house_id' => $this->house->id])
            ->delete(route('admin.residents.destroy', $resident))
            ->assertRedirect(route('admin.residents.index'));

        $this->assertModelMissing($resident);
        $this->assertModelMissing($user);
        $this->assertModelExists($keep);
    }

    public function test_admin_accounts_are_kept_when_their_resident_is_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = $this->resident('A', $this->house, ['user_id' => $admin->id]);

        $this->bulkDelete([$resident->id]);

        $this->assertModelMissing($resident);
        $this->assertModelExists($admin);
    }

    public function test_residents_of_other_houses_are_not_deleted(): void
    {
        $user = User::factory()->create();
        $other = $this->resident('X', House::create(['name' => '別ハウス']), ['user_id' => $user->id]);

        $this->bulkDelete([$other->id]);

        $this->assertModelExists($other);
        $this->assertModelExists($user);
    }

    public function test_selection_is_required(): void
    {
        $this->bulkDelete([])->assertSessionHasErrors(['resident_ids' => __('app.admin.residents.bulk_none_selected')]);
    }

    public function test_general_users_can_not_bulk_delete(): void
    {
        $resident = $this->resident('A', $this->house);

        $this->bulkDelete([$resident->id], 'user');

        $this->assertModelExists($resident);
    }

    public function test_bulk_delete_removes_icon_and_photo_files(): void
    {
        $resident = $this->resident('A', $this->house, ['image_path' => 'residents/a.jpg']);
        $resident->images()->create(['image_path' => 'resident_photos/a.jpg']);
        Storage::disk('public')->put('residents/a.jpg', 'x');
        Storage::disk('public')->put('resident_photos/a.jpg', 'x');

        $this->bulkDelete([$resident->id]);

        $this->assertModelMissing($resident);
        Storage::disk('public')->assertMissing(['residents/a.jpg', 'resident_photos/a.jpg']);
    }
}
