<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentIconTest extends TestCase
{
    use RefreshDatabase;

    public function test_icon_can_be_adjusted_and_replaced(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['house_id' => House::create(['name' => 'テストハウス'])->id]);
        $resident = Resident::create([
            'name' => 'A', 'likes' => '', 'cant_eat' => '', 'bio' => '', 'image_path' => '',
            'house_id' => $user->house_id, 'user_id' => $user->id,
        ]);
        $edit = route('user.residents.edit', $resident);

        //アイコンが未登録の間は、調整ボタンを表示しない
        $this->actingAs($user)->get($edit)->assertOk()->assertSee('id="crop-stage"', false);
        $this->assertMatchesRegularExpression('/id="icon-adjust"[^>]* hidden/', $this->get($edit)->getContent());

        //切り抜いた画像が保存され、差し替えると古い画像は消える
        $paths = [];
        foreach (range(1, 2) as $i) {
            $this->patch(route('user.residents.update', $resident), [
                'name' => 'A', 'cant_eat' => 'なし', 'image' => UploadedFile::fake()->create('icon.jpg', 50, 'image/jpeg'),
            ])->assertSessionHasNoErrors();
            $paths[] = $resident->fresh()->image_path;
        }
        Storage::disk('public')->assertMissing($paths[0]);
        Storage::disk('public')->assertExists($paths[1]);
        $this->assertDoesNotMatchRegularExpression('/id="icon-adjust"[^>]* hidden/', $this->get($edit)->getContent());
    }
}
