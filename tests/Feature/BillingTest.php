<?php

namespace Tests\Feature;

use App\Models\ContentCategory;
use App\Models\CourseFile;
use App\Models\CourseOffering;
use App\Models\CourseUnit;
use App\Models\Invoice;
use App\Models\Lesson;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Plan $plan;

    private CourseOffering $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-02 10:00:00');
        config(['services.payments.mode' => 'test', 'services.tap.secret' => 'sk_test_mock', 'services.moyasar.secret' => 'sk_test_mock', 'app.url' => 'https://school.test']);
        Http::preventStrayRequests();
        $this->teacher = User::factory()->create();
        $this->item = CourseOffering::factory()->create();
        $this->plan = Plan::factory()->create();
        $this->plan->offerings()->attach($this->item);
    }

    private function order(): Invoice
    {
        $response = $this->actingAs($this->teacher)->post(route('teacher.order', $this->plan), ['revision' => 1, 'amount' => 1]);
        $invoice = Invoice::sole();
        $response->assertRedirect(route('billing.show', $invoice));
        $this->assertSame(4990, $invoice->amount);
        $this->assertSame('2026-10-01', $invoice->valid_until);

        return $invoice;
    }

    public function test_owner_can_edit_prices_and_publish_while_admin_only_views_and_old_bills_are_immutable(): void
    {
        $invoice = $this->order();
        $data = ['name' => 'الباقة الفصلية', 'description' => 'وصول للمقرر', 'price' => '78.05', 'days' => 90, 'is_active' => 1, 'offerings' => [$this->item->id]];
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('بوابات الدفع')->assertSee('تاب (Tap)')->assertSee('ميسّر (Moyasar)');
        $this->actingAs($admin)->get('/admin/plans')->assertOk()->assertDontSee('إضافة باقة');
        $this->get('/admin/billing?q='.$invoice->number)->assertOk()->assertSee($invoice->buyer);
        $this->get(route('billing.show', $invoice))->assertOk()->assertDontSee('اختر بوابة الدفع');
        $this->post('/admin/plans', $data)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => Role::Owner]))->get('/admin/plans/create')->assertOk();
        $this->post('/admin/plans', ['price' => '1.009', 'offerings' => []] + $data)->assertSessionHasErrors(['price', 'offerings']);
        $this->post('/admin/plans', $data)->assertRedirect('/admin/plans');
        $this->assertDatabaseHas('plans', ['name' => $data['name'], 'amount' => 7805]);
        $this->get(route('plans.edit', $this->plan))->assertOk()->assertSee('49.90');
        $this->put(route('plans.update', $this->plan), ['name' => 'تعديل', 'offerings' => [CourseOffering::factory()->create()->id]] + $data)->assertRedirect('/admin/plans');
        $this->assertSame(2, $this->plan->refresh()->revision);
        $this->assertSame(4990, $invoice->refresh()->amount);
        $this->assertTrue($invoice->offerings->contains($this->item));
        $this->actingAs($this->teacher)->post(route('teacher.order', $this->plan), ['revision' => 1])->assertSessionHasErrors('plan');
    }

    public function test_checkout_is_private_and_requires_correct_configuration(): void
    {
        config(['services.tap.secret' => null, 'services.moyasar.secret' => 'sk_live_mismatch']);
        $bill = $this->order();
        $this->order();
        $this->get('/teacher')->assertOk()->assertSee('متابعة الطلب');
        $this->get('/teacher/plans')->assertOk()->assertSee('الدفع الإلكتروني غير متاح');
        $this->get('/teacher/subscriptions')->assertOk()->assertSee($bill->number);
        $this->get(route('billing.show', $bill))->assertOk()->assertSee('غير متاحة');
        $this->post(route('billing.pay', $bill), ['gateway' => 'tap'])->assertSessionHasErrors('payment');
        $this->post(route('billing.pay', $bill), ['gateway' => 'other'])->assertSessionHasErrors('gateway');
        $this->actingAs(User::factory()->create())->get(route('billing.show', $bill))->assertForbidden();
        $this->get('/teacher/subscriptions')->assertDontSee($bill->number);
        $this->post(route('billing.pay', $bill), ['gateway' => 'tap'])->assertForbidden();
        $this->post(route('billing.cancel', $bill))->assertForbidden();
        $this->post(route('billing.verify', $bill))->assertForbidden();
        $this->get('/admin/billing')->assertForbidden();
        $this->actingAs($this->teacher)->post(route('billing.cancel', $bill))->assertRedirect();
        $this->assertSame('canceled', $bill->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_tap_verifies_charge_and_only_grants_download_for_active_paid_period(): void
    {
        $this->plan->forceFill(['device_limit' => 3])->save();
        $bill = $this->order();
        $this->get(route('billing.show', $bill))->assertOk()->assertSee('تاب (Tap)')->assertSee('ميسّر (Moyasar)');
        $callback = route('billing.callback', ['tap', $bill->number], false);
        $url = 'https://checkout.tap.company/test';
        $charge = ['id' => 'chg_test_1', 'live_mode' => false, 'amount' => 49.90, 'currency' => 'SAR', 'reference' => ['order' => $bill->number]];
        Http::fake([
            'https://api.tap.company/v2/charges/' => Http::response($charge + ['status' => 'INITIATED', 'transaction' => ['url' => $url]]),
            'https://api.tap.company/v2/charges/chg_test_1' => Http::sequence()
                ->push($charge + ['status' => 'INITIATED'])
                ->push(['amount' => 1, 'status' => 'CAPTURED'] + $charge)
                ->push($charge + ['status' => 'CAPTURED'])->push($charge + ['status' => 'CAPTURED']),
        ]);
        $this->post(route('billing.pay', $bill), ['gateway' => 'tap'])->assertRedirect($url);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['amount'] === 49.9 && $r['post']['url'] === 'https://school.test'.$callback && $r['reference']['idempotent'] === $bill->number);
        $this->get(route('billing.show', $bill))->assertOk()->assertDontSee('ميسّر (Moyasar)');
        $this->post(route('billing.pay', $bill), ['gateway' => 'moyasar'])->assertSessionHasErrors('payment');
        $this->get(route('billing.return', $bill).'?tap_id=chg_other')->assertSessionHasErrors('payment');
        $this->postJson($callback, ['id' => 'wrong'])->assertNotFound();
        $this->postJson('/payments/moyasar/callback/'.$bill->number, $charge)->assertNotFound();
        $this->postJson($callback, $charge + ['status' => 'CAPTURED'])->assertNoContent();
        $this->postJson($callback, $charge)->assertStatus(503);
        $this->assertDatabaseCount('subscriptions', 0);
        $download = $this->paidFile();
        $this->get($download)->assertForbidden();
        $this->postJson($callback, $charge)->assertNoContent();
        $this->get(route('billing.return', $bill).'?tap_id=chg_test_1')->assertRedirect(route('billing.show', $bill));
        $this->assertSame('paid', $bill->refresh()->status);
        $subscription = Subscription::sole();
        $this->assertSame(3, $subscription->device_limit);
        $this->get($download)->assertOk();
        $this->get(route('billing.show', $bill))->assertOk()->assertSee('الاشتراك نشط');
        $this->post(route('teacher.order', $this->plan), ['revision' => 1])->assertSessionHasErrors('plan');
        $owner = User::factory()->create(['role' => Role::Owner]);
        $toggle = route('subscriptions.toggle', $subscription);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->put($toggle, ['suspend' => 1])->assertForbidden();
        $this->actingAs($owner)->get(route('billing.show', $bill))->assertSee('إيقاف الاشتراك');
        $this->put($toggle, ['suspend' => 1])->assertRedirect();
        $this->actingAs($this->teacher)->get($download)->assertForbidden();
        $this->actingAs($owner)->put($toggle, ['suspend' => 0])->assertRedirect();
        $this->actingAs($this->teacher)->get($download)->assertOk();
        config(['services.payments.mode' => 'live']);
        $this->get($download)->assertForbidden();
        config(['services.payments.mode' => 'test']);
        $this->travelTo('2026-10-02');
        $this->get($download)->assertForbidden();
    }

    private function paidFile(): string
    {
        Storage::fake('local');
        $course = $this->item->course;
        $unit = CourseUnit::factory()->for($course)->create();
        $file = CourseFile::factory()->for($course)->create([
            'content_category_id' => ContentCategory::factory()->for($course)->create()->id,
            'lesson_id' => Lesson::factory()->for($course)->create(['course_unit_id' => $unit->id])->id,
            'term_id' => $this->item->term_id, 'is_free' => false,
        ]);
        Storage::disk('local')->put($file->path, 'paid content');

        return route('teacher.download', [$course, $file]);
    }

    public function test_moyasar_uses_halala_reuses_checkout_and_reconciles_missing_callback_and_refund(): void
    {
        $bill = $this->order();
        $id = (string) Str::uuid();
        $url = 'https://checkout.moyasar.com/invoices/'.$id;
        $data = ['id' => $id, 'amount' => 4990, 'currency' => 'SAR', 'url' => $url];
        Http::fake([
            'https://api.moyasar.com/v1/invoices' => Http::response($data + ['status' => 'initiated']),
            'https://api.moyasar.com/v1/invoices/'.$id => Http::sequence()
                ->push($data + ['status' => 'initiated'])->push($data + ['status' => 'paid'])->push($data + ['status' => 'refunded']),
        ]);
        $this->post(route('billing.pay', $bill), ['gateway' => 'moyasar'])->assertRedirect($url);
        $this->post(route('billing.pay', $bill), ['gateway' => 'moyasar'])->assertRedirect($url);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['amount'] === 4990 && $r['callback_url'] === 'https://school.test/payments/moyasar/callback/'.$bill->number);
        Http::assertSentCount(2);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->artisan('billing:sync')->assertSuccessful();
        $this->assertTrue($this->teacher->activeCourseAccess()->has($this->item->course_id));
        $this->postJson('/payments/moyasar/callback/'.$bill->number, ['id' => $id])->assertNoContent();
        $this->assertSame('refunded', $bill->refresh()->status);
        $this->assertTrue($this->teacher->activeCourseAccess()->isEmpty());
    }

    public function test_unpaid_order_expires_and_term_limits_duration(): void
    {
        $this->travelTo('2026-12-30 10:00:00');
        $this->actingAs($this->teacher)->get('/teacher/plans')->assertSee('2026-12-31');
        $this->post(route('teacher.order', $this->plan), ['revision' => 1])->assertRedirect();
        $bill = Invoice::sole();
        $this->assertSame('2026-12-31', $bill->valid_until);
        $this->travel(31)->minutes();
        $this->artisan('billing:sync')->assertSuccessful();
        $this->assertSame('expired', $bill->refresh()->status);
        $this->post(route('billing.pay', $bill), ['gateway' => 'tap'])->assertRedirect(route('billing.show', $bill));
        Http::assertNothingSent();
    }

    public function test_declined_tap_payment_releases_the_order_for_another_attempt(): void
    {
        $bill = $this->order();
        $data = ['id' => 'chg_failed', 'live_mode' => false, 'amount' => 49.9, 'currency' => 'SAR', 'reference' => ['order' => $bill->number]];
        Http::fake(['https://api.tap.company/v2/charges*' => Http::sequence()
            ->push($data + ['status' => 'INITIATED', 'transaction' => ['url' => 'https://checkout.tap.company/pay']])
            ->push($data + ['status' => 'DECLINED'])]);
        $this->post(route('billing.pay', $bill), ['gateway' => 'tap'])->assertRedirect('https://checkout.tap.company/pay');
        $this->post(route('billing.verify', $bill))->assertRedirect(route('billing.show', $bill));
        $this->assertSame('canceled', $bill->refresh()->status);
        $this->get(route('billing.show', $bill))->assertSee('طلب اشتراك جديد');
        $this->post(route('teacher.order', $this->plan), ['revision' => 1])->assertRedirect();
        $this->assertDatabaseCount('invoices', 2);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_staff_and_teacher_can_filter_invoices_by_gateway_and_payment_status(): void
    {
        $tap = Invoice::factory()->for($this->teacher)->create(['gateway' => 'tap', 'provider_id' => 'chg_test', 'status' => 'paid']);
        $moyasar = Invoice::factory()->for($this->teacher)->create(['gateway' => 'moyasar', 'provider_id' => (string) Str::uuid()]);
        $this->actingAs($this->teacher)->get('/teacher/subscriptions?gateway=tap&status=paid')
            ->assertOk()->assertSee($tap->number)->assertDontSee($moyasar->number);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get('/admin/billing?gateway=moyasar')
            ->assertOk()->assertSee($moyasar->number)->assertDontSee($tap->number);
    }

    public function test_checkout_rejects_an_untrusted_link_or_mismatched_currency(): void
    {
        $bill = $this->order();
        $id = (string) Str::uuid();
        Http::fake(['https://api.moyasar.com/v1/invoices' => Http::sequence()
            ->push(['id' => $id, 'amount' => 4990, 'currency' => 'SAR', 'url' => 'https://checkout.moyasar.com.example.org/test'])
            ->push(['id' => $id, 'amount' => 4990, 'currency' => 'USD', 'url' => 'https://checkout.moyasar.com/test'])]);
        foreach (range(1, 2) as $attempt) {
            $this->post(route('billing.pay', $bill), ['gateway' => 'moyasar'])->assertSessionHasErrors('payment');
            $this->assertNull($bill->refresh()->provider_id);
        }
        $this->assertTrue($this->teacher->activeCourseAccess()->isEmpty());
    }
}
