<?php

namespace Tests\Feature;

use App\LibrarySection;
use App\Models\ContentCategory;
use App\Models\Course;
use App\Models\CourseFile;
use App\Models\CourseUnit;
use App\Models\Lesson;
use App\Models\Term;
use App\Models\User;
use App\Role;
use Database\Seeders\CourseLibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseLibraryTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->course = Course::factory()->create();
        $this->root = '/admin/library/'.$this->course->id;
    }

    private function loginAs(Role $role = Role::Admin): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    private function metadata(): array
    {
        return [
            'content_category_id' => ContentCategory::factory()->for($this->course)->create()->id,
            'is_active' => 1, 'is_free' => 0, 'position' => 1,
        ];
    }

    public function test_access_is_restricted_and_empty_states_render(): void
    {
        $this->get('/admin/library')->assertRedirect('/login');
        $this->loginAs(Role::Teacher);
        $this->get('/admin/library')->assertForbidden();
        $this->get($this->root.'/files/1/download')->assertForbidden();
        foreach (LibrarySection::cases() as $section) {
            $url = $this->root.'/'.$section->value;
            $this->get($url)->assertForbidden();
            $this->post($url, [])->assertForbidden();
            $this->put($url.'/1', [])->assertForbidden();
            $this->delete($url.'/1')->assertForbidden();
        }
        $this->loginAs(Role::Owner);
        $this->get('/admin/library')->assertOk()->assertSee($this->course->name);
        $this->get('/admin/academics/courses')->assertOk()->assertSee('إدارة المحتوى');
        foreach (LibrarySection::cases() as $section) {
            $this->get($this->root.'/'.$section->value)->assertOk()->assertSee($section->title());
            $this->get($this->root.'/'.$section->value.'/create')->assertOk();
        }
        $this->get($this->root.'/invalid')->assertNotFound();
    }

    public function test_admin_can_manage_a_course_library_and_protect_links(): void
    {
        $this->loginAs();
        $base = ['position' => 2, 'is_active' => 1];
        $this->post($this->root.'/categories', $base + ['name' => 'تحضير'])->assertRedirect($this->root.'/categories');
        $this->post($this->root.'/units', $base + ['name' => 'الوحدة الأولى'])->assertRedirect($this->root.'/units');
        $category = ContentCategory::sole();
        $unit = CourseUnit::sole();
        $lessonData = $base + ['name' => 'الدرس الأول', 'course_unit_id' => $unit->id];
        $this->post($this->root.'/lessons', $lessonData)->assertRedirect($this->root.'/lessons');
        $lesson = Lesson::sole();
        $this->post($this->root.'/lessons', $lessonData)->assertSessionHasErrors('name');
        $this->get($this->root.'/lessons/create?unit='.$unit->id)->assertOk()->assertSee('الوحدة الأولى');

        $term = Term::factory()->create();
        $this->course->terms()->attach($term);
        $fileData = $base + ['is_free' => 1, 'content_category_id' => $category->id, 'location' => 'lesson:'.$lesson->id, 'term_id' => $term->id];
        $this->get($this->root.'/files/create')->assertOk()->assertSee('الدرس الأول')->assertSee($term->name);
        $this->post($this->root.'/files', $fileData + ['uploads' => [
            UploadedFile::fake()->createWithContent('تحضير.pdf', "%PDF-1.4\n%test\n%%EOF"),
            UploadedFile::fake()->create('slide.pptx', 120, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
        ]])->assertSessionHasNoErrors()->assertRedirect($this->root.'/files');
        $this->assertDatabaseCount('course_files', 2);
        $file = CourseFile::firstOrFail();
        $this->assertSame($lesson->id, $file->lesson_id);
        $this->assertSame($term->id, $file->term_id);
        $this->assertSame('تحضير', $file->name);
        $this->assertSame(3, CourseFile::latest('id')->first()->position);
        Storage::disk('local')->assertExists($file->path);
        $download = $this->get($this->root.'/files/'.$file->id.'/download')->assertOk()->assertDownload();
        $this->assertStringContainsString("filename*=utf-8''".rawurlencode('تحضير.pdf'), $download->headers->get('Content-Disposition'));
        $this->assertSame("%PDF-1.4\n%test\n%%EOF", $download->streamedContent());
        $this->get($this->root.'/files?unit='.$unit->id.'&category='.$category->id)->assertOk()->assertSee('تحضير.pdf')->assertSee('slide.pptx');
        $this->get($this->root.'/files?lesson='.$lesson->id)->assertOk()->assertSee('تحضير.pdf');
        $this->get($this->root.'/files?q=absent')->assertDontSee('slide.pptx');
        foreach (['categories' => $category, 'units' => $unit, 'lessons' => $lesson, 'files' => $file] as $key => $item) {
            $url = $this->root.'/'.$key;
            $this->get($url)->assertOk()->assertSee($item->name);
            $this->get($url.'/'.$item->id.'/edit')->assertOk()->assertSee($item->name);
            if ($key !== 'files') {
                $this->delete($url.'/'.$item->id)->assertSessionHasErrors('record');
                $this->assertModelExists($item);
            }
        }
        $this->put('/admin/academics/courses/'.$this->course->id, ['name' => 'changed', 'grade_id' => $this->course->grade_id, 'is_active' => 1])->assertSessionHasErrors('terms');
        $this->assertSame(1, $this->course->terms()->count());
        $this->assertNotSame('changed', $this->course->refresh()->name);
    }

    public function test_replacing_moving_and_deleting_private_files(): void
    {
        $this->loginAs(Role::Owner);
        $base = $this->metadata();
        $url = $this->root.'/files';
        $this->post($url, $base + ['uploads' => [UploadedFile::fake()->create('a.pdf', 23)]])->assertRedirect($url);
        $file = CourseFile::sole();
        $original = $file->path;
        $unit = CourseUnit::factory()->for($this->course)->create();
        $this->put($url.'/'.$file->id, $base + ['name' => 'إصدار جديد', 'location' => 'unit:'.$unit->id, 'uploads' => [UploadedFile::fake()->create('b.pdf', 40)]])->assertRedirect($url);
        $file->refresh();
        $this->assertSame($unit->id, $file->course_unit_id);
        Storage::disk('local')->assertMissing($original)->assertExists($file->path);
        $this->put($url.'/'.$file->id, $base + ['name' => 'للمقرر كاملًا', 'location' => null])->assertRedirect($url);
        $this->assertNull($file->refresh()->course_unit_id);
        $this->assertSame('b.pdf', $file->original_name);
        $this->delete($url.'/'.$file->id)->assertRedirect($url);
        $this->assertModelMissing($file);
        Storage::disk('local')->assertMissing($file->path);
        $this->delete($this->root.'/categories/'.$base['content_category_id'])->assertRedirect($this->root.'/categories');
    }

    public function test_cross_course_links_and_invalid_uploads_are_rejected(): void
    {
        $this->loginAs();
        $other = CourseFile::factory()->create();
        $foreign = Lesson::factory()->create();
        $url = $this->root.'/files';
        $this->get($url.'/'.$other->id.'/download')->assertNotFound();
        $this->get($url.'/'.$other->id.'/edit')->assertNotFound();
        $this->delete($url.'/'.$other->id)->assertNotFound();
        $this->assertModelExists($other);
        $base = $this->metadata();
        $this->post($url, [...$base, 'location' => 'lesson:'.$foreign->id, 'content_category_id' => $other->content_category_id, 'term_id' => Term::factory()->create()->id])->assertSessionHasErrors(['uploads', 'lesson_id', 'content_category_id', 'term_id']);
        $this->post($url, $base + ['location' => 'unit:'.$foreign->course_unit_id, 'uploads' => [UploadedFile::fake()->create('bad.pdf', 1, 'text/html')]])->assertSessionHasErrors(['course_unit_id', 'uploads.0']);
        $this->post($url, $base + ['uploads' => [UploadedFile::fake()->create('invalid.php', 2, 'application/pdf'), UploadedFile::fake()->create('large.pdf', 51201)]])->assertSessionHasErrors(['uploads.0', 'uploads.1']);
        $this->post($url, $base + ['uploads' => [UploadedFile::fake()->create('valid.pdf', 10), UploadedFile::fake()->create('wrong.pdf', 1, 'image/png')]])->assertSessionHasErrors('uploads.1');
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_lesson_can_be_reordered_and_removed_before_its_unit(): void
    {
        $this->loginAs();
        $this->seed(CourseLibrarySeeder::class);
        $lesson = Lesson::sole();
        $base = '/admin/library/'.$lesson->course_id;
        $url = $base.'/lessons/'.$lesson->id;
        $this->put($url, ['name' => 'مقدمة', 'position' => 4, 'is_active' => 0, 'course_unit_id' => $lesson->course_unit_id])->assertRedirect($base.'/lessons');
        $this->get($base.'/lessons?status=inactive')->assertSee('مقدمة');
        $this->delete($url)->assertRedirect($base.'/lessons');
        $this->delete($base.'/units/'.$lesson->course_unit_id)->assertRedirect($base.'/units');
    }
}
