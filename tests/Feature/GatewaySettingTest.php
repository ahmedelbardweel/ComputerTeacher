<?php

namespace Tests\Feature;

use App\Models\CourseOffering;
use App\Models\GatewaySetting;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\User;
use App\Role;
use App\Services\PaymentGateways;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class GatewaySettingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-02 10:00:00');
        config(['services.payments.mode' => 'test', 'services.tap.secret' => null, 'services.tap.merchant_id' => null,
            'services.moyasar.secret' => null, 'app.url' => 'https://school.test']);
        Http::preventStrayRequests();
        $this->owner = User::factory()->create(['role' => Role::Owner]);
    }

    public function test_only_owner_can_see_the_settings_or_submit_changes(): void
    {
        $url = route('gateways.index');
        $this->get($url)->assertRedirect(route('login'));
        foreach ([Role::Teacher, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get($role === Role::Teacher ? '/teacher' : '/admin')->assertOk()->assertDontSee($url);
            $this->get($url)->assertForbidden();
            $this->put(route('gateways.update', 'tap'), ['test_secret' => 'sk_test_hidden', 'mode' => 'test', 'enabled' => 1])->assertForbidden();
        }
        $this->actingAs($this->owner)->get('/admin')->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertSee('حفظ إعدادات تاب')->assertSee('حفظ إعدادات ميسّر')->assertSee('تحصيل حقيقي');
        $this->put('/admin/payment-gateways/other', [])->assertNotFound();
        $this->assertDatabaseCount('gateway_settings', 0);
    }

    public function test_keys_are_encrypted_hidden_and_kept_when_saving_empty_values(): void
    {
        $this->actingAs($this->owner);
        $data = ['enabled' => 1, 'mode' => 'test', 'merchant_id' => 'm_123', 'test_secret' => 'sk_test_private123', 'live_secret' => 'sk_live_private456'];
        $this->put(route('gateways.update', 'tap'), $data)->assertRedirect(route('gateways.index'));
        $stored = DB::table('gateway_settings')->sole();
        $setting = GatewaySetting::sole();
        $response = $this->get(route('gateways.index'))->assertOk()->assertSee('محفوظ')->assertSee('m_123');
        foreach (['test_secret', 'live_secret'] as $key) {
            $this->assertSame($data[$key], $setting->$key);
            $this->assertStringNotContainsString($data[$key], $stored->$key);
            $this->assertArrayNotHasKey($key, $setting->toArray());
            $response->assertDontSee($data[$key]);
            $this->assertStringNotContainsString($data[$key], DB::table('account_events')->sole()->action);
        }
        $this->put(route('gateways.update', 'tap'), ['enabled' => 0, 'mode' => 'test', 'test_secret' => '', 'live_secret' => ''])->assertRedirect();
        $this->assertSame($data['test_secret'], $setting->refresh()->test_secret);
        $this->assertSame($data['live_secret'], $setting->live_secret);
        $this->assertFalse($setting->enabled);
        $this->put(route('gateways.update', 'tap'), ['enabled' => 1, 'mode' => 'test', 'test_secret' => 'sk_test_new'])->assertRedirect();
        $this->assertSame('sk_test_new', $setting->refresh()->test_secret);
        $this->assertSame($data['live_secret'], $setting->live_secret);
        Http::assertNothingSent();
    }

    public function test_invalid_secrets_are_never_flashed_and_missing_keys_block_activation(): void
    {
        $this->actingAs($this->owner);
        $url = route('gateways.update', 'moyasar');
        $this->from(route('gateways.index'))->put($url, ['mode' => 'live', 'enabled' => 1, 'test_secret' => 'sk_live_wrongkey', 'live_secret' => 'sk_test_wrongkey'])
            ->assertSessionHasErrors(['live_secret', 'test_secret'])->assertSessionMissing('_old_input.test_secret')->assertSessionMissing('_old_input.live_secret');
        $this->get(route('gateways.index'))->assertOk()->assertDontSee('sk_live_wrongkey')->assertDontSee('sk_test_wrongkey');
        $this->put($url, ['mode' => 'live', 'enabled' => 1, 'test_secret' => 'sk_test_only'])->assertSessionHasErrors('mode')->assertSessionMissing('_old_input.test_secret');
        $this->put($url, ['mode' => 'test', 'enabled' => 1, 'merchant_id' => '100'])->assertSessionHasErrors('merchant_id');
        $this->put(route('gateways.update', 'tap'), ['mode' => 'test', 'enabled' => 0, 'merchant_id' => 'sk_live_mistake'])->assertSessionHasErrors('merchant_id')->assertSessionMissing('_old_input.merchant_id');
        $this->assertDatabaseCount('gateway_settings', 0);
        $this->assertDatabaseCount('account_events', 0);
    }

    public function test_independent_settings_control_checkout_and_existing_payment_can_be_verified_after_switch(): void
    {
        $teacher = User::factory()->create();
        $plan = Plan::factory()->create();
        $plan->offerings()->attach(CourseOffering::factory()->create());
        $this->actingAs($this->owner);
        $url = route('gateways.update', 'tap');
        $this->put($url, ['mode' => 'test', 'enabled' => 1, 'merchant_id' => 'M123', 'test_secret' => 'sk_test_for_tap', 'live_secret' => 'sk_live_for_tap'])->assertRedirect();
        $this->put(route('gateways.update', 'moyasar'), ['mode' => 'test', 'enabled' => 1, 'test_secret' => 'sk_test_for_moyasar'])->assertRedirect();
        $this->actingAs($teacher)->post(route('teacher.order', $plan), ['revision' => 1])->assertRedirect();
        $bill = Invoice::sole();
        $this->get(route('billing.show', $bill))->assertSee('تاب (Tap)')->assertSee('ميسّر (Moyasar)');
        $data = ['id' => 'chg_example', 'currency' => 'SAR', 'amount' => 49.9, 'live_mode' => false, 'reference' => ['order' => $bill->number]];
        Http::fake(['https://api.tap.company/v2/charges*' => Http::sequence()
            ->push($data + ['status' => 'INITIATED', 'transaction' => ['url' => 'https://checkout.tap.company/test']])
            ->push($data + ['status' => 'CAPTURED'])]);
        $this->post(route('billing.pay', $bill), ['gateway' => 'tap'])->assertRedirect('https://checkout.tap.company/test');
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer sk_test_for_tap') && $r['merchant']['id'] === 'M123');
        $this->actingAs($this->owner)->put($url, ['mode' => 'live', 'enabled' => 0])->assertRedirect();
        $this->assertSame(['moyasar'], array_keys(app(PaymentGateways::class)->available()));
        $this->actingAs($teacher)->post(route('billing.pay', $bill), ['gateway' => 'tap'])->assertSessionHasErrors('payment');
        $this->get(route('billing.show', $bill))->assertOk()->assertSee('بوابة هذه العملية متوقفة');
        Http::assertSentCount(1);
        $this->postJson('/payments/tap/callback/'.$bill->number, ['id' => 'chg_example'])->assertNoContent();
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r->hasHeader('Authorization', 'Bearer sk_test_for_tap'));
        $this->assertSame('paid', $bill->refresh()->status);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_live_mode_requires_production_https_and_does_not_mix_modes_or_use_a_test_key(): void
    {
        $this->actingAs($this->owner);
        $this->put(route('gateways.update', 'tap'), ['enabled' => 1, 'mode' => 'test', 'test_secret' => 'sk_test_tap'])->assertRedirect();
        $this->put(route('gateways.update', 'moyasar'), ['enabled' => 1, 'mode' => 'live', 'test_secret' => 'sk_test_moyasar', 'live_secret' => 'sk_live_moyasar'])->assertRedirect();
        $gateways = app(PaymentGateways::class);
        $this->assertSame('live', $gateways->mode());
        $this->assertSame([], $gateways->available());
        $this->get(route('gateways.index'))->assertOk()->assertSee('التحصيل الفعلي متوقف');
        $teacher = User::factory()->create();
        $plan = Plan::factory()->create();
        $plan->offerings()->attach(CourseOffering::factory()->create());
        $this->actingAs($teacher)->post(route('teacher.order', $plan), ['revision' => 1])->assertRedirect();
        $bill = Invoice::sole();
        $this->assertSame('live', $bill->mode);
        $this->post(route('billing.pay', $bill), ['gateway' => 'moyasar'])->assertSessionHasErrors('payment');
        Http::assertNothingSent();
        $this->app['env'] = 'production';
        try {
            config(['app.url' => 'http://school.test']);
            $this->assertSame([], $gateways->available());
            config(['app.url' => 'https://school.test']);
            $this->assertSame(['moyasar'], array_keys($gateways->available()));
            $url = 'https://checkout.moyasar.com/test';
            Http::fake(['https://api.moyasar.com/v1/invoices' => Http::response(['id' => (string) Str::uuid(), 'amount' => 4990, 'currency' => 'SAR', 'url' => $url])]);
            $this->assertSame($url, $gateways->forInvoice($bill->forceFill(['gateway' => 'moyasar']))->create($bill)['checkout_url']);
            Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Basic '.base64_encode('sk_live_moyasar:')));
        } finally {
            $this->app['env'] = 'testing';
        }
        $this->get('/teacher/subscriptions?mode=test')->assertOk()->assertDontSee($bill->number);
        $this->get('/teacher/subscriptions?mode=live')->assertOk()->assertSee($bill->number);
    }

    public function test_disabled_setting_overrides_environment_configuration(): void
    {
        config(['services.tap.secret' => 'sk_test_env']);
        $this->assertArrayHasKey('tap', app(PaymentGateways::class)->available());
        $this->actingAs($this->owner)->put(route('gateways.update', 'tap'), ['enabled' => 0, 'mode' => 'test'])->assertRedirect();
        $this->assertSame([],app(PaymentGateways::class)->available());
        $this->get(route('gateways.index'))->assertOk()->assertDontSee('sk_test_env');
    }
}
