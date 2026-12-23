<?php

namespace Tests\Feature;

use App\Models\CourseFile;
use App\Models\CourseOffering;
use App\Models\Plan;
use App\Models\User;
use App\Role;
use App\Services\SiteOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisitorTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2026-09-02 10:00:00');
        $this->owner = User::factory()->create(['role' => Role::Owner]);
    }

    public function test_home_shows_available_courses_and_plans_and_respects_account_routing(): void
    {
        $offering = CourseOffering::factory()->create();
        $plan = Plan::factory()->create(['name' => 'الباقة المنشورة', 'amount' => 12345]);
        $plan->offerings()->attach($offering);
        Plan::factory()->create(['name' => 'باقة مخفية', 'is_active' => false])->offerings()->attach($offering);
        $this->get('/')->assertOk()->assertSee('إنشاء حساب معلم')->assertSee('إدارة محتوى المعلمين')->assertSee('الأسئلة الشائعة')->assertSee('تواصل معنا');
        $this->get('/login')->assertOk()->assertSee('تسجيل الدخول');
        $this->get('/free-worksheet')->assertOk()->assertSee('التفكير الخوارزمي');
        $this->actingAs($this->owner)->get('/')->assertRedirect(route('admin'));
        $this->get('/admin/preview')->assertOk();
    }

    public function test_only_published_free_files_approved_by_owner_are_public(): void
    {
        $file = CourseFile::factory()->create(['is_free' => true]);
        $paid = CourseFile::factory()->create(['is_free' => false]);
        Storage::disk('local')->put($file->path, 'sample');
        $this->get(route('visitor.sample', $file->id))->assertNotFound();
        $this->actingAs($this->owner)->get('/admin/settings')->assertOk()->assertSee('العينات المجانية');
        $settings = ['name' => 'منصة الريادة', 'accent' => '#114488', 'deep' => '#224466', 'whatsapp' => '+966500000001', 'greeting' => 'أهلًا'];
        $this->put('/admin/settings', $settings + ['samples' => [$paid->id]])->assertSessionHasErrors('samples');
        $logo = UploadedFile::fake()->createWithContent('logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZp8AAAAASUVORK5CYII='));
        $this->put('/admin/settings', $settings + ['samples' => [$file->id], 'logo' => $logo])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get('/')->assertOk()->assertSee('منصة الريادة')->assertSee('#114488')->assertSee('wa.me/966500000001')->assertDontSee($paid->name);
        $this->get('/site-logo')->assertOk();
        $this->get(route('visitor.sample', $file->id))->assertDownload('lesson.pdf');
        $file->update(['is_free' => false]);
        $this->get(route('visitor.sample', $file->id))->assertNotFound();
    }

    public function test_contact_and_policies_keep_drafts_private(): void
    {
        $this->post('/contact', ['name' => 'زائر', 'email' => 'visitor@example.org', 'body' => 'سؤال للمنصة'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->get('/admin/inbox')->assertOk()->assertSee('سؤال للمنصة');
        $this->put('/admin/policies/privacy', ['text' => 'نسخة معتمدة', 'action' => 'publish'])->assertSessionHasNoErrors();
        $this->put('/admin/policies/privacy', ['text' => 'مسودة خاصة', 'action' => 'draft'])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get('/policies/privacy')->assertOk()->assertSee('نسخة معتمدة')->assertDontSee('مسودة خاصة');
        $this->get('/policies/refund')->assertOk()->assertSee('لم يُنشر النص المعتمد');
        $this->get('/policies/terms')->assertOk();
        $this->get('/policies/unknown')->assertNotFound();
    }

    public function test_maintenance_leaves_staff_login_open_and_blocks_guests_and_teachers(): void
    {
        $this->actingAs($this->owner)->put('/admin/maintenance', ['maintenance' => 1, 'message' => 'صيانة مجدولة'])->assertSessionHasNoErrors();
        $this->get('/admin/settings')->assertOk();
        $this->post('/logout');
        $this->get('/')->assertStatus(503)->assertSee('صيانة مجدولة');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertStatus(503);
        $this->actingAs(User::factory()->create())->get('/teacher/services')->assertStatus(503);
        $this->actingAs($this->owner)->put('/admin/maintenance', ['maintenance' => 0, 'message' => 'صيانة'])->assertSessionHasNoErrors();
        $this->assertFalse(SiteOptions::read()['maintenance']);
    }
}
