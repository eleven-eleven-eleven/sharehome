<?php

namespace Tests\Feature\Admin;

use App\Models\House;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsolePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_page_has_the_menu_and_only_its_own_content(): void
    {
        $house = House::create(['name' => 'テストハウス']);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'house_id' => $house->id]))
            ->withSession(['selected_house_id' => $house->id]);

        //各ページだけにある部品
        $pages = [
            'admin.residents.index' => 'id="resident-password"',
            'admin.rules.index' => 'id="document-file"',
            'admin.invite_code.index' => 'id="invite-link"',
            'admin.line_settings.index' => 'id="line_group_id"',
        ];

        foreach ($pages as $route => $own) {
            $response = $this->get(route($route))->assertOk()
                ->assertSeeInOrder(['Residents', 'Rules', 'Code', 'LINE'])
                ->assertSee($own, false);
            //開いているページのメニューだけが選択状態になる
            $this->assertMatchesRegularExpression('/class="nav-link active"\s+href="'.preg_quote(route($route), '/').'"/', $response->getContent());
            $this->assertSame(1, substr_count($response->getContent(), 'nav-link active'));

            foreach (array_diff($pages, [$own]) as $other) {
                $response->assertDontSee($other, false);
            }
        }
    }

    public function test_pages_are_only_for_admins_with_a_selected_house(): void
    {
        $house = House::create(['name' => 'テストハウス']);

        foreach (['/admin/invite-code', '/admin/line-settings'] as $url) {
            $this->actingAs(User::factory()->create(['house_id' => $house->id]))
                ->withSession(['selected_house_id' => $house->id])->get($url)->assertForbidden();
            $this->actingAs(User::factory()->create(['role' => 'admin', 'house_id' => $house->id]))
                ->withSession(['selected_house_id' => null])->get($url)->assertRedirect(route('admin.houses.select'));
        }
    }
}
