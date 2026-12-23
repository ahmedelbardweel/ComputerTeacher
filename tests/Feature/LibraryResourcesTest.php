<?php

namespace Tests\Feature;

use App\Models\ContentCategory;
use App\Models\CourseFile;
use App\Models\User;
use App\Role;
use App\Services\LibraryResources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_guest_access_is_explicit_and_rechecked_on_every_download(): void
    {
        $file = CourseFile::factory()->create(['is_free' => true, 'name' => 'نموذج مجاني للمعلم']);
        Storage::disk('local')->put($file->path, 'approved');
        $url = route('public.download', $file);
        $this->get('/')->assertSee(route('public.library'));
        $this->get('/library')->assertOk()->assertDontSee($file->name);
        $this->get($url)->assertNotFound();
        $file->update(['is_public' => true]);
        $this->get('/library?stage='.$file->course->grade->stage_id.'&grade='.$file->course->grade_id.'&course='.$file->course_id)
            ->assertOk()->assertSee($file->name)->assertSee($url);
        $this->get('/library?grade=999999')->assertDontSee($file->name);
        $this->get($url)->assertDownload($file->original_name)->assertStreamedContent('approved');
        $file->update(['is_free' => false]);
        $this->get($url)->assertNotFound();
        $file->update(['is_free' => true]);
        $file->category->update(['is_active' => false]);
        $this->get($url)->assertNotFound();
        $this->get('/library')->assertDontSee($file->name);
    }

    public function test_attached_versions_stay_together_without_exposing_private_answers(): void
    {
        $category = ContentCategory::factory()->create();
        $data = ['course_id' => $category->course_id, 'content_category_id' => $category->id, 'is_free' => true, 'is_public' => true];
        $group = ['resource_group' => 'التقويم الأول'] + $data;
        CourseFile::factory()->create(['variant' => 'questions', 'name' => 'الورقة الأولى'] + $group);
        CourseFile::factory()->count(12)->create($data);
        CourseFile::factory()->create(['name' => 'نسخة وورد'] + $group);
        $answers = CourseFile::factory()->create(['variant' => 'answers', 'name' => 'الإجابة الخاصة', 'is_public' => false] + $group);
        $this->get('/library')->assertOk()->assertSee('نسخة وورد')->assertSee('الورقة الأولى')->assertDontSee('الإجابة الخاصة')
            ->assertViewHas('cards', fn ($cards) => $cards->total() === 13 && $cards->first()->count() === 2);
        $this->get('/library?page=2')->assertDontSee('نسخة وورد');
        $this->get(route('public.download', $answers))->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/teacher/courses/'.$category->course_id)
            ->assertOk()->assertSee('نموذج الإجابة')->assertSee('الإجابة الخاصة')->assertSee('نسخة وورد');
    }

    public function test_admin_can_publish_a_link_or_zip_but_cannot_expose_a_paid_resource(): void
    {
        $category = ContentCategory::factory()->create();
        $url = '/admin/library/'.$category->course_id.'/files';
        $data = ['is_active' => 1, 'is_free' => 1, 'is_public' => 1, 'name' => 'شرح الوحدة', 'position' => 1,
            'content_category_id' => $category->id, 'external_url' => 'https://example.com/lesson', 'region' => 'الرياض'];
        $this->actingAs(User::factory()->create())->post($url, $data)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get($url.'/create')->assertOk()->assertSee('نشر في مكتبة الطلاب');
        $this->post($url, ['is_free' => 0] + $data)->assertSessionHasErrors('is_public');
        $this->post($url, ['external_url' => 'javascript:alert(1)'] + $data)->assertSessionHasErrors('external_url');
        $this->post($url, $data + ['uploads' => [UploadedFile::fake()->create('mixed.zip')]])->assertSessionHasErrors('uploads');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $file = CourseFile::sole();
        $this->get($url)->assertOk()->assertSee($file->name);
        $this->get(route('public.download', $file))->assertRedirect($data['external_url']);
        $this->get('/library?region='.urlencode('مكة'))->assertDontSee($file->name);
        $this->get('/library?region='.urlencode('الرياض'))->assertSee($file->name);
        $this->put($url.'/'.$file->id, ['external_url' => null, 'uploads' => [UploadedFile::fake()->create('content.zip', 30, 'application/zip')]] + $data)->assertSessionHasNoErrors();
        $this->get(route('public.download', $file))->assertDownload('content.zip');
    }

    public function test_category_preferences_are_course_and_teacher_specific_and_can_be_reset(): void
    {
        $file = CourseFile::factory()->create(['name' => 'دليل مخفي']);
        $second = ContentCategory::factory()->for($file->course)->create();
        $foreign = ContentCategory::factory()->create();
        $teacher = User::factory()->create();
        $course = '/teacher/courses/'.$file->course_id;
        $url = $course.'/categories/order';
        $this->actingAs($teacher)->get($url)->assertOk()->assertSee('تخصيص أقسام المقرر');
        $payload = ['order' => [$file->content_category_id, $second->id], 'pinned' => [$second->id]];
        $this->putJson($url, $payload + ['hidden' => [$foreign->id]])->assertUnprocessable();
        $this->putJson($url, $payload)->assertOk()->assertJson(['saved' => true]);
        $this->get($course)->assertViewHas('categories', fn ($list) => $list->first()->is($second));
        $this->putJson($url, $payload + ['hidden' => [$file->content_category_id]])->assertOk();
        $this->get($course)->assertDontSee($file->name);
        $this->actingAs(User::factory()->create())->get($course)->assertSee($file->name);
        $this->actingAs($teacher)->delete($url)->assertRedirect($course);
        $this->get($course)->assertSee($file->name);
    }

    public function test_presets_do_not_duplicate_or_overwrite_categories_and_region_defaults_can_be_overridden(): void
    {
        $file = CourseFile::factory()->create(['region' => 'الرياض']);
        $common = CourseFile::factory()->for($file->course)->create();
        $other = CourseFile::factory()->for($file->course)->create(['region' => 'مكة']);
        $url = '/admin/library/'.$file->course_id.'/categories';
        $this->actingAs(User::factory()->create(['role' => Role::Owner]))->get($url)->assertOk()->assertSee('إضافة تصنيفات جاهزة');
        foreach ([1, 2] as $attempt) {
            $this->post($url.'/presets', ['names' => LibraryResources::PRESETS])->assertSessionHasNoErrors();
        }
        $this->assertSame(51, $file->course->categories()->count());
        $course = '/teacher/courses/'.$file->course_id;
        $this->actingAs(User::factory()->create(['region' => 'الرياض']))->get($course)->assertOk()->assertSee($file->name)->assertSee($common->name)->assertDontSee($other->name);
        $this->get($course.'?region=')->assertSee($other->name);
    }
}
