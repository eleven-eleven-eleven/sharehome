<?php

namespace Tests\Feature\Admin;

use App\Models\House;
use App\Models\HouseDocument;
use App\Models\User;
use App\Services\AI\HouseRuleAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HouseDocumentTest extends TestCase
{
    use RefreshDatabase;

    private House $house;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->house = House::create(['name' => 'Epkot']);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'house_id' => $this->house->id]))
            ->withSession(['selected_house_id' => $this->house->id]);
    }

    private function upload(string $name, string $content)
    {
        return $this->post(route('admin.rules.store'), ['file' => UploadedFile::fake()->createWithContent($name, $content)]);
    }

    //指定した文字だけを1ページに書いた最小限のPDFを作る（文字が空ならスキャンPDFと同じく文字なしになる）
    private function pdf(string $text): string
    {
        $stream = $text === '' ? '' : "BT /F1 12 Tf 72 720 Td ($text) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n$stream\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $xref = "xref\n0 6\n0000000000 65535 f \n";
        foreach ($objects as $i => $object) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n$object\nendobj\n";
        }

        return $pdf.$xref."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF";
    }

    public function test_sidebar_links_to_the_rules_page(): void
    {
        $this->get('/admin/residents')->assertOk()->assertSee('href="'.route('admin.rules.index').'"', false);
        $this->get('/admin/rules')->assertOk()->assertSee('資料はまだ登録されていません')
            ->assertSee('class="nav-link active"', false)
            ->assertSeeInOrder(['name="answer_instructions"', 'name="file"'], false)
            ->assertDontSee('name="title"', false);
    }

    public function test_pdf_and_text_files_are_registered_with_their_text(): void
    {
        $this->upload('rule.pdf', $this->pdf('Burnable garbage: Monday'))->assertSessionHasNoErrors();
        $this->upload('sjis.txt', mb_convert_encoding("燃えるゴミは\r\n月曜日です", 'SJIS-win', 'UTF-8'))->assertSessionHasNoErrors();

        $this->assertSame(['Burnable garbage: Monday', "燃えるゴミは\n月曜日です"], HouseDocument::orderBy('id')->pluck('content')->all());
        $this->get('/admin/rules')->assertSee('燃えるゴミは')->assertSee('sjis.txt');
        Storage::disk('local')->assertExists(HouseDocument::first()->file_path);
    }

    public function test_unreadable_files_are_rejected(): void
    {
        $this->upload('scan.pdf', $this->pdf(''))->assertSessionHasErrors(['file' => __('app.admin.rules.no_text')]);
        $this->upload('broken.pdf', 'not a pdf')->assertSessionHasErrors('file');
        $this->upload('image.txt', "\x89PNG\0\0")->assertSessionHasErrors('file');
        $this->upload('a.docx', 'x')->assertSessionHasErrors(['file' => __('app.admin.rules.invalid_type')]);

        $this->assertSame(0, HouseDocument::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_documents_are_managed_only_within_the_house(): void
    {
        $this->upload('a.txt', '自分のハウス');
        $mine = HouseDocument::first();
        $other = HouseDocument::create(['house_id' => House::create(['name' => '別'])->id, 'original_name' => '他ハウスの資料.txt', 'file_path' => 'house_documents/b.txt', 'content' => 'x']);

        $this->get('/admin/rules')->assertSee('a.txt')->assertDontSee('他ハウスの資料');
        $this->delete(route('admin.rules.destroy', $other))->assertForbidden();
        $this->delete(route('admin.rules.destroy', $mine))->assertRedirect(route('admin.rules.index'));
        $this->assertModelExists($other);
        $this->assertModelMissing($mine);
        Storage::disk('local')->assertMissing($mine->file_path);

        $this->actingAs(User::factory()->create(['house_id' => $this->house->id]))->get('/admin/rules')->assertForbidden();
    }

    public function test_answer_instructions_are_saved_and_given_to_the_llm(): void
    {
        config(['services.openai.api_key' => 'dummy']);
        $prompt = fn (House $house) => app(HouseRuleAIService::class)->systemPrompt($house->id);
        $this->assertStringNotContainsString('【回答のしかた】', $prompt($this->house));

        $this->patch(route('admin.rules.answer_instructions.update'), ['answer_instructions' => '200字以内で'])
            ->assertRedirect(route('admin.rules.index'));
        $this->get('/admin/rules')->assertSee('200字以内で</textarea>', false);
        $this->assertStringContainsString('200字以内で', $prompt($this->house));
        $this->assertStringNotContainsString('200字以内で', $prompt(House::create(['name' => '別'])));

        $this->patch(route('admin.rules.answer_instructions.update'), ['answer_instructions' => str_repeat('あ', 1001)])
            ->assertSessionHasErrors('answer_instructions');
        $this->patch(route('admin.rules.answer_instructions.update'), ['answer_instructions' => '']);
        $this->assertNull($this->house->fresh()->answer_instructions);
    }
}
