<?php

namespace Tests\Feature\Admin;

use App\Models\House;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LineSettingsTest extends TestCase
{
    use RefreshDatabase;

    private House $house;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->house = House::create(['name' => 'Epkot']);
    }

    private function save(array $data)
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin', 'house_id' => $this->house->id]))
            ->withSession(['selected_house_id' => $this->house->id])
            ->patch(route('admin.line_settings.update'), $data);
    }

    private function postRemind(House $house, array $data = [])
    {
        return $this->actingAs(User::factory()->create(['house_id' => $house->id]))
            ->post('/user/reminds', ['title' => 'ゴミ当番', 'category' => 'Trash', 'comment' => '-', ...$data])
            ->assertRedirect(route('user.reminds.index'));
    }

    public function test_settings_are_saved_encrypted_and_never_displayed(): void
    {
        $this->save(['line_channel_access_token' => 'secret-token', 'line_group_id' => 'C123'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.line_settings.index'));

        $this->assertSame('secret-token', $this->house->fresh()->line_channel_access_token);
        $this->assertStringNotContainsString('secret-token', DB::table('houses')->where('id', $this->house->id)->value('line_channel_access_token'));
        $this->assertArrayNotHasKey('line_channel_access_token', $this->house->fresh()->toArray());
        $this->get('/admin/line-settings')->assertOk()->assertSee('value="C123"', false)->assertDontSee('secret-token');

        //トークンを空欄にすると今のトークンを使い続け、グループIDを空にすると解除する
        $this->save(['line_channel_access_token' => '', 'line_group_id' => 'C456']);
        $this->assertSame(['secret-token', 'C456'], [$this->house->fresh()->line_channel_access_token, $this->house->fresh()->line_group_id]);
        $this->save(['line_channel_access_token' => '', 'line_group_id' => '']);
        $this->assertNull($this->house->fresh()->line_channel_access_token);
    }

    public function test_both_values_are_required_at_first(): void
    {
        $this->save(['line_group_id' => 'C123'])->assertSessionHasErrors('line_channel_access_token');
        $this->save(['line_channel_access_token' => 'secret-token'])->assertSessionHasErrors('line_group_id');
        $this->assertNull(session()->getOldInput('line_channel_access_token'));
        $this->assertFalse($this->house->fresh()->hasLineSettings());
    }

    public function test_notification_uses_the_settings_of_the_own_house(): void
    {
        Http::fake(['api.line.me/*' => Http::response([])]);
        $this->house->update(['line_channel_access_token' => 'secret-token', 'line_group_id' => 'C123']);
        $other = House::create(['name' => '別ハウス']);

        //未設定のハウスからは送信しない（件数が6件以上になっても同じ）
        foreach (range(1, 6) as $i) {
            $this->postRemind($other, ['notify_line' => 1]);
        }
        $this->get('/user/reminds/create')->assertSee(__('app.reminds.create.line_not_configured'));
        Http::assertNothingSent();

        //他のハウスの件数は数えないため、選択した分の1通だけが自分のグループに届く
        $this->postRemind($this->house, ['notify_line' => 1]);
        $this->get('/user/reminds/create')->assertDontSee(__('app.reminds.create.line_not_configured'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer secret-token') && $request['to'] === 'C123');
    }

    public function test_general_users_can_not_change_settings(): void
    {
        $this->actingAs(User::factory()->create(['house_id' => $this->house->id]))
            ->withSession(['selected_house_id' => $this->house->id])
            ->patch(route('admin.line_settings.update'), ['line_channel_access_token' => 'x', 'line_group_id' => 'C1'])->assertForbidden();
    }
}
