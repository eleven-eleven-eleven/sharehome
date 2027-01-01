<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_image_files_are_deleted_with_the_account(): void
    {
        Storage::fake('public');
        $house = House::create(['name' => 'Epkot']);
        $users = User::factory()->count(2)->create(['house_id' => $house->id]);
        foreach ($users as $i => $user) {
            $resident = Resident::create([
                'name' => 'A', 'likes' => '', 'cant_eat' => '', 'bio' => '', 'image_path' => "residents/$i.jpg",
                'house_id' => $house->id, 'user_id' => $user->id,
            ]);
            $resident->images()->create(['image_path' => "resident_photos/$i.jpg"]);
            Storage::disk('public')->put("residents/$i.jpg", 'x');
            Storage::disk('public')->put("resident_photos/$i.jpg", 'x');
        }

        //パスワードが違うときは何も消えない
        $this->actingAs($users[0])->delete('/profile', ['password' => 'wrong-password']);
        Storage::disk('public')->assertExists(['residents/0.jpg', 'resident_photos/0.jpg']);

        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        Storage::disk('public')->assertMissing(['residents/0.jpg', 'resident_photos/0.jpg']);
        $this->assertDatabaseCount('residents', 1);
        $this->assertDatabaseCount('resident_images', 1);
        //ほかの住民の画像は残る
        Storage::disk('public')->assertExists(['residents/1.jpg', 'resident_photos/1.jpg']);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_account_settings_are_linked_from_the_sidebar(): void
    {
        $this->actingAs(User::factory()->create())->get('/user/schedules')
            ->assertOk()->assertSee('href="'.route('profile.edit').'"', false)->assertSee('アカウント設定');

        $this->get('/profile')->assertSee('sidebar-account active', false);
    }

    public function test_deletion_form_is_closed_until_the_password_is_wrong(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')
            ->assertSee('アカウントを削除する')->assertDontSee('class="account-delete"  open', false);

        $this->from('/profile')->followingRedirects()->delete('/profile', ['password' => 'wrong-password'])
            ->assertSee('class="account-delete"  open', false)->assertSee('account-error', false);
    }

    public function test_account_form_results_are_shown(): void
    {
        $this->actingAs(User::factory()->create())->from('/profile');

        $this->followingRedirects()->put('/password', ['current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSee('account-error', false)->assertDontSee('パスワードを変更しました。');
        $this->from('/profile')->followingRedirects()->put('/password', ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSee('新しいパスワードは、8文字以上');
        $this->from('/profile')->followingRedirects()->put('/password', ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSee('パスワードを変更しました。');
        $this->followingRedirects()->patch('/profile', ['name' => 'A', 'email' => 'a@example.com'])
            ->assertSee('ログイン情報を変更しました。')->assertSee('value="a@example.com"', false);
    }
}
