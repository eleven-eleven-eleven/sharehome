<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemindCreateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['house_id' => House::create(['name' => 'テストハウス'])->id]);
    }

    public function test_form_has_one_heading_and_image_field_at_the_bottom(): void
    {
        $response = $this->actingAs($this->user)->get('/user/reminds/create')->assertOk()
            ->assertSeeInOrder(['name="title"', 'name="category"', 'name="comment"', 'name="notify_line"', 'name="image"', 'type="submit" class="btn btn-brand remind-submit"'], false);

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_remind_can_be_registered_with_an_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)->post('/user/reminds', [
            'title' => 'ゴミ当番', 'category' => 'Trash', 'comment' => '火曜日',
            'image' => UploadedFile::fake()->create('a.png', 10, 'image/png'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('user.reminds.index'));

        $this->assertDatabaseHas('reminds', ['title' => 'ゴミ当番', 'category' => 'Trash', 'house_id' => $this->user->house_id]);
    }

    public function test_input_is_kept_after_validation_error(): void
    {
        $this->actingAs($this->user)->from('/user/reminds/create')
            ->post('/user/reminds', ['title' => 'A', 'category' => 'Work Space'])
            ->assertSessionHasErrors('comment');

        $this->assertMatchesRegularExpression(
            '/value="Work Space" required checked/',
            $this->get('/user/reminds/create')->getContent()
        );
    }

    public function test_category_can_be_added_and_used(): void
    {
        $html = $this->actingAs($this->user)->postJson('/user/remind_categories', ['name' => '騒音'])->assertCreated()->json('html');
        $this->assertStringContainsString('value="騒音"', $html);

        //同じ名前・空・長すぎる名前は追加できない
        foreach (['騒音', '', str_repeat('あ', 51)] as $name) {
            $this->postJson('/user/remind_categories', ['name' => $name])->assertJsonValidationErrors('name');
        }

        $this->get('/user/reminds/create')->assertSeeInOrder(['value="Kitchen"', 'value="The other"', 'value="騒音"'], false);
        $this->post('/user/reminds', ['title' => 'A', 'category' => '騒音', 'comment' => '-'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reminds', ['category' => '騒音']);
    }

    public function test_deleted_category_can_not_be_used_but_reminds_are_kept(): void
    {
        $this->actingAs($this->user)->post('/user/reminds', ['title' => 'A', 'category' => 'Trash', 'comment' => '-'])->assertSessionHasNoErrors();

        $category = $this->user->house->remindCategories()->where('name', 'Trash')->first();
        $this->deleteJson("/user/remind_categories/{$category->id}")->assertNoContent();

        $this->get('/user/reminds/create')->assertDontSee('value="Trash"', false);
        $this->post('/user/reminds', ['title' => 'B', 'category' => 'Trash', 'comment' => '-'])->assertSessionHasErrors('category');
        $this->assertDatabaseHas('reminds', ['title' => 'A', 'category' => 'Trash']);
    }

    public function test_categories_are_separated_by_house(): void
    {
        $other = House::create(['name' => '別ハウス']);
        $category = $other->remindCategories()->create(['name' => '別ハウス用']);

        $this->actingAs($this->user)->get('/user/reminds/create')->assertDontSee('別ハウス用');
        $this->deleteJson("/user/remind_categories/{$category->id}")->assertForbidden();
        $this->postJson('/user/remind_categories', ['name' => '別ハウス用'])->assertCreated();

        //ハウスに所属していないユーザーは、用意済みのカテゴリを選べるだけで変更はできない
        $this->actingAs(User::factory()->create(['house_id' => null]))->get('/user/reminds/create')
            ->assertOk()->assertSee('value="Trash"', false)->assertDontSee('id="category-add"', false);
        $this->postJson('/user/remind_categories', ['name' => 'X'])->assertForbidden();
    }
}
