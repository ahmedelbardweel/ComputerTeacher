<?php

namespace Tests\Feature;

use App\Models\CourseFile;
use App\Models\CourseOffering;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Role;
use App\Services\Checkout;
use App\Services\PaymentGateway;
use App\Services\PaymentGateways;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubscriptionMarketingTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $owner;

    private Plan $plan;

    private CourseOffering $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-02 10:00:00');
        config(['services.payments.mode' => 'test']);
        Http::preventStrayRequests();
        $this->teacher = User::factory()->create();
        $this->owner = User::factory()->create(['role' => Role::Owner]);
        $this->item = CourseOffering::factory()->create();
        $this->plan = Plan::factory()->create(['amount' => 10000, 'trial_days' => 7]);
        $this->plan->offerings()->attach($this->item);
    }

    private function paid(): Invoice
    {
        $bill = Invoice::factory()->for($this->teacher)->for($this->plan)->create(['status' => 'paid', 'provider_id' => 'charge1', 'paid_at' => now()]);
        $bill->offerings()->attach($this->item, ['label' => $this->item->label()]);
        Subscription::factory()->for($bill)->create(['device_limit' => 1]);

        return $bill;
    }

    private function verify(Invoice $bill, string $status): void
    {
        $provider = $this->createStub(PaymentGateway::class);
        $provider->method('verify')->willReturn($status);
        $gateway = $this->createStub(PaymentGateways::class);
        $gateway->method('forInvoice')->willReturn($provider);
        $checkout = app()->makeWith(Checkout::class, ['gateway' => $gateway]);
        $bill->forceFill(['provider_id' => 'ref'.$bill->id])->save();
        $checkout->refresh($bill);
    }

    public function test_discount_limits_best_offer_tax_rounding_and_immutable_snapshot(): void
    {
        $data = ['name' => 'عرض الخريف', 'type' => 'percent', 'value' => '10', 'starts_on' => '2026-09-01', 'ends_on' => '2026-09-30'];
        $this->actingAs($this->owner)->get('/admin/marketing')->assertOk();
        $this->post('/admin/promotions', $data)->assertSessionHasNoErrors();
        $this->post('/admin/promotions', ['code' => 'SALE20', 'value' => '20', 'type' => 'fixed', 'usage_limit' => 1] + $data)->assertSessionHasNoErrors();
        $this->post('/admin/promotions', ['code' => 'PAST', 'ends_on' => '2026-09-01'] + $data)->assertSessionHasNoErrors();
        $tax = ['enabled' => 1, 'seller' => 'مدرسة اختبار', 'address' => 'الرياض', 'vat' => '123456789', 'method' => 'exclusive', 'rate' => 15];
        $this->put('/admin/tax-settings', $tax)->assertSessionHasNoErrors();
        $this->get('/admin/marketing')->assertOk()->assertSee('SALE20')->assertSee('مدرسة اختبار');
        $order = route('teacher.order', $this->plan);
        $this->actingAs($this->teacher)->get('/teacher/plans')->assertOk()->assertSee('103.50');
        $this->post($order, ['revision' => 1, 'coupon' => 'PAST'])->assertSessionHasErrors('coupon');
        $this->post($order, ['revision' => 1, 'coupon' => 'sale20', 'amount' => 1])->assertRedirect();
        $bill = Invoice::sole();
        $this->assertEquals(9200, $bill->amount);
        $this->assertEquals(1200, $bill->pricing['tax']);
        $this->assertEquals(2000, $bill->pricing['discount']);
        $this->get(route('billing.show', $bill))->assertOk()->assertSee('SALE20')->assertSee('92.00');
        $this->actingAs($this->owner)->put('/admin/tax-settings', ['method' => 'inclusive'] + $tax);
        $other = User::factory()->create();
        $this->actingAs($other)->post($order, ['revision' => 1, 'coupon' => 'SALE20'])->assertSessionHasErrors('coupon');
        $this->actingAs($this->teacher)->post(route('billing.cancel', $bill))->assertRedirect();
        $this->actingAs($other)->post($order, ['revision' => 1, 'coupon' => 'SALE20'])->assertRedirect();
        $second = Invoice::latest('id')->first();
        $this->assertEquals(8000, $second->amount);
        $this->assertEquals(1043, $second->pricing['tax']);
        $this->assertEquals(9200, $bill->refresh()->amount);
    }

    public function test_one_free_trial_per_teacher_and_paid_renewal_preserves_remaining_time(): void
    {
        $order = route('teacher.order', $this->plan);
        $this->actingAs($this->teacher)->post($order, ['revision' => 1, 'kind' => 'trial'])->assertRedirect();
        $trial = Invoice::sole();
        $this->assertEquals(0, $trial->amount);
        $this->assertEquals('2026-09-08', $trial->subscription->ends_on);
        $this->assertTrue($this->teacher->activeCourseAccess()->has($this->item->course_id));
        $this->get(route('billing.show', $trial))->assertOk()->assertSee('تجديد الاشتراك');
        $this->post($order, ['revision' => 1, 'kind' => 'trial'])->assertSessionHasErrors('plan');
        $path = route('teacher.extend', $trial);
        $this->post($path, ['kind' => 'renewal', 'revision' => 1])->assertRedirect();
        $renewal = Invoice::where('kind', 'renewal')->sole();
        $this->verify($renewal, 'paid');
        $this->assertEquals('2026-09-09', $renewal->subscription->starts_on);
        $this->assertEquals('2026-10-08', $renewal->subscription->ends_on);
        $this->assertEquals('مجدول', $renewal->subscription->state());
        $this->post($path, ['kind' => 'renewal', 'revision' => 1])->assertSessionHasErrors('plan');
        $this->travel(8)->days();
        $this->assertEquals('نشط', $renewal->subscription->state());
        $this->travel(40)->days();
        $this->post($order, ['revision' => 1, 'kind' => 'trial'])->assertSessionHasErrors('plan');
        Http::assertNothingSent();
    }

    public function test_addon_is_priced_by_owner_and_shares_the_existing_device_limit_and_expiry(): void
    {
        Storage::fake('local');
        $parent = $this->paid();
        $extra = CourseOffering::factory()->create();
        $this->actingAs($this->owner)->put('/admin/addon-prices', ['offering' => $extra->id, 'price' => '12.50'])->assertSessionHasNoErrors();
        $data = ['revision' => 1, 'offering' => $extra->id, 'kind' => 'addon', 'price' => '0.01'];
        $this->actingAs(User::factory()->create())->post(route('teacher.extend', $parent), $data)->assertNotFound();
        $this->actingAs($this->teacher)->get(route('billing.show', $parent))->assertOk()->assertSee('إضافة مقرر')->assertSee('12.50');
        $this->post(route('teacher.extend', $parent), $data)->assertRedirect();
        $addon = Invoice::where('kind', 'addon')->sole();
        $this->assertEquals(1250, $addon->amount);
        $this->assertEquals($parent->subscription->ends_on, $addon->valid_until);
        $this->assertFalse($this->teacher->activeCourseAccess()->has($extra->course_id));
        $this->verify($addon, 'paid');
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertTrue($this->teacher->activeCourseAccess()->has($extra->course_id));
        $file = CourseFile::factory()->for($extra->course)->create(['term_id' => $extra->term_id, 'is_free' => false]);
        Storage::disk('local')->put($file->path, 'test');
        $this->get(route('teacher.download', [$extra->course_id, $file]))->assertDownload();
        $this->assertDatabaseHas('subscription_devices', ['subscription_id' => $parent->subscription->id]);
        $this->post(route('teacher.extend', $parent), $data)->assertSessionHasErrors('offering');
        $parent->subscription->forceFill(['suspended_at' => now()])->save();
        $this->assertFalse($this->teacher->activeCourseAccess()->has($extra->course_id));
        $parent->subscription->forceFill(['suspended_at' => null])->save();
        $this->verify($addon->refresh(), 'refunded');
        $this->assertFalse($this->teacher->activeCourseAccess()->has($extra->course_id));
        $this->assertTrue($this->teacher->activeCourseAccess()->has($this->item->course_id));
    }

    public function test_refund_approval_does_not_change_payment_until_gateway_confirmation(): void
    {
        $bill = $this->paid();
        $path = route('teacher.refund', $bill);
        $data = ['reason' => 'طلب استرداد قيمة الاشتراك'];
        $this->actingAs(User::factory()->create())->post($path, $data)->assertNotFound();
        $this->actingAs($this->teacher)->post($path, $data)->assertRedirect();
        $this->post($path, $data)->assertSessionHasErrors('reason');
        $this->get('/admin/refunds')->assertForbidden();
        $id = DB::table('refund_requests')->sole()->id;
        $decision = ['status' => 'approved', 'response' => 'تمت الموافقة'];
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get('/admin/refunds')->assertOk()->assertSee($data['reason']);
        $this->put('/admin/refunds/'.$id, $decision)->assertForbidden();
        $this->get('/admin/marketing')->assertForbidden();
        $this->actingAs($this->owner)->put('/admin/refunds/'.$id, $decision)->assertRedirect();
        $this->assertEquals('paid', $bill->refresh()->status);
        $this->assertNull($bill->subscription->suspended_at);
        $this->actingAs($this->teacher)->get(route('billing.show', $bill))->assertSee('تمت الموافقة');
        $this->verify($bill, 'refunded');
        $this->assertDatabaseHas('refund_requests', ['status' => 'completed', 'invoice_id' => $bill->id]);
        $this->assertEquals('موقوف', $bill->subscription()->first()->state());
    }
}
