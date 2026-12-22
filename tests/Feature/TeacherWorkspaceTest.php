<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseFile;
use App\Models\CourseUnit;
use App\Models\Invoice;
use App\Models\Lesson;
use App\Models\Subscription;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private CourseFile $file;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-02 10:00:00');
        Storage::fake('local');
        $this->teacher = User::factory()->create();
        $this->file = CourseFile::factory()->create(['name' => 'تطبيق الشبكات', 'is_free' => true]);
        Storage::disk('local')->put($this->file->path, "%PDF-1.4\n%%EOF\n");
        $this->url = '/teacher/courses/'.$this->file->course_id.'/files/'.$this->file->id;
        $this->actingAs($this->teacher);
    }

    public function test_favorites_are_private_removable_and_only_show_published_files(): void
    {
        $url = '/teacher/favorites/'.$this->file->id;
        $this->put($url)->assertRedirect();
        $this->put($url)->assertRedirect();
        $this->assertDatabaseCount('teacher_favorites', 1);
        $this->get('/teacher/favorites?q=تطبيق')->assertOk()->assertSee($this->file->name)->assertSee('إزالة من المفضلة');
        $this->actingAs(User::factory()->create())->get('/teacher/favorites')->assertOk()->assertDontSee($this->file->name);
        $this->delete($url)->assertRedirect();
        $this->actingAs($this->teacher)->get('/teacher/favorites')->assertSee($this->file->name);
        $this->file->category->update(['is_active' => false]);
        $this->get('/teacher/favorites')->assertDontSee($this->file->name);
        $this->put($url)->assertNotFound();
        $this->delete($url)->assertRedirect();
        $this->assertDatabaseCount('teacher_favorites', 0);
    }

    public function test_preview_is_separate_from_downloads_and_recent_items_can_be_resumed_and_cleared(): void
    {
        $course = $this->file->course;
        $unit = CourseUnit::factory()->for($course)->create();
        $lesson = Lesson::factory()->for($course)->create(['course_unit_id' => $unit->id]);
        $path = '/teacher/courses/'.$course->id;
        $this->get($path)->assertOk()->assertSee($this->url.'/preview');
        $this->get($path.'?unit='.$unit->id)->assertOk();
        $this->get($path.'?lesson='.$lesson->id)->assertOk();
        $this->get($this->url.'/preview')->assertOk()->assertSee($this->url.'/inline')->assertSee('<iframe', false);
        $this->get($this->url.'/inline')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'inline');
        $this->assertDatabaseCount('teacher_downloads', 0);
        $this->get('/teacher')->assertOk()->assertSee('تابع من حيث توقفت')->assertViewHas('lastViewed', fn ($entry) => $entry->file === $this->file->name);
        $this->travel(1)->minute();
        $this->get($path.'?lesson='.$lesson->id)->assertOk();
        $this->assertDatabaseCount('teacher_views', 4);
        $this->get('/teacher/history')->assertOk()->assertSeeInOrder([$lesson->name, $this->file->name, $unit->name]);
        $this->get($this->url.'/download')->assertDownload();
        $this->get($this->url.'/download')->assertDownload();
        $this->get('/teacher/downloads?q=الشبكات')->assertOk()->assertSee('مرات التحميل 2')->assertSee('تاريخ التحميل');
        $this->actingAs(User::factory()->create())->get('/teacher/downloads')->assertDontSee($this->file->name);
        $this->get('/teacher/history')->assertDontSee($lesson->name);
        $this->delete('/teacher/history');
        $this->delete('/teacher/downloads');
        $this->assertDatabaseCount('teacher_views', 4);
        $this->assertDatabaseCount('teacher_downloads', 2);
        $this->actingAs($this->teacher)->delete('/teacher/history')->assertRedirect('/teacher/history');
        $this->assertDatabaseCount('teacher_views', 0);
        $this->delete('/teacher/downloads')->assertRedirect('/teacher/downloads');
        $this->assertDatabaseCount('teacher_downloads', 0);
    }

    public function test_inline_preview_verifies_access_publication_and_actual_file_type(): void
    {
        $this->file->update(['is_free' => false]);
        $this->get($this->url.'/inline')->assertForbidden();
        $this->get($this->url.'/preview')->assertForbidden();
        $this->get($this->url.'/download')->assertForbidden();
        $this->file->update(['is_free' => true]);
        Storage::disk('local')->put($this->file->path, '<script>alert(1)</script>');
        $this->get($this->url.'/inline')->assertStatus(415);
        $this->get($this->url.'/preview')->assertStatus(415);
        $this->assertDatabaseCount('teacher_views', 0);
        $this->assertDatabaseCount('teacher_downloads', 0);
        $this->file->forceFill(['original_name' => 'diagram.png'])->save();
        Storage::disk('local')->put($this->file->path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $this->get($this->url.'/preview')->assertOk()->assertSee('<img', false);
        $this->get($this->url.'/inline')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->file->update(['is_active' => false]);
        $this->get($this->url.'/inline')->assertNotFound();
        $this->get('/teacher/history')->assertDontSee($this->file->name);
    }

    public function test_search_groups_have_correct_links_and_filter_unpublished_content(): void
    {
        $course = $this->file->course;
        $course->update(['name' => 'مقرر الشبكات']);
        $this->file->category->update(['name' => 'تصنيف الشبكات']);
        $unit = CourseUnit::factory()->for($course)->create(['name' => 'وحدة الشبكات']);
        $lesson = Lesson::factory()->for($course)->create(['course_unit_id' => $unit->id, 'name' => 'درس الشبكات']);
        $this->file->update(['lesson_id' => $lesson->id]);
        $this->get('/teacher/search')->assertOk();
        $this->get('/teacher/search?q=الشبكات')->assertOk()
            ->assertSee($course->name)->assertSee('unit='.$unit->id)->assertSee('lesson='.$lesson->id)
            ->assertSee('category='.$this->file->content_category_id)->assertSee($this->url.'/preview');
        $this->get('/teacher/search?type=lessons&q=الشبكات')->assertSee($lesson->name)->assertDontSee($this->file->name);
        $unit->update(['is_active' => false]);
        $this->get('/teacher/search?q=الشبكات')->assertOk()->assertDontSee($lesson->name)->assertDontSee($this->file->name);
        $course->update(['is_active' => false]);
        $this->get('/teacher/search?q=الشبكات')->assertSee('لا توجد نتائج مطابقة');
    }

    public function test_order_pin_hide_and_reset_only_affect_this_teacher(): void
    {
        $a = $this->file->course;
        [$b,$c,$d] = Course::factory()->count(3)->create();
        $path = '/teacher/courses/order';
        $this->get($path)->assertOk()->assertSee('data-course-order');
        $this->put($path, ['order' => [$a->id, $a->id, $c->id, $d->id]])->assertSessionHasErrors('order.0');
        $this->put($path, ['order' => [$d->id, $a->id, $c->id, $b->id], 'pinned' => [$b->id], 'hidden' => [$a->id]])->assertRedirect('/teacher/courses');
        $this->get('/teacher')->assertOk()->assertSeeInOrder([$b->name, $d->name, $c->name])->assertDontSee($this->file->name);
        $this->get('/teacher/courses')->assertOk()->assertSee('مثبّت')->assertSeeInOrder([$b->name, $d->name, $c->name])->assertDontSee($a->name);
        $this->get('/teacher/notifications')->assertDontSee($this->file->name);
        $this->get('/teacher/search?q='.urlencode($a->name))->assertSee($a->name);
        $this->actingAs(User::factory()->create())->get('/teacher/courses')->assertSee($a->name)->assertDontSee('مثبّت');
        $this->actingAs($this->teacher)->delete($path)->assertRedirect('/teacher/courses');
        $this->get('/teacher/courses')->assertSee($a->name)->assertDontSee('مثبّت');
    }

    public function test_notifications_track_read_state_per_teacher_and_recalculate_subscription_status(): void
    {
        $other = User::factory()->create();
        $invoice = Invoice::factory()->for($this->teacher)->create(['status' => 'paid', 'mode' => $this->teacher->accessMode()]);
        Subscription::factory()->for($invoice)->create(['ends_on' => today()->addDays(8)->toDateString()]);
        $url = '/teacher/notifications';
        $this->get($url)->assertOk()->assertSee('الإشعارات غير المقروءة 2')->assertSee('اشتراك نشط')->assertSee($this->file->name);
        $this->put($url.'/file/'.$this->file->id)->assertRedirect();
        $this->get($url.'?filter=unread')->assertDontSee($this->file->name)->assertSee('الإشعارات غير المقروءة 1');
        $this->put($url.'/read-all')->assertRedirect($url);
        $this->get($url.'?filter=unread')->assertSee('قرأت جميع الإشعارات');
        $this->actingAs($other)->get($url)->assertSee($this->file->name)->assertDontSee($invoice->plan_name)->assertSee('الإشعارات غير المقروءة 1');
        $this->put($url.'/active/'.$invoice->id)->assertNotFound();
        $this->travel(1)->day();
        $this->actingAs($this->teacher)->get($url.'?filter=subscriptions')->assertSee('اشتراك قارب على الانتهاء')->assertSee('الإشعارات غير المقروءة 1');
        $this->travel(8)->days();
        $this->get($url.'?filter=unread')->assertSee('انتهى الاشتراك');
        $this->file->update(['is_active' => false]);
        $this->get($url)->assertDontSee($this->file->name);
    }

    public function test_admin_cannot_use_personal_teacher_routes(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        foreach (['search', 'favorites', 'history', 'downloads', 'courses/order', 'notifications'] as $path) {
            $this->get('/teacher/'.$path)->assertForbidden();
        }
        $this->put('/teacher/favorites/'.$this->file->id)->assertForbidden();
        $this->get($this->url.'/inline')->assertForbidden();
    }
}
