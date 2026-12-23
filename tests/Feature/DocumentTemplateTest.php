<?php

namespace Tests\Feature;

use App\Models\CourseOffering;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Role;
use App\Services\DocumentTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DocumentTemplateTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $admin;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-02 10:00:00');
        config(['services.payments.mode' => 'test']);
        $this->teacher = User::factory()->create();
        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->plan = Plan::factory()->create();
        $this->plan->offerings()->attach(CourseOffering::factory()->create());
    }

    private function design(): array
    {
        return ['name' => 'التفوق', 'layout' => 'framed', 'accent' => '#123456', 'decoration' => '#aa8822', 'font' => 'Arial',
            'heading' => 'عنوان تجريبي', 'footer' => 'ختام مميز', 'enabled' => 1, 'audience' => 'everyone'];
    }

    private function cv(string $code): array
    {
        return ['template' => $code, 'title' => 'سيرتي الذاتية', 'fields' => [
            'teacher' => 'أحمد', 'job' => 'معلم', 'intro' => 'تعريف', 'education' => 'بكالوريوس',
        ]];
    }

    private function createTemplate(array $overrides = []): object
    {
        $this->actingAs($this->admin)->post(route('templates.store', 'cv'), $overrides + $this->design())->assertSessionHasNoErrors()->assertRedirect();

        return DB::table('document_templates')->latest('id')->first();
    }

    public function test_admin_can_view_create_and_edit_each_kind_and_teachers_cannot_manage_templates(): void
    {
        $this->assertDatabaseCount('document_templates', 12);
        $this->actingAs($this->teacher)->get(route('templates.index'))->assertForbidden();
        $this->post(route('templates.store', 'cv'), $this->design())->assertForbidden();
        $this->patch(route('templates.toggle', ['cv', 1]), ['revision' => 1, 'enabled' => 0])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => Role::Owner]))->get(route('templates.index'))->assertOk()->assertSee('مكتبة القوالب');
        $this->actingAs($this->admin)->get('/admin/document-templates/exam/create')->assertNotFound();
        foreach (DocumentTemplates::KINDS as $kind) {
            $this->get(route('templates.index', ['kind' => $kind]))->assertOk()->assertSee('كلاسيكي');
            $this->get(route('templates.create', $kind))->assertOk()->assertSee('معاينة مباشرة')->assertSee('data-template-preview', false);
            $this->post(route('templates.store', $kind), $this->design())->assertSessionHasNoErrors()->assertRedirect(route('templates.index', ['kind' => $kind]));
            $id = DB::table('document_templates')->where('kind', $kind)->max('id');
            $this->get(route('templates.edit', [$kind, $id]))->assertOk()->assertSee('عنوان تجريبي')->assertSee('ختام مميز');
            $this->put(route('templates.update', [$kind, $id]), ['revision' => 1, 'name' => 'نموذج جديد'] + $this->design())->assertSessionHasNoErrors();
            $this->assertDatabaseHas('document_templates', ['id' => $id, 'name' => 'نموذج جديد', 'revision' => 2]);
        }
        $this->assertDatabaseCount('document_templates', 16);
    }

    public function test_invalid_styles_plans_and_stale_changes_are_rejected(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('templates.store', 'cv'), ['name' => 'عصري', 'layout' => 'bad', 'font' => 'url(bad)', 'accent' => '#fff;bad', 'audience' => 'plans'] + $this->design())
            ->assertSessionHasErrors(['name', 'layout', 'font', 'accent', 'plans']);
        $this->post(route('templates.store', 'cv'), ['audience' => 'plans', 'plans' => [99999]] + $this->design())->assertSessionHasErrors('plans.0');
        $row = $this->createTemplate();
        $this->get(route('templates.edit', ['report', $row->id]))->assertNotFound();
        $this->patch(route('templates.toggle', ['cv', $row->id]), ['revision' => 22, 'enabled' => 0])->assertSessionHasErrors('revision');
        $this->assertDatabaseHas('document_templates', ['id' => $row->id, 'enabled' => true]);
    }

    public function test_plan_template_requires_an_active_subscription_and_the_underlying_service(): void
    {
        $row = $this->createTemplate(['audience' => 'plans', 'plans' => [$this->plan->id]]);
        $this->get(route('templates.index'))->assertOk()->assertSee($this->plan->name);
        $create = route('tools.create', 'cv');
        $save = route('tools.store', 'cv');
        $this->actingAs($this->teacher)->get(route('teacher.plans'))->assertOk()->assertSee('قالب سيرة ذاتية · التفوق');
        $this->get($create)->assertOk()->assertDontSee($row->code);
        $this->post($save, $this->cv($row->code))->assertSessionHasErrors('template');
        $other = Invoice::factory()->for($this->teacher)->create(['status' => 'paid']);
        Subscription::factory()->for($other)->create();
        $this->post($save, $this->cv($row->code))->assertSessionHasErrors('template');
        $bill = Invoice::factory()->for($this->teacher)->for($this->plan)->create(['status' => 'paid']);
        $sub = Subscription::factory()->for($bill)->create();
        $this->get($create)->assertOk()->assertSee($row->code);
        $this->post($save, $this->cv($row->code))->assertSessionHasNoErrors();
        $url = route('tools.show', ['cv', DB::table('teacher_documents')->value('id')]);
        $sub->forceFill(['suspended_at' => now()])->save();
        $this->get($url)->assertOk()->assertSee('ختام مميز');
        $this->get($url.'/edit')->assertOk()->assertSee('لم يعد القالب السابق متاحًا');
        $this->put($url, $this->cv($row->code))->assertSessionHasErrors('template');
        $this->put($url, $this->cv('saved'))->assertSessionHasErrors('template');
        $sub->forceFill(['suspended_at' => null])->save();
        $this->actingAs($this->admin)->patch(route('services.toggle', 'cv'), ['revision' => 1, 'enabled' => 0])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($create)->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->get(route('teacher.plans'))->assertDontSee('قالب سيرة ذاتية · التفوق');
    }

    public function test_saving_a_new_design_preserves_existing_work_and_disabling_it_prevents_reuse(): void
    {
        $row = $this->createTemplate();
        $save = route('tools.store', 'cv');
        $this->actingAs($this->teacher)->post($save, $this->cv($row->code))->assertSessionHasNoErrors();
        $url = route('tools.show', ['cv', DB::table('teacher_documents')->value('id')]);
        $this->get(route('tools.list', 'cv'))->assertOk()->assertSee('التفوق');
        $this->get($url)->assertOk()->assertSee('#123456')->assertSee('ختام مميز');
        $this->actingAs($this->admin)->put(route('templates.update', ['cv', $row->id]), ['revision' => 1, 'footer' => 'تصميم جديد', 'accent' => '#101010'] + $this->design())->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($url)->assertSee('ختام مميز')->assertDontSee('تصميم جديد');
        $this->get($url.'/edit')->assertOk()->assertSee('النسخة المحفوظة');
        $this->put($url, $this->cv('saved'))->assertSessionHasNoErrors();
        $this->get($url)->assertSee('ختام مميز');
        $this->put($url, $this->cv($row->code))->assertSessionHasNoErrors();
        $this->get($url)->assertSee('تصميم جديد')->assertDontSee('ختام مميز');
        $this->actingAs($this->admin)->patch(route('templates.toggle', ['cv', $row->id]), ['enabled' => 0, 'revision' => 2])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->post($save, $this->cv($row->code))->assertSessionHasErrors('template');
        $this->post($save, $this->cv('saved'))->assertSessionHasErrors('template');
        $this->get($url)->assertOk()->assertSee('تصميم جديد');
    }

    public function test_legacy_documents_keep_their_original_appearance_and_template_codes_are_scoped_by_kind(): void
    {
        $id = DB::table('teacher_documents')->insertGetId(['user_id' => $this->teacher->id, 'kind' => 'cv', 'title' => 'وثيقة سابقة', 'template' => 'modern',
            'data' => json_encode(['fields' => $this->cv('modern')['fields']]), 'created_at' => now(), 'updated_at' => now()]);
        $builtin = DB::table('document_templates')->where(['kind' => 'cv', 'code' => 'modern'])->first();
        $this->actingAs($this->admin)->put(route('templates.update', ['cv', $builtin->id]), ['revision' => 1, 'name' => 'محدث', 'audience' => 'subscribers'] + $this->design())->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get(route('tools.show', ['cv', $id]))->assertOk()->assertSee('#006C35')->assertDontSee('ختام مميز');
        $this->post(route('tools.store', 'cv'), $this->cv('modern'))->assertSessionHasErrors('template');
        $this->get(route('tools.create', 'certificate'))->assertOk()->assertSee('value="modern"', false);
        $this->assertDatabaseCount('teacher_documents', 1);
    }
}
