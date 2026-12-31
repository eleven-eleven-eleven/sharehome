<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_residents_submenu_links_to_list_and_own_profile(): void
    {
        $house = House::create(['name' => 'テストハウス']);
        $user = User::factory()->create(['house_id' => $house->id]);
        $resident = Resident::create([
            'name' => 'A', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '',
            'house_id' => $house->id, 'user_id' => $user->id,
        ]);
        $editUrl = route('user.residents.edit', $resident);

        //住民以外のページでは閉じた状態
        $this->actingAs($user)->get('/user/schedules')
            ->assertOk()
            ->assertSee('id="sidebar-toggle"', false)
            ->assertSee('住人を見る')
            ->assertSee('自分のプロフィールを編集する')
            ->assertSee('href="'.$editUrl.'"', false)
            ->assertDontSee('<details class="sidebar-group"  open', false);

        //住民関連のページでは開いた状態
        foreach ([route('user.residents.index'), route('user.residents.show', $resident), $editUrl] as $url) {
            $this->get($url)->assertOk()->assertSee('<details class="sidebar-group"  open', false);
        }
    }

    public function test_remind_submenu_links_to_create_and_list(): void
    {
        $this->actingAs(User::factory()->create());

        //リマインド以外のページでは閉じた状態
        $this->get('/user/schedules')
            ->assertOk()
            ->assertSee('新規リマインド登録')
            ->assertSee('リマインドを見る')
            ->assertSee('href="'.route('user.reminds.create').'"', false)
            ->assertSee('href="'.route('user.reminds.index').'"', false)
            ->assertDontSee('<details class="sidebar-group"  open', false);

        //リマインド関連のページでは開いた状態
        foreach (['user.reminds.create', 'user.reminds.index'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('<details class="sidebar-group"  open', false);
        }
    }

    public function test_edit_link_is_disabled_without_resident_profile(): void
    {
        $this->actingAs(User::factory()->create())->get('/user/schedules')
            ->assertOk()
            ->assertSee('プロフィールが未登録です');
    }

    public function test_own_detail_page_selects_the_edit_profile_item(): void
    {
        $house = House::create(['name' => 'テストハウス']);
        $user = User::factory()->create(['house_id' => $house->id]);
        [$mine, $other] = array_map(fn ($userId) => Resident::create([
            'name' => 'A', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '',
            'house_id' => $house->id, 'user_id' => $userId,
        ]), [$user->id, null]);

        //選択状態になっているメニューの文言を取り出す
        $active = function (string $url) use ($user) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();
            preg_match_all('/<a class="nav-link active"[^>]*>([^<]*)</', $html, $matches);

            return array_map('trim', $matches[1]);
        };

        $this->assertSame(['自分のプロフィールを編集する'], $active(route('user.residents.show', $mine)));
        $this->assertSame(['自分のプロフィールを編集する'], $active(route('user.residents.edit', $mine)));
        $this->assertSame(['住人を見る'], $active(route('user.residents.show', $other)));
        $this->assertSame(['住人を見る'], $active(route('user.residents.index')));
    }

    public function test_own_icon_is_shown_at_the_bottom_of_the_sidebar(): void
    {
        $house = House::create(['name' => 'テストハウス']);
        $user = User::factory()->create(['name' => '山田', 'house_id' => $house->id]);

        //住民データがない場合は、アカウント名の頭文字だけを表示する（リンクなし）
        $this->actingAs($user)->get('/user/schedules')->assertOk()
            ->assertSee('aria-hidden="true">山</span>', false);

        $resident = Resident::create([
            'name' => '太郎', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => 'residents/me.png',
            'house_id' => $house->id, 'user_id' => $user->id,
        ]);
        $this->actingAs($user->fresh())->get('/user/schedules')->assertOk()
            ->assertSeeInOrder([
                'class="sidebar-me"', 'href="'.route('user.residents.show', $resident).'"',
                'src="'.asset('storage/residents/me.png').'"', '太郎',
            ], false);
    }
}
