<?php

namespace Tests\Feature;

use App\Models\GatewaySetting;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GatewayConnectionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.tap.secret' => null, 'services.moyasar.secret' => null, 'services.payments.mode' => 'test']);
        Http::preventStrayRequests();
        $this->owner = User::factory()->create(['role' => Role::Owner]);
    }

    public function test_each_gateways_button_and_check_are_owner_only(): void
    {
        $url = route('gateways.test', 'tap');
        $this->postJson($url, ['mode' => 'test'])->assertUnauthorized();
        foreach ([Role::Teacher, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->postJson($url, ['mode' => 'test', 'test_secret' => 'sk_test_sample'])->assertForbidden();
        }
        $this->actingAs($this->owner)->get(route('gateways.index'))->assertOk()
            ->assertSee('data-test-url="/admin/payment-gateways/tap/test"', false)
            ->assertSee('data-test-url="/admin/payment-gateways/moyasar/test"', false)
            ->assertSee('اختبار الاتصال ببوابة تاب')->assertSee('اختبار الاتصال ببوابة ميسّر');
        $this->postJson('/admin/payment-gateways/other/test', ['mode' => 'test'])->assertNotFound();
        $this->getJson($url)->assertStatus(405);
        Http::assertNothingSent();
    }

    public function test_tap_checks_unsaved_input_before_activation_without_writing_or_exposing_data(): void
    {
        $row = GatewaySetting::factory()->create(['gateway' => 'tap', 'enabled' => false, 'test_secret' => 'sk_test_old']);
        $before = $row->refresh()->getRawOriginal();
        Http::fake(['https://api.tap.company/v2/charges/list' => Http::response([
            'charges' => [['customer' => ['email' => 'private@example.test']]],
        ])]);
        $response = $this->actingAs($this->owner)->postJson(route('gateways.test', 'tap'), [
            'mode' => 'test', 'test_secret' => 'sk_test_new',
        ]);
        $response->assertOk()->assertJson(['ok' => true, 'mode' => 'تجريبي', 'source' => 'المفتاح المُدخل'])
            ->assertDontSee('sk_test_new')->assertDontSee('sk_test_old')->assertDontSee('private@example.test');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://api.tap.company/v2/charges/list'
            && $request->hasHeader('Authorization', 'Bearer sk_test_new')
            && $request->data() === ['limit' => 1]);
        $this->assertSame($before, $row->refresh()->getRawOriginal());
        $this->assertDatabaseCount('account_events', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_saved_live_key_can_be_checked_while_moyasar_is_disabled_in_test_mode(): void
    {
        $setting = GatewaySetting::factory()->create(['gateway' => 'moyasar', 'mode' => 'test', 'enabled' => false, 'live_secret' => 'sk_live_saved']);
        Http::fake(['https://api.moyasar.com/v1/invoices?*' => Http::response(['invoices' => []])]);
        $this->actingAs($this->owner)->postJson(route('gateways.test', 'moyasar'), ['mode' => 'live', 'live_secret' => ''])
            ->assertOk()->assertJson(['ok' => true, 'mode' => 'فعلي', 'source' => 'المفتاح المحفوظ'])->assertDontSee('sk_live_saved');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_live_saved:'))
            && Str::isUuid($request['id']));
        $this->assertFalse($setting->refresh()->enabled);
        $this->assertSame('test', $setting->mode);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_empty_or_wrong_mode_secrets_never_reach_a_gateway(): void
    {
        config(['services.moyasar.secret' => 'sk_test_only']);
        $url = route('gateways.test', 'moyasar');
        $this->actingAs($this->owner)->postJson($url, ['mode' => 'live'])->assertUnprocessable()->assertJsonValidationErrors('mode');
        $this->postJson($url, ['mode' => 'other'])->assertUnprocessable()->assertJsonValidationErrors('mode');
        $this->postJson($url, ['mode' => 'test', 'test_secret' => 'sk_live_wrong'])->assertUnprocessable()
            ->assertJsonValidationErrors('test_secret')->assertDontSee('sk_live_wrong');
        $this->putJson(route('gateways.update', 'tap'), ['mode' => 'test'])->assertUnprocessable()->assertJsonValidationErrors('enabled');
        Http::assertNothingSent();
    }

    public static function failures(): array
    {
        return [
            'invalid key' => [401, [], 'رفضت البوابة المفتاح'],
            'tap error code' => [400, ['errors' => [['code' => '2104']]], 'رفضت البوابة المفتاح'],
            'insufficient permission' => [403, [], 'صلاحيات المفتاح'],
            'rate limit' => [429, [], 'حد الطلبات'],
            'provider unavailable' => [503, [], 'عطل'],
            'unexpected redirect' => [302, [], 'تعذّر تأكيد'],
            'unexpected response' => [200, ['status' => 'ok'], 'تعذّر تأكيد'],
            'error in successful response' => [200, ['charges' => [], 'errors' => [['code' => 'other']]], 'تعذّر تأكيد'],
        ];
    }

    #[DataProvider('failures')]
    public function test_gateway_failures_are_sanitized(int $status, array $payload, string $expected): void
    {
        Http::fake(['https://api.tap.company/v2/charges/list' => Http::response(
            $payload + ['message' => 'private provider details sk_test_private'], $status, ['Location' => 'https://example.test/unexpected'])]);
        $response = $this->actingAs($this->owner)->postJson(route('gateways.test', 'tap'), ['mode' => 'test', 'test_secret' => 'sk_test_private']);
        $response->assertOk()->assertJsonPath('ok', false)->assertDontSee('private provider details')->assertDontSee('sk_test_private');
        $this->assertStringContainsString($expected, $response->json('message'));
        $this->assertDatabaseCount('gateway_settings', 0);
        Http::assertSentCount(1);
    }

    public function test_connection_failure_is_distinct_from_invalid_credentials(): void
    {
        Http::fake(['https://api.moyasar.com/v1/invoices?*' => Http::failedConnection()]);
        $response = $this->actingAs($this->owner)->postJson(route('gateways.test', 'moyasar'), ['mode' => 'test', 'test_secret' => 'sk_test_network']);
        $response->assertOk()->assertJsonPath('ok',false)->assertDontSee('sk_test_network');
        $this->assertStringContainsString('تعذّر الاتصال',$response->json('message'));
    }
}
