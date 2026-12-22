<?php

namespace Tests\Feature;

use App\Models\CourseFile;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-30 12:00:00');
        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->teacher = User::factory()->create();
    }

    private function invoice(array $overrides = []): Invoice
    {
        return Invoice::factory()->for($this->teacher)->create([
            'status' => 'paid', 'mode' => 'live', 'amount' => 12345, 'gateway' => 'tap', 'paid_at' => now(),
            ...$overrides,
        ]);
    }

    public function test_reports_are_only_available_to_active_administrators_and_owners(): void
    {
        $this->get('/admin/reports')->assertRedirect('/login');
        $this->actingAs($this->teacher)->get('/teacher')->assertDontSee('/admin/reports');
        $this->get('/admin/reports')->assertForbidden();
        foreach ([$this->admin, User::factory()->create(['role' => Role::Owner])] as $staff) {
            $this->actingAs($staff)->get('/admin')->assertOk()->assertSee('/admin/reports');
            $this->get('/admin/reports')->assertOk()->assertSee('التقارير والإحصائيات')
                ->assertSee('لا توجد بيانات لهذا المؤشر')->assertSee('الملفات الأكثر مشاهدة')
                ->assertViewHas('filters', fn ($filters) => $filters['from'] === '2026-09-01' && $filters['mode'] === 'live');
        }
    }

    public function test_revenue_is_grouped_by_payment_date_and_excludes_tests_refunds_and_unpaid_invoices(): void
    {
        $this->invoice(['plan_name' => 'باقة أولى', 'paid_at' => '2026-09-01 00:00:00', 'created_at' => '2026-08-30 12:00:00']);
        $this->invoice(['plan_name' => 'باقة ثانية', 'amount' => 555, 'gateway' => 'moyasar', 'paid_at' => '2026-09-02 23:59:59']);
        $this->invoice(['plan_name' => 'تجربة', 'mode' => 'test']);
        foreach (['refunded', 'pending', 'canceled', 'expired'] as $status) {
            $this->invoice(['status' => $status, 'plan_name' => 'طلب مستبعد', 'paid_at' => '2026-09-02 12:00:00']);
        }
        $this->invoice(['paid_at' => '2026-08-31 23:59:59']);
        $this->invoice(['paid_at' => '2026-09-03 00:00:00']);
        $this->invoice(['mode' => 'test', 'paid_at' => '2026-09-02 09:00:00']);
        $report = $this->actingAs($this->admin)->get('/admin/reports?from=2026-09-01&to=2026-09-02')->assertOk()
            ->assertSee('129.00')->assertSeeInOrder(['باقة أولى', 'باقة ثانية'])->assertDontSee('طلب مستبعد')->assertDontSee('تجربة');
        $this->assertEquals(12900, $report['totals']['revenue']);
        $this->assertEquals([12345, 555], array_column($report['trend']['points'], 'value'));
        $this->assertEquals(12345, $report['gateways']['tap']->amount);
        $this->assertEquals(555, $report['gateways']['moyasar']->amount);
        $this->get('/admin/reports?mode=test')->assertOk()->assertSee('مدفوعات واشتراكات تجريبية')
            ->assertDontSee('باقة أولى')->assertViewHas('totals', fn ($totals) => $totals['revenue'] == 24690);
    }

    public function test_teacher_accounts_logins_and_paid_subscription_states_use_separate_scopes(): void
    {
        $old = User::factory()->create(['is_active' => false, 'created_at' => '2026-06-01']);
        foreach ([[$this->teacher, 'success'], [$this->teacher, 'remembered'], [$this->admin, 'success'], [$old, 'failed']] as [$user,$result]) {
            DB::table('login_events')->insert(['user_id' => $user->id, 'label' => 'Chrome', 'result' => $result, 'created_at' => now()]);
        }
        foreach ([
            ['ends_on' => '2026-10-07'], ['ends_on' => '2026-10-08'], ['suspended_at' => now()],
            ['starts_on' => '2026-09-01', 'ends_on' => '2026-09-29'],
        ] as $data) {
            Subscription::factory()->for($this->invoice())->create($data);
        }
        Subscription::factory()->for($this->invoice(['status' => 'refunded']))->create();
        Subscription::factory()->for($this->invoice(['mode' => 'test']))->create();
        $response = $this->actingAs($this->admin)->get('/admin/reports?metric=subscriptions')->assertOk();
        $this->assertEquals(2, $response['accounts']->total);
        $this->assertEquals(1, $response['accounts']->active);
        $this->assertEquals(1, $response['logins']);
        $this->assertEquals(1, $response['totals']['teachers']);
        $this->assertEquals(4, $response['totals']['subscriptions']);
        $this->assertEquals(['active' => 2, 'subscribers' => 1, 'ending' => 1, 'expired' => 1, 'suspended' => 1], (array) $response['subscriptions']);
        $this->get('/admin/reports?from=2026-09-01&to=2026-09-02')->assertOk()
            ->assertViewHas('subscriptions', fn ($current) => $current->active === 2)
            ->assertViewHas('totals', fn ($period) => $period['subscriptions'] === 0);
    }

    public function test_file_rankings_count_repeat_actions_and_survive_history_clearing(): void
    {
        Storage::fake('local');
        [$first,$second] = CourseFile::factory()->count(2)->create(['is_free' => true]);
        $this->actingAs($this->teacher);
        foreach ([$first, $second] as $file) {
            Storage::disk('local')->put($file->path, "%PDF-1.4\n%%EOF\n");
            $base = '/teacher/courses/'.$file->course_id.'/files/'.$file->id;
            $this->get($base.'/preview')->assertOk();
            $this->get($base.'/inline')->assertOk();
            $this->get($base.'/download')->assertDownload();
            $this->get($base.($file === $first ? '/preview' : '/download'))->assertOk();
        }
        $this->get('/teacher/courses/'.$first->course_id)->assertOk();
        $this->delete('/teacher/history')->assertRedirect();
        $this->delete('/teacher/downloads')->assertRedirect();
        $this->assertDatabaseCount('teacher_views', 0);
        $this->assertDatabaseCount('teacher_downloads', 0);
        $this->assertDatabaseCount('file_daily_stats', 2);
        DB::table('file_daily_stats')->insert(['course_file_id' => $first->id, 'activity_date' => '2026-08-01', 'downloads' => 50]);
        $report = $this->actingAs($this->admin)->get('/admin/reports?metric=previews')->assertOk()
            ->assertSee($first->name)->assertSee($second->name)->assertSee($first->course->name);
        $this->assertEquals([$first->id, $second->id], $report['rankings']['previews']->pluck('course_file_id')->all());
        $this->assertEquals([$second->id, $first->id], $report['rankings']['downloads']->pluck('course_file_id')->all());
        $this->assertEquals(3, $report['totals']['previews']);
        $this->assertEquals(3, $report['totals']['downloads']);
        $first->delete();
        $this->get('/admin/reports?metric=downloads')->assertOk()->assertSee('ملف محذوف')->assertDontSee($first->name);
    }

    public function test_denied_and_head_requests_are_not_activity(): void
    {
        Storage::fake('local');
        $file = CourseFile::factory()->create(['is_free' => true]);
        Storage::disk('local')->put($file->path, "%PDF-1.4\n%%EOF\n");
        $base = '/teacher/courses/'.$file->course_id.'/files/'.$file->id;
        $this->actingAs($this->teacher)->head($base.'/preview')->assertOk();
        $this->head($base.'/download')->assertOk();
        $file->update(['is_free' => false]);
        $this->get($base.'/download')->assertForbidden();
        $this->get($base.'/preview')->assertForbidden();
        $this->assertDatabaseCount('file_daily_stats', 0);
    }

    public function test_period_buckets_include_empty_days_and_validate_the_filters(): void
    {
        $this->actingAs($this->admin);
        foreach (['2026-09-30' => ['يومي', 1], '2026-07-01' => ['أسبوعي', 14], '2026-01-01' => ['شهري', 9]] as $from => [$label,$size]) {
            $report = $this->get('/admin/reports?from='.$from.'&metric=teachers')->assertOk()->assertSee($label);
            $points = $report['trend']['points'];
            $this->assertCount($size, $points);
            $this->assertSame(1, array_sum(array_column($points, 'value')));
            $this->assertSame('2026-09-30', $points[$size - 1]['to']);
        }
        foreach (['from=2026-02-30' => 'from', 'to=2026-10-01' => 'to', 'from=2026-09-05&to=2026-09-03' => 'to',
            'from=2024-01-01' => 'to', 'metric=unknown' => 'metric', 'mode=all' => 'mode'] as $query => $field) {
            $this->get('/admin/reports?'.$query)->assertSessionHasErrors($field);
        }
    }
}
