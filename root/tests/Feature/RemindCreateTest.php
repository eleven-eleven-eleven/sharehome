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
}
