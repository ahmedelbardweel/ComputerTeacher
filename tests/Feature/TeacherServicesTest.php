<?php

namespace Tests\Feature;

use App\Models\User;
use App\Role;
use App\Services\DocumentCatalog;
use App\Services\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherServicesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->teacher = User::factory()->create();
        $this->admin = User::factory()->create(['role' => Role::Admin]);
    }

    private function document(string $kind): array
    {
        $fields = [];
        foreach (DocumentCatalog::fields($kind) as $key => $field) {
            if ($field[2] ?? false) {
                $fields[$key] = match ($field[1]) {
                    'date' => '2026-12-22',
                    'number' => 45,
                    default => 'مثال '.$field[0],
                };
            }
        }
        if ($kind === 'certificate') {
            $fields = ['school' => 'مدرسة الأفق', 'recipients' => "سارة أحمد\nعمر خالد", 'reason' => 'تقديرًا لجهودكم المتميزة في مبادرة القراءة والمشاركة الفاعلة في أنشطة المدرسة.', 'signer' => 'خالد محمد', 'position' => 'مدير المدرسة'] + $fields;
        }
        $payload = ['fields' => $fields, 'template' => 'modern', 'title' => DocumentCatalog::TYPES[$kind][3]];
        if (isset(DocumentCatalog::COLUMNS[$kind])) {
            $payload['rows'] = [['name' => 'الأولى'], ['name' => 'الثانية']];
        }

        return $payload;
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('proof.pdf', "%PDF-1.4\n%%EOF\n");
    }

    public function test_teacher_can_manage_all_document_types_and_only_their_own_records(): void
    {
        $this->get(route('tools.home'))->assertRedirect();
        $this->actingAs($this->admin)->get(route('tools.home'))->assertForbidden();
        $other = User::factory()->create();
        $this->actingAs($this->teacher)->get(route('tools.home'))->assertOk()->assertSee('ملف الإنجاز');
        $this->get('/teacher/services/unknown')->assertNotFound();
        foreach (['portfolio', 'cv', 'report', 'certificate', 'active', 'tracking'] as $kind) {
            $payload = $this->document($kind);
            $this->get(route('tools.create', $kind))->assertOk();
            $this->post(route('tools.store', $kind), $payload)->assertSessionHasNoErrors()->assertRedirect();
            $id = DB::table('teacher_documents')->where('kind', $kind)->value('id');
            $url = route('tools.show', [$kind, $id]);
            $this->get(route('tools.list', $kind))->assertOk()->assertSee($payload['title']);
            $preview = $this->get($url)->assertOk()->assertSee('srcdoc', false);
            if (isset($payload['rows'])) {
                $preview->assertSee('الثانية');
            }
            if ($kind === 'certificate') {
                $preview->assertSee('سارة أحمد')->assertSee('عمر خالد');
            }
            $this->get($url.'/edit')->assertOk();
            $payload['template'] = 'classic';
            $payload['title'] = 'مستند خاص';
            $this->put($url, $payload)->assertSessionHasNoErrors()->assertRedirect($url);
            $this->get(route('tools.home'))->assertOk()->assertSee('مستند خاص');
            $this->actingAs($other)->get($url)->assertNotFound();
            $this->get($url.'/pdf')->assertNotFound();
            $this->put($url, $payload)->assertNotFound();
            $this->delete($url)->assertNotFound();
            $this->get(route('tools.list', $kind))->assertDontSee('مستند خاص');
            $this->actingAs($this->teacher)->delete($url)->assertRedirect();
            $this->assertDatabaseMissing('teacher_documents', ['id' => $id]);
        }
    }

    public function test_documents_validate_rows_templates_names_and_private_evidence(): void
    {
        $this->actingAs($this->teacher);
        $this->post(route('tools.store', 'active'), ['rows' => [['name' => '']], 'template' => 'invalid'] + $this->document('active'))->assertSessionHasErrors(['rows.0.name', 'template']);
        $certificate = $this->document('certificate');
        $certificate['fields']['recipients'] = str_repeat("اسم\n", 51);
        $this->post(route('tools.store', 'certificate'), $certificate)->assertSessionHasErrors('names');
        $payload = $this->document('portfolio');
        $this->post(route('tools.store', 'portfolio'), $payload + ['evidence' => [UploadedFile::fake()->createWithContent('bad.pdf', 'plain text')]])->assertSessionHasErrors('evidence');
        $this->assertDatabaseCount('document_evidence', 0);
        $this->post(route('tools.store', 'portfolio'), $payload + ['evidence' => [$this->pdf(), $this->pdf()]])->assertSessionHasNoErrors();
        [$file,$second] = DB::table('document_evidence')->get()->all();
        $url = route('tools.show', ['portfolio', $file->document_id]);
        $this->get($url.'/edit')->assertOk()->assertSee('proof.pdf');
        $this->get($url)->assertOk()->assertSee('proof.pdf');
        $download = $url.'/evidence/'.$file->id;
        $this->get($download)->assertDownload('proof.pdf');
        $this->actingAs(User::factory()->create())->get($download)->assertNotFound();
        $this->actingAs($this->teacher)->put($url, $payload + ['remove' => [$file->id]])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($file->path)->assertExists($second->path);
        $this->delete($url)->assertRedirect();
        Storage::disk('local')->assertMissing($second->path);
    }

    public function test_exam_keeps_its_own_questions_and_prints_a_separate_answer_key(): void
    {
        $this->actingAs($this->teacher);
        $url = route('tools.questions');
        $this->get($url)->assertOk();
        $base = ['subject' => 'الحاسب', 'points' => 3, 'prompt' => 'ماذا تعلمت؟'];
        $choice = ['kind' => 'choice', 'choices' => ['أ', 'ب'], 'correct' => 0] + $base;
        $this->post($url, ['correct' => 2] + $choice)->assertSessionHasErrors('choices');
        $this->post($url, $choice)->assertSessionHasNoErrors();
        $this->post($url, ['kind' => 'boolean', 'truth' => 'صح'] + $base)->assertSessionHasNoErrors();
        $this->post($url, ['kind' => 'written', 'answer' => 'إجابة نموذجية سرية'] + $base)->assertSessionHasNoErrors();
        $ids = DB::table('teacher_questions')->orderBy('id')->pluck('id')->all();
        $this->get($url.'/'.$ids[0].'/edit')->assertOk();
        $this->get(route('tools.create', 'exam'))->assertOk()->assertSee('ماذا تعلمت؟');
        $payload = ['questions' => $ids] + $this->document('exam');
        $this->post(route('tools.store', 'exam'), $payload)->assertSessionHasNoErrors();
        $exam = route('tools.show', ['exam', DB::table('teacher_documents')->value('id')]);
        $this->actingAs(User::factory()->create())->post(route('tools.store', 'exam'), $payload)->assertSessionHasErrors('questions');
        $this->delete($url.'/'.$ids[2])->assertNotFound();
        $this->actingAs($this->teacher)->delete($url.'/'.$ids[2])->assertRedirect();
        $this->get($exam.'/edit')->assertOk();
        $this->put($exam, $payload)->assertSessionHasNoErrors();
        $this->get($exam)->assertOk()->assertSee('ماذا تعلمت؟')->assertDontSee('إجابة نموذجية سرية');
        $this->get($exam.'?answers=1')->assertOk()->assertSee('إجابة نموذجية سرية');
    }

    public function test_course_starts_empty_and_only_counts_published_lessons_per_teacher(): void
    {
        $this->assertDatabaseCount('license_lessons', 0);
        $admin = route('license.index');
        $course = route('tools.license.index');
        $this->actingAs($this->teacher)->get($course)->assertOk();
        $this->get($admin)->assertForbidden();
        $this->actingAs($this->admin)->get($admin)->assertOk();
        $this->get($admin.'/create')->assertOk();
        $lesson = ['title' => 'الدرس الأول', 'section' => 'مقدمة', 'position' => 1, 'content' => 'محتوى خاص', 'material_url' => 'https://example.org/lesson'];
        $quiz = ['question' => 'ما الإجابة؟', 'choices' => ['الأول', 'الثاني'], 'correct' => 1, 'explanation' => 'تعليق المعلم'];
        $this->post($admin, $lesson + $quiz + ['material' => $this->pdf()])->assertSessionHasNoErrors();
        $id = DB::table('license_lessons')->value('id');
        $url = $course.'/'.$id;
        $this->get($admin.'/'.$id)->assertOk()->assertSee('محتوى خاص');
        $this->get($admin.'/'.$id.'/edit')->assertOk();
        $this->actingAs($this->teacher)->get($course)->assertDontSee('الدرس الأول');
        $this->get($url)->assertNotFound();
        $this->get($url.'/download')->assertNotFound();
        $this->post($url.'/complete', ['revision' => 1])->assertNotFound();
        $this->actingAs($this->admin)->put($admin.'/'.$id, $lesson + $quiz + ['published' => 1])->assertSessionHasNoErrors();
        $this->post($admin, ['title' => 'غير منشور'] + $lesson)->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($url)->assertOk()->assertSee('ما الإجابة؟')->assertDontSee('غير منشور');
        $this->get($url.'/download')->assertDownload('proof.pdf');
        $this->post($url.'/complete', ['answer' => 1, 'revision' => 1])->assertSessionHasErrors('revision');
        $this->post($url.'/complete', ['answer' => 0, 'revision' => 2])->assertSessionHasErrors('answer');
        $this->assertDatabaseHas('license_progress', ['user_id' => $this->teacher->id, 'attempts' => 1, 'completed_at' => null]);
        $this->post($url.'/complete', ['answer' => 1, 'revision' => 2])->assertSessionHasNoErrors();
        $this->get($course)->assertOk()->assertSee('100%');
        $this->actingAs(User::factory()->create())->get($course)->assertOk()->assertDontSee('100%');
        $this->actingAs($this->admin)->put($admin.'/'.$id, $lesson + ['published' => 1, 'remove' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('license_progress', 0);
        $this->actingAs($this->teacher)->get($url.'/download')->assertNotFound();
        $this->post($url.'/complete', ['revision' => 3])->assertSessionHasNoErrors();
        $this->get($course)->assertOk()->assertSee('100%');
    }

    public function test_certificate_pdf_contains_one_landscape_page_for_each_name(): void
    {
        if (! app(DocumentPdf::class)->browser()) {
            $this->markTestSkipped('A local Chromium browser is needed to export PDFs.');
        }
        $this->actingAs($this->teacher)->post(route('tools.store', 'certificate'), $this->document('certificate'))->assertSessionHasNoErrors();
        $id = DB::table('teacher_documents')->value('id');
        $response = $this->get(route('tools.pdf', ['certificate', $id]))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload("certificate-{$id}.pdf");
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(2, preg_match_all('~/Type\s*/Page\b~', $pdf));
    }
}
