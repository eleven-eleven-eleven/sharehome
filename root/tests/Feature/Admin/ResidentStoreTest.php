<?php

namespace Tests\Feature\Admin;

use App\Models\House;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResidentStoreTest extends TestCase
{
    use RefreshDatabase;

    private array $input = ['name' => '新しい住民', 'email' => 'new@example.com', 'password' => 'first-password'];

    private House $house;

    protected function setUp(): void
    {
        parent::setUp();

        $this->house = House::create(['name' => 'テストハウス']);
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin', 'house_id' => $this->house->id]))
            ->withSession(['selected_house_id' => $this->house->id]);
    }

    public function test_admin_can_create_a_resident_who_can_log_in(): void
    {
        Http::fake(['api.openweathermap.org/*' => Http::response(['list' => []])]);
        $other = House::create(['name' => '別ハウス']);

        $this->actingAsAdmin()->get('/admin/residents')->assertOk()->assertSee('新規住民の作成');
        //ハウスや権限を送りつけても無視し、選択中のハウスの一般ユーザーとして作成する
        $this->post('/admin/residents', [...$this->input, 'house_id' => $other->id, 'role' => 'admin'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.residents.index'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame([$this->house->id, $this->house->id], [$user->house_id, $user->resident->house_id]);
        $this->assertFalse($user->isAdmin());
        $this->get('/admin/residents')->assertSee('新しい住民');

        //管理者はログインしたままで、作成した住民は初期パスワードでログインできる
        $this->assertTrue(auth()->user()->isAdmin());
        $this->assertTrue(auth()->validate(['email' => 'new@example.com', 'password' => 'first-password']));
        $this->actingAs($user)->get('/user')->assertOk();
    }

    public function test_invalid_input_creates_nothing(): void
    {
        $this->actingAsAdmin()->from('/admin/residents')
            ->post('/admin/residents', ['name' => '', 'email' => auth()->user()->email, 'password' => 'short'])
            ->assertRedirect('/admin/residents')->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertNull(session()->getOldInput('password'));
        //入力フォームを開いた状態で戻り、エラーを表示する
        $this->get('/admin/residents')->assertSee('<details class="card-panel new-resident"  open', false)->assertSee('alert-danger', false);
        $this->assertSame(1, User::where('house_id', $this->house->id)->count());
    }

    public function test_general_users_can_not_create_residents(): void
    {
        $this->actingAs(User::factory()->create(['house_id' => $this->house->id]))
            ->withSession(['selected_house_id' => $this->house->id])
            ->post('/admin/residents', $this->input)->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }
}
