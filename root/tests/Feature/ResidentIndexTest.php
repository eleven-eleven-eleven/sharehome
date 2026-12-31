<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_has_no_search_but_keeps_floor_filter(): void
    {
        $house = House::create(['name' => 'テストハウス']);
        foreach (['一階の人' => 101, '二階の人' => 201] as $name => $room) {
            Resident::create([
                'name' => $name, 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '',
                'room_number' => $room, 'house_id' => $house->id,
            ]);
        }

        $this->actingAs(User::factory()->create(['house_id' => $house->id]))
            ->get('/user/residents')
            ->assertOk()
            ->assertDontSee('name="keyword"', false)
            ->assertSee('一階の人')
            ->assertSee('二階の人');

        $this->get('/user/residents?floor=2')->assertOk()->assertSee('二階の人')->assertDontSee('一階の人');
    }

    public function test_detail_page_shows_the_registered_email_first(): void
    {
        $house = \App\Models\House::create(['name' => 'メール確認ハウス']);
        $user = \App\Models\User::factory()->create(['house_id' => $house->id, 'email' => 'resident@example.com']);
        [$mine, $noAccount] = array_map(fn ($userId) => \App\Models\Resident::create([
            'name' => 'A', 'likes' => '-', 'cant_eat' => '-', 'bio' => '-', 'image_path' => '',
            'house_id' => $house->id, 'user_id' => $userId,
        ]), [$user->id, null]);

        $this->actingAs($user)->get(route('user.residents.show', $mine))->assertOk()
            ->assertSeeInOrder(['メールアドレス', 'resident@example.com', '仕事']);

        //アカウントに紐づかない住民でもエラーにならず、空欄で表示する
        $this->get(route('user.residents.show', $noAccount))->assertOk()
            ->assertSee('メールアドレス')
            ->assertDontSee('resident@example.com');
    }
}
