<?php

namespace Tests\Feature;

use App\Models\CourseOffering;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Role;
use App\Services\TeacherServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeacherServiceAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.payments.mode' => 'test']);
        $this->travelTo('2026-09-02 10:00:00');
        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->teacher = User::factory()->create();
        $this->plan = Plan::factory()->create(['trial_days' => 7]);
        $this->plan->offerings()->attach(CourseOffering::factory()->create());
    }

    private function subscribe(?Plan $plan = null): Subscription
    {
        $bill = Invoice::factory()->for($this->teacher)->for($plan ?? $this->plan)->create(['status' => 'paid', 'paid_at' => now()]);

        return Subscription::factory()->for($bill)->create();
    }

    public function test_only_admin_and_owner_can_manage_services_and_invalid_edits_change_nothing(): void
    {
        $url = route('services.index');
        $subscription = $this->subscribe();
        $override = route('services.subscription', $subscription);
        $this->actingAs($this->teacher)->get($url)->assertForbidden();
        $this->patch($url.'/cv', ['revision' => 1, 'enabled' => 0])->assertForbidden();
        $this->put($url.'/cv', [])->assertForbidden();
        $this->get($override)->assertForbidden();
        $this->put($override, [])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => Role::Owner]))->get($url)->assertOk()->assertSee('إدارة خدمات المعلم');
        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee($this->plan->name);
        $this->put($url.'/unknown', [])->assertNotFound();
        $this->put($url.'/cv', ['revision' => 1, 'audience' => 'plans'])->assertSessionHasErrors('plans');
        $this->put($url.'/cv', ['revision' => 1, 'audience' => 'plans', 'plans' => [99999]])->assertSessionHasErrors('plans.0');
        $this->put($override, ['services' => ['unknown' => 'allow']])->assertSessionHasErrors('services');
        $this->patch($url.'/cv', ['revision' => 2, 'enabled' => 0])->assertSessionHasErrors('service');
        $this->assertDatabaseHas('teacher_services', ['code' => 'cv', 'enabled' => 1, 'audience' => 'everyone', 'revision' => 1]);
        $this->assertDatabaseCount('teacher_services', count(TeacherServices::CATALOG));
    }

    public function test_disabled_services_block_all_direct_routes_without_destroying_work(): void
    {
        $this->actingAs($this->teacher)->post(route('tools.store', 'cv'), [
            'title' => 'مستند خاص', 'template' => 'modern', 'fields' => ['teacher' => 'هند', 'job' => 'معلمة', 'intro' => 'نبذة', 'education' => 'بكالوريوس'],
        ])->assertSessionHasNoErrors();
        $doc = route('tools.show', ['cv', DB::table('teacher_documents')->value('id')]);
        $this->get($doc)->assertOk()->assertSee('تنزيل PDF');
        foreach (['print', 'license', 'questions'] as $code) {
            $this->actingAs($this->admin)->patch(route('services.toggle', $code), ['revision' => 1, 'enabled' => 0])->assertSessionHasNoErrors();
        }
        $this->actingAs($this->teacher)->get($doc)->assertOk()->assertDontSee('تنزيل PDF');
        $this->get($doc.'/pdf')->assertForbidden();
        $this->get(route('tools.questions'))->assertForbidden();
        $this->post(route('tools.questions.store'))->assertForbidden();
        $this->get(route('tools.create', 'exam'))->assertForbidden();
        $this->post(route('tools.store', 'exam'))->assertForbidden();
        $this->get(route('tools.license.index'))->assertForbidden();
        $this->get(route('tools.license.download', 1))->assertForbidden();
        $this->post(route('tools.license.complete', 1))->assertForbidden();
        $this->actingAs($this->admin)->get(route('license.index'))->assertOk();
        $this->patch(route('services.toggle', 'cv'), ['revision' => 1, 'enabled' => 0])->assertSessionHasNoErrors();
        $this->get(route('services.index'))->assertOk()->assertSee('تم إيقاف السيرة الذاتية');
        $this->actingAs($this->teacher)->get(route('tools.home'))->assertOk()->assertDontSee('مستند خاص')->assertDontSee('السيرة الذاتية');
        foreach ([$doc, $doc.'/edit', $doc.'/evidence/1', route('tools.list', 'cv')] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put($doc, [])->assertForbidden();
        $this->delete($doc)->assertForbidden();
        $this->actingAs($this->admin)->patch(route('services.toggle', 'cv'), ['revision' => 2, 'enabled' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($doc)->assertOk()->assertSee('مستند خاص');
    }

    public function test_plan_access_depends_on_mode_payment_and_active_dates_and_resumes_after_reactivation(): void
    {
        $url = route('tools.list', 'report');
        $this->actingAs($this->admin)->put(route('services.update', 'report'), ['revision' => 1, 'audience' => 'plans', 'plans' => [$this->plan->id]])->assertSessionHasNoErrors();
        $this->get(route('services.index'))->assertOk();
        $this->get(route('plans.index'))->assertOk()->assertSee('خدمات المعلم المشمولة');
        $this->subscribe(Plan::factory()->create());
        $this->actingAs($this->teacher)->get(route('tools.home'))->assertSee('خدمات تتطلب اشتراكًا مناسبًا')->assertDontSee('تقرير جديد');
        $this->get($url)->assertForbidden();
        $sub = $this->subscribe();
        $this->get($url)->assertOk();
        $this->get(route('tools.home'))->assertSee('تقرير جديد');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($this->teacher);
        foreach (['suspended_at' => now(), 'starts_on' => today()->addDay()->toDateString(), 'ends_on' => today()->subDay()->toDateString()] as $column => $value) {
            $initial = $sub->$column;
            $sub->forceFill([$column => $value])->save();
            $this->get($url)->assertForbidden();
            $sub->forceFill([$column => $initial])->save();
        }
        foreach (['status' => 'refunded', 'mode' => 'live'] as $column => $value) {
            $initial = $sub->invoice->$column;
            $sub->invoice->forceFill([$column => $value])->save();
            $this->get($url)->assertForbidden();
            $sub->invoice->forceFill([$column => $initial])->save();
        }
        $this->get($url)->assertOk();
    }

    public function test_saved_exam_keeps_its_snapshot_when_question_bank_is_disabled(): void
    {
        $this->actingAs($this->teacher);
        foreach (['السؤال المحفوظ', 'سؤال خاص بالبنك'] as $prompt) {
            $this->post(route('tools.questions.store'), ['kind' => 'boolean', 'subject' => 'الحاسب', 'points' => 1, 'truth' => 'صح', 'prompt' => $prompt])->assertSessionHasNoErrors();
        }
        $ids = DB::table('teacher_questions')->orderBy('id')->pluck('id')->all();
        $payload = ['title' => 'اختبار', 'template' => 'modern', 'questions' => [$ids[0]], 'fields' => ['teacher' => 'محمد', 'school' => 'الأفق', 'subject' => 'الحاسب', 'grade' => 'الثاني', 'minutes' => 30, 'date' => '2026-09-02']];
        $this->post(route('tools.store', 'exam'), $payload)->assertSessionHasNoErrors();
        $url = route('tools.show', ['exam', DB::table('teacher_documents')->value('id')]);
        $this->actingAs($this->admin)->patch(route('services.toggle', 'questions'), ['enabled' => 0, 'revision' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($url.'/edit')->assertOk()->assertSee('السؤال المحفوظ')->assertDontSee('سؤال خاص بالبنك')->assertDontSee('فتح بنك الأسئلة');
        $this->put($url, ['questions' => $ids] + $payload)->assertSessionHasErrors('questions');
        $this->put($url, $payload)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('السؤال المحفوظ')->assertDontSee('سؤال خاص بالبنك');
    }

    public function test_subscription_overrides_are_local_and_cannot_bypass_a_global_stop(): void
    {
        $subscription = $this->subscribe();
        $edit = route('services.subscription', $subscription);
        $this->actingAs($this->admin)->put(route('services.update', 'portfolio'), ['audience' => 'individual', 'revision' => 1])->assertSessionHasNoErrors();
        $this->put(route('services.update', 'license'), ['audience' => 'subscribers', 'revision' => 1])->assertSessionHasNoErrors();
        $this->get(route('billing.show', $subscription->invoice))->assertOk()->assertSee($edit);
        $this->get($edit)->assertOk()->assertSee('سماح خاص');
        $portfolio = route('tools.list', 'portfolio');
        $license = route('tools.license.index');
        $this->actingAs($this->teacher)->get($portfolio)->assertForbidden();
        $this->get($license)->assertOk();
        $this->actingAs($this->admin)->put($edit, ['services' => ['portfolio' => 'allow', 'license' => 'deny']])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($portfolio)->assertOk();
        $this->get($license)->assertForbidden();
        $another = $this->subscribe(Plan::factory()->create());
        $this->get($license)->assertOk();
        $another->forceFill(['suspended_at' => now()])->save();
        $this->get($license)->assertForbidden();
        $this->actingAs($this->admin)->patch(route('services.toggle', 'portfolio'), ['revision' => 2, 'enabled' => 0])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($portfolio)->assertForbidden();
        $this->actingAs($this->admin)->put($edit, ['services' => ['license' => 'inherit']])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($license)->assertOk();
        $this->travel(32)->days();
        $this->get($license)->assertForbidden();
        $this->actingAs($this->admin)->put($edit, ['services' => ['license' => 'allow']])->assertNotFound();
    }

    public function test_included_service_makes_a_trial_available_even_when_courses_are_already_assigned(): void
    {
        $this->teacher->offerings()->attach($this->plan->offerings->first());
        $this->actingAs($this->admin)->put(route('services.update', 'certificate'), ['audience' => 'plans', 'plans' => [$this->plan->id], 'revision' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get(route('teacher.plans'))->assertOk()->assertSee('شهادات الشكر والتقدير')->assertSee('مراجعة الطلب');
        $this->get(route('tools.list', 'certificate'))->assertForbidden();
        $this->post(route('teacher.order', $this->plan), ['kind' => 'trial', 'revision' => $this->plan->refresh()->revision])->assertSessionHasNoErrors();
        $this->get(route('tools.list', 'certificate'))->assertOk();
        $this->travel(8)->days();
        $this->get(route('tools.list', 'certificate'))->assertForbidden();
    }
}
