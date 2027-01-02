<?php

namespace Tests\Feature\Auth;

use App\Models\House;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        //Homeの天気予報などで、外部のAPIに接続しないようにする
        Http::fake();
    }

    private function demoHouses()
    {
        return House::whereNotNull('demo_expires_at');
    }

    public function test_login_screen_has_a_demo_button_for_each_role(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('action="'.route('demo.store', 'user').'"', false)
            ->assertSee('action="'.route('demo.store', 'admin').'"', false);
    }

    public function test_user_demo_starts_with_sample_data(): void
    {
        $this->post('/demo/user')->assertRedirect(route('user.index'));

        $user = auth()->user();
        $this->assertFalse($user->isAdmin());
        $this->assertNotNull($user->resident);

        $this->get('/user')->assertOk()->assertSee('24時間を過ぎた')->assertSee('使った食器は早めに洗いましょう');
        $this->get('/user/residents')->assertOk()->assertSee('Emma');
        $this->get('/user/schedules')->assertOk()->assertSee('鍋パーティー')->assertSee('英会話カフェ');
        $this->get('/user/house_rules')->assertOk()->assertSee('シャワーの利用は1人30分以内');
        $this->get('/admin/residents')->assertForbidden();
    }

    public function test_sample_schedules_are_in_this_month_even_at_the_end_of_month(): void
    {
        $this->travelTo('2027-01-31 12:00:00');
        $this->post('/demo/user');

        $this->get('/user/schedules?month=2027-01')->assertOk()->assertSee('鍋パーティー')->assertSee('英会話カフェ');
    }

    public function test_admin_demo_manages_only_its_own_house(): void
    {
        $other = House::create(['name' => '他人のハウス']);

        $this->post('/demo/admin')->assertRedirect(route('admin.residents.index'));

        $this->assertTrue(auth()->user()->isAdmin());
        $this->get('/admin/residents')->assertOk()->assertSee('24時間を過ぎた')->assertSee('Emma');
        $this->get('/admin/houses')->assertOk()->assertDontSee('他人のハウス');
        $this->post("/admin/houses/{$other->id}/select")->assertForbidden();
    }

    public function test_each_demo_has_its_own_house(): void
    {
        $this->post('/demo/user');
        $first = auth()->user();
        $this->post('/logout');
        $this->post('/demo/user');

        $this->assertNotSame($first->house_id, auth()->user()->house_id);
        $this->assertSame(2, $this->demoHouses()->count());
    }

    public function test_only_expired_demo_houses_are_deleted(): void
    {
        Storage::fake('public');
        $normal = House::create(['name' => '通常のハウス']);
        $resident = User::factory()->create(['house_id' => $normal->id]);

        $this->post('/demo/user');
        $expired = auth()->user();
        Storage::disk('public')->put('residents/demo.jpg', 'x');
        Resident::where('user_id', $expired->id)->update(['image_path' => 'residents/demo.jpg']);
        $this->post('/logout');

        $this->travel(23)->hours();
        $this->post('/demo/user');
        $active = auth()->user();
        $this->assertModelExists($expired);
        $this->post('/logout');

        $this->travel(2)->hours();
        $this->post('/demo/admin');

        $this->assertModelMissing($expired);
        $this->assertDatabaseMissing('houses', ['id' => $expired->house_id]);
        Storage::disk('public')->assertMissing('residents/demo.jpg');
        $this->assertModelExists($active);
        $this->assertModelExists($normal);
        $this->assertModelExists($resident);
    }

    public function test_unknown_role_and_too_many_requests_are_rejected(): void
    {
        $count = House::count();
        $this->post('/demo/owner')->assertNotFound();
        $this->assertSame($count, House::count());

        for ($i = 0; $i < 10; $i++) {
            $this->post('/demo/user')->assertRedirect();
            $this->post('/logout');
        }
        $this->post('/demo/user')->assertTooManyRequests();
        $this->assertSame(10, $this->demoHouses()->count());

        //デモの回数制限は、通常のアカウント登録には影響しない
        $this->post('/register', [])->assertSessionHasErrors();
    }
}
