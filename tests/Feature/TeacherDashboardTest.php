<?php

namespace Tests\Feature;

use App\Models\ContentCategory;
use App\Models\Course;
use App\Models\CourseFile;
use App\Models\CourseOffering;
use App\Models\CourseUnit;
use App\Models\Lesson;
use App\Models\Term;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Course $course;

    private Term $term;

    private CourseOffering $offering;

    private ContentCategory $category;

    private CourseUnit $unit;

    private Lesson $lesson;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-02 10:00:00');
        Storage::fake('local');
        $this->teacher = User::factory()->create();
        $this->offering = CourseOffering::factory()->create();
        $this->course = $this->offering->course;
        $this->term = $this->offering->term;
        $this->category = ContentCategory::factory()->for($this->course)->create();
        $this->unit = CourseUnit::factory()->for($this->course)->create();
        $this->lesson = Lesson::factory()->for($this->course)->create(['course_unit_id' => $this->unit->id]);
        $this->url = '/teacher/courses/'.$this->course->id;
    }

    private function file(array $attributes = []): CourseFile
    {
        $file = CourseFile::factory()->for($this->course)->create([
            'content_category_id' => $this->category->id,
            'term_id' => $this->term->id,
            'lesson_id' => $this->lesson->id,
            'is_free' => true,
            ...$attributes,
        ]);
        Storage::disk('local')->put($file->path, 'test content');

        return $file;
    }

    public function test_teacher_can_navigate_find_and_download_free_content(): void
    {
        $file = $this->file(['name' => 'عرض الدرس الأول']);
        $url = $this->url.'/files/'.$file->id.'/download';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->teacher)->get('/')->assertRedirect('/teacher');
        $this->get('/teacher')->assertOk()->assertSee($this->course->name)->assertDontSee('الهيكل الدراسي');
        $this->get('/teacher/courses?stage='.$this->course->grade->stage_id.'&term='.$this->term->id)->assertOk()->assertSee($this->course->name);
        $this->get('/teacher/courses?activated=1')->assertOk()->assertDontSee($this->course->name);
        $this->get($this->url)->assertOk()->assertSee($this->unit->name)->assertSee($this->lesson->name)->assertSee($this->category->name)->assertSee($file->name);
        $this->get($this->url.'?lesson='.$this->lesson->id.'&category='.$this->category->id.'&q='.urlencode('عرض'))->assertOk()->assertSee($url);
        $response = $this->get($url)->assertOk()->assertDownload('lesson.pdf');
        $this->assertSame('test content', $response->streamedContent());
        $this->get('/teacher/courses/'.Course::factory()->create()->id.'/files/'.$file->id.'/download')->assertNotFound();
        Storage::disk('local')->delete($file->path);
        $this->get($url)->assertNotFound();
    }

    public function test_general_unit_and_lesson_files_are_filtered_and_cross_links_rejected(): void
    {
        $this->actingAs($this->teacher);
        $common = $this->file(['lesson_id' => null, 'term_id' => null]);
        $unit = $this->file(['lesson_id' => null, 'course_unit_id' => $this->unit->id]);
        $lesson = $this->file();
        $this->get($this->url.'?term='.$this->term->id)->assertSee($common->name)->assertSee($unit->name)->assertSee($lesson->name);
        $this->get($this->url.'?unit='.$this->unit->id)->assertSee($unit->name)->assertSee($lesson->name)->assertDontSee($common->name);
        $this->get($this->url.'?lesson='.$this->lesson->id)->assertSee($lesson->name)->assertDontSee($unit->name)->assertDontSee($common->name);
        $this->get($this->url.'?unit='.CourseUnit::factory()->create()->id)->assertNotFound();
        $this->get($this->url.'?lesson='.Lesson::factory()->create()->id)->assertNotFound();
        $this->get($this->url.'?term='.Term::factory()->create()->id)->assertNotFound();
        $this->get($this->url.'?category='.ContentCategory::factory()->create()->id)->assertNotFound();
    }

    public function test_only_owner_can_enable_and_revoke_term_downloads(): void
    {
        $file = $this->file(['is_free' => false]);
        $other = CourseOffering::factory()->for($this->course)->create();
        $otherFile = $this->file(['is_free' => false, 'term_id' => $other->term_id]);
        $general = $this->file(['is_free' => false, 'term_id' => null]);
        $manage = '/admin/users/'.$this->teacher->id.'/courses';
        $grant = $manage.'/'.$this->offering->id;
        $url = $this->url.'/files/'.$file->id.'/download';
        $this->actingAs($this->teacher)->get($url)->assertForbidden();
        $this->get($this->url)->assertOk()->assertSee('للمشتركين فقط')->assertDontSee($url);
        $this->post($grant)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->post($grant)->assertRedirect();
        $this->delete($grant)->assertRedirect();
        $this->get('/teacher')->assertForbidden();
        $owner = User::factory()->create(['role' => Role::Owner]);
        $this->actingAs($owner)->get($manage)->assertOk()->assertSee($this->course->name);
        $this->post($grant)->assertRedirect();
        $this->post($grant)->assertRedirect();
        $this->assertDatabaseCount('teacher_course_access', 1);
        $this->get($manage)->assertOk()->assertSee('إلغاء التفعيل');
        $this->actingAs($this->teacher)->get('/teacher/courses?activated=1')->assertOk()->assertSee($this->course->name);
        $this->get($this->url.'?available=1')->assertOk()->assertSee($url)->assertSee($general->name)->assertDontSee($otherFile->name);
        $this->get($url)->assertDownload();
        $this->get($this->url.'/files/'.$general->id.'/download')->assertDownload();
        $this->get($this->url.'/files/'.$otherFile->id.'/download')->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($owner)->delete($grant)->assertRedirect();
        $this->actingAs($this->teacher)->get($url)->assertForbidden();
        $this->assertDatabaseCount('account_events', 4);
    }

    public function test_disabled_parents_hide_content_and_block_direct_downloads(): void
    {
        $file = $this->file();
        $this->actingAs($this->teacher);
        foreach ([$file, $this->lesson, $this->unit, $this->category, $this->term, $this->term->academicYear, $this->course, $this->course->grade, $this->course->grade->stage] as $row) {
            $row->update(['is_active' => false]);
            $this->get('/teacher')->assertOk()->assertDontSee($file->name);
            $this->get($this->url.'/files/'.$file->id.'/download')->assertNotFound();
            $row->update(['is_active' => true]);
        }
        $this->get($this->url.'/files/'.$file->id.'/download')->assertDownload();
    }

    public function test_term_expiry_blocks_paid_files_and_grant_prevents_detaching_term(): void
    {
        $this->teacher->offerings()->attach($this->offering);
        $this->actingAs(User::factory()->create(['role' => Role::Owner]))->put('/admin/academics/courses/'.$this->course->id, [
            'name' => $this->course->name, 'is_active' => 1, 'grade_id' => $this->course->grade_id,
        ])->assertSessionHasErrors('terms');
        $file = $this->file(['is_free' => false]);
        $this->travelTo('2027-01-01 09:00:00');
        $this->actingAs($this->teacher)->get($this->url.'/files/'.$file->id.'/download')->assertForbidden();
    }
}
