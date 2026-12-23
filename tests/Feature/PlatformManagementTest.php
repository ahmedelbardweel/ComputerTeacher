<?php

namespace Tests\Feature;

use App\Models\CourseFile;
use App\Models\CourseOffering;
use App\Models\Invoice;
use App\Models\User;
use App\Role;
use App\Services\PlatformBackup;
use App\Services\SiteOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PharData;
use Tests\TestCase;

class PlatformManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->owner = User::factory()->create(['role' => Role::Owner]);
        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->teacher = User::factory()->create();
    }

    public function test_owner_can_limit_admin_without_opening_owner_controls(): void
    {
        $this->actingAs($this->admin)->get('/admin/settings')->assertOk();
        $this->get('/admin/backups')->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/roles')->assertOk()->assertSee($this->admin->name);
        $this->put(route('roles.save', $this->admin), ['permissions' => ['owner']])->assertSessionHasErrors('permissions.0');
        $this->put(route('roles.save', $this->admin), ['permissions' => ['support']])->assertRedirect();
        $this->actingAs($this->admin->refresh())->get('/admin/support')->assertOk();
        foreach (['reports', 'teacher-services', 'library', 'announcements', 'users', 'backups', 'settings'] as $path) {
            $this->get('/admin/'.$path)->assertForbidden();
        }
        $this->put(route('roles.save', $this->admin), [])->assertForbidden();
    }

    public function test_admin_and_owner_can_control_landing_sections_and_copy(): void
    {
        $payload = [
            'hero_title' => 'منصة الحاسب المطوّرة',
            'hero_subtitle' => 'وصف مخصص من لوحة الإعدادات.',
            'hero_cta' => 'ابدأ رحلتك الآن',
            'hero_show_stats' => 1,
            'show_plans' => 0,
            'plans_title' => 'الباقات',
            'show_services' => 1,
            'services_title' => 'خدماتنا التعليمية',
            'show_about' => 1,
            'about_title' => 'قصتنا',
            'about_p1' => 'فقرة تعريفية مخصصة من الإدارة.',
            'show_news' => 0,
            'news_title' => 'الأخبار',
            'show_reviews' => 1,
            'reviews_title' => 'كلمات المعلمين',
            'show_faq' => 1,
            'faq_title' => 'أسئلة متكررة',
            'faq_q' => ['هل التسجيل مجاني؟'],
            'faq_a' => ['نعم، إنشاء الحساب مجاني بالكامل.'],
            'show_contact' => 1,
            'contact_title' => 'راسلنا مباشرة',
            'footer_description' => 'وصف الفوتر المخصص.',
            'footer_tagline' => 'شعار الفوتر المخصص',
        ];

        $this->actingAs($this->admin)->put('/admin/settings/landing', $payload)->assertRedirect();
        auth()->logout();

        $this->get('/')->assertOk()
            ->assertSee('منصة الحاسب المطوّرة')
            ->assertSee('وصف مخصص من لوحة الإعدادات.')
            ->assertSee('ابدأ رحلتك الآن')
            ->assertSee('خدماتنا التعليمية')
            ->assertSee('قصتنا')
            ->assertSee('فقرة تعريفية مخصصة من الإدارة.')
            ->assertSee('كلمات المعلمين')
            ->assertSee('هل التسجيل مجاني؟')
            ->assertSee('راسلنا مباشرة')
            ->assertDontSee('id="plans"', false);
    }

    public function test_notices_can_target_one_or_all_teachers_and_be_marked_read(): void
    {
        $other = User::factory()->create();
        $this->actingAs($this->admin)->get('/admin/announcements')->assertOk();
        $this->post('/admin/announcements', ['title' => 'اختبار', 'body' => 'خاص', 'audience' => 'selected', 'teachers' => [$this->admin->id]])->assertSessionHasErrors('teachers');
        $this->post('/admin/announcements', ['title' => 'موعد الدرس', 'body' => 'رسالة خاصة للمعلم', 'audience' => 'selected', 'teachers' => [$this->teacher->id]])->assertRedirect();
        $this->post('/admin/announcements', ['title' => 'خبر عام', 'body' => 'إعلان للجميع', 'audience' => 'all'])->assertSessionHasNoErrors();
        $this->actingAs($other)->get('/teacher/notifications')->assertOk()->assertSee('إعلان للجميع')->assertDontSee('رسالة خاصة للمعلم');
        $this->actingAs($this->teacher)->get('/teacher/notifications?filter=notice')->assertOk()->assertSee('رسالة خاصة للمعلم');
        $this->put(route('teacher.notifications.all'))->assertRedirect();
        $this->get('/teacher/notifications?filter=unread')->assertDontSee('رسالة خاصة للمعلم');
    }

    public function test_profit_and_excel_apply_period_tax_and_expenses(): void
    {
        $this->actingAs($this->admin)->post('/admin/expenses', [])->assertForbidden();
        $this->actingAs($this->owner)->post('/admin/expenses', ['amount' => '10.25', 'spent_on' => today()->toDateString(), 'description' => '=مصروف'])->assertSessionHasNoErrors();
        $bill = Invoice::factory()->create(['status' => 'paid', 'mode' => 'live', 'paid_at' => now(), 'amount' => 11500, 'pricing' => ['tax' => 1500]]);
        $offering = CourseOffering::factory()->create();
        $bill->offerings()->attach($offering, ['label' => 'مقرر']);
        $this->get('/admin/reports')->assertOk()->assertViewHas('profit', 8975)->assertSee($offering->course->name);
        $this->get('/admin/reports?mode=test')->assertViewHas('profit', 0);
        $response = $this->get('/admin/reports/excel')->assertOk()->assertDownload();
        $archive = new PharData($response->baseResponse->getFile()->getPathname());
        $this->assertStringContainsString('89.75', $archive['xl/worksheets/sheet1.xml']->getContent());
        $this->assertStringContainsString('=مصروف', $archive['xl/worksheets/sheet7.xml']->getContent());
        $this->assertStringNotContainsString('<f>', $archive['xl/worksheets/sheet7.xml']->getContent());
        $this->assertNotFalse(simplexml_load_string($archive['xl/workbook.xml']->getContent()));
    }

    public function test_restoration_requires_password_and_maintenance_and_recreates_an_encrypted_snapshot(): void
    {
        $this->actingAs($this->owner)->get('/admin/backups')->assertOk();
        SiteOptions::update(['name' => 'اسم النسخة', 'logo' => 'branding/logo.png']);
        Storage::disk('local')->put('branding/logo.png', 'test-image');
        $file = CourseFile::factory()->create();
        Storage::disk('local')->put($file->path, 'original');
        $this->post('/admin/backups')->assertSessionHasNoErrors();
        $service = app(PlatformBackup::class);
        $id = $service->available()[0]['id'];
        $this->assertStringNotContainsString($this->owner->email, Storage::disk('local')->get("backups/$id/rows"));
        $url = route('backups.restore', $id);
        $data = ['current_password' => 'password', 'confirm' => 1];
        $this->post($url, $data)->assertSessionHasErrors('backup');
        SiteOptions::update(['name' => 'بعد النسخة', 'maintenance' => true, 'logo' => null]);
        Storage::disk('local')->delete('branding/logo.png');
        Storage::disk('local')->put($file->path, 'damaged');
        $this->post($url, ['current_password' => 'bad'] + $data)->assertSessionHasErrors('current_password');
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('login'));
        $this->assertSame('اسم النسخة', SiteOptions::read()['name']);
        $this->assertTrue(SiteOptions::read()['maintenance']);
        $this->assertCount(2, $service->available());
        $this->assertSame('test-image', Storage::disk('local')->get('branding/logo.png'));
        $this->assertSame('original', Storage::disk('local')->get($file->path));
    }
}
