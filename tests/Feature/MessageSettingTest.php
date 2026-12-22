<?php

namespace Tests\Feature;

use App\Models\MessageSetting;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class MessageSettingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private ArrayTransport $transport;

    private array $configs = [];

    private const EMAIL = ['sender_name' => 'معلم الحاسب', 'login' => 'login@smtp-brevo.com', 'sender_email' => 'sender@example.org', 'secret' => 'smtp_test_secret'];

    private const SMS = ['sender_name' => 'SCHOOL', 'secret' => 'sms_test_token'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array', 'mail.mailers.smtp.host' => 'localhost', 'services.taqnyat.sender' => null, 'services.taqnyat.token' => null]);
        Http::preventStrayRequests();
        $this->transport = new ArrayTransport;
        Mail::extend('smtp', function (array $config): ArrayTransport {
            $this->configs[] = $config;

            return $this->transport;
        });
        $this->owner = User::factory()->create(['role' => Role::Owner, 'phone' => '0501234567']);
    }

    public function test_page_saving_and_sending_are_reserved_to_owner(): void
    {
        $this->get('/admin/messages')->assertRedirect('/login');
        foreach ([Role::Admin, Role::Teacher] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get('/admin/messages')->assertForbidden();
            $this->get($role === Role::Admin ? '/admin' : '/teacher')->assertDontSee(route('messages.index'));
            $this->put('/admin/messages/brevo', self::EMAIL + ['enabled' => 1])->assertForbidden();
            $this->postJson('/admin/messages/taqnyat/test', self::SMS + ['recipient' => '0501234567'])->assertForbidden();
        }
        $this->actingAs($this->owner)->get('/admin')->assertOk()->assertSee(route('messages.index'));
        $this->get('/admin/messages')->assertOk()->assertSee('Brevo')->assertSee('تقنيات')
            ->assertSee('إرسال بريد تجريبي')->assertSee('إرسال رسالة تجريبية')
            ->assertSee('/admin/messages/brevo/test')->assertSee('/admin/messages/taqnyat/test');
        $this->postJson('/admin/messages/other/test')->assertNotFound();
        Http::assertNothingSent();
        $this->assertDatabaseCount('message_settings', 0);
    }

    public function test_secrets_are_encrypted_masked_and_preserved_on_blank_updates(): void
    {
        $this->actingAs($this->owner);
        foreach (['brevo' => self::EMAIL, 'taqnyat' => self::SMS] as $service => $data) {
            $url = route('messages.update', $service);
            $this->put($url, $data + ['enabled' => 1])->assertRedirect('/admin/messages');
            $row = MessageSetting::where('service', $service)->sole();
            $this->assertTrue($row->enabled);
            $this->assertSame($data['secret'], $row->credential());
            $this->assertStringNotContainsString($data['secret'], $row->getRawOriginal('secret'));
            $this->assertArrayNotHasKey('secret', $row->toArray());
            $this->put($url, ['enabled' => 0, 'secret' => ''] + $data)->assertRedirect();
            $this->assertFalse($row->refresh()->enabled);
            $this->assertSame($data['secret'], $row->credential());
            $this->get('/admin/messages')->assertOk()->assertSee('محفوظ')->assertDontSee($data['secret']);
            $this->assertStringNotContainsString($data['secret'], DB::table('account_events')->pluck('action')->implode(','));
        }
        $this->assertDatabaseCount('message_settings', 2);
        $this->assertCount(0, $this->configs);
        Http::assertNothingSent();
    }

    public function test_email_test_uses_entered_values_but_does_not_save_or_activate_them(): void
    {
        $this->actingAs($this->owner)->postJson('/admin/messages/brevo/test', self::EMAIL + [
            'host' => 'malicious.example', 'port' => 123, 'recipient' => 'recipient@example.org',
        ])->assertOk()->assertJsonPath('ok', true)->assertDontSee(self::EMAIL['secret']);
        $this->assertSame('smtp-relay.brevo.com', $this->configs[0]['host']);
        $this->assertSame(587, $this->configs[0]['port']);
        $this->assertTrue($this->configs[0]['require_tls']);
        $this->assertSame(self::EMAIL['login'], $this->configs[0]['username']);
        $this->assertSame(self::EMAIL['secret'], $this->configs[0]['password']);
        $email = $this->transport->messages()->sole()->getOriginalMessage();
        $this->assertSame('recipient@example.org', $email->getTo()[0]->getAddress());
        $this->assertSame(self::EMAIL['sender_email'], $email->getFrom()[0]->getAddress());
        $this->assertStringContainsString('اختبار', $email->getTextBody());
        $this->assertDatabaseCount('message_settings', 0);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_account_notifications_use_enabled_brevo_settings_instead_of_default_transport(): void
    {
        $setting = MessageSetting::factory()->create(self::EMAIL + ['enabled' => true]);
        $user = User::factory()->unverified()->create();
        $this->get('/forgot-password')->assertOk()->assertDontSee('السجل المحلي');
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');
        $setting->secret = 'rotated_test_secret';
        $setting->save();
        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHas('success');
        $messages = $this->transport->messages();
        $this->assertCount(2, $messages);
        $this->assertSame(self::EMAIL['secret'], $this->configs[0]['password']);
        $this->assertSame('rotated_test_secret', $this->configs[1]['password']);
        foreach ($messages as $index => $message) {
            $mail = $message->getOriginalMessage();
            $this->assertSame(self::EMAIL['sender_email'], $mail->getFrom()[0]->getAddress());
            $this->assertSame($user->email, $mail->getTo()[0]->getAddress());
            $this->assertStringContainsString($index === 0 ? '/reset-password/' : '/email/verify/', $mail->getHtmlBody());
        }
    }

    public function test_disabled_brevo_blocks_account_delivery_and_allows_a_test_using_saved_key(): void
    {
        MessageSetting::factory()->create(self::EMAIL + ['enabled' => false]);
        $user = User::factory()->unverified()->create();
        $this->get('/forgot-password')->assertSee('إرسال البريد متوقف');
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasErrors('email');
        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHasErrors('email');
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertEmpty($this->configs);
        $this->actingAs($this->owner)->postJson('/admin/messages/brevo/test', ['secret' => '', 'recipient' => 'recipient@example.org'] + self::EMAIL)
            ->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(self::EMAIL['secret'], $this->configs[0]['password']);
        $this->assertFalse(MessageSetting::sole()->enabled);
    }

    public function test_sms_test_uses_entered_token_and_never_changes_the_verification_code(): void
    {
        Http::fake(['https://api.taqnyat.sa/v1/messages' => Http::response(['statusCode' => 201, 'messageId' => 456], 201)]);
        $setting = MessageSetting::factory()->sms()->create(['secret' => 'old_token']);
        $this->actingAs($this->owner)->postJson('/admin/messages/taqnyat/test', self::SMS + ['recipient' => '٠٥٠ ١٢٣ ٤٥٦٧'])
            ->assertOk()->assertJsonPath('ok', true)->assertDontSee(self::SMS['secret']);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer '.self::SMS['secret'])
            && $request['recipients'] === ['966501234567'] && $request['sender'] === 'SCHOOL' && str_contains($request['body'], 'اختبار'));
        $this->assertFalse($setting->refresh()->enabled);
        $this->assertSame('old_token', $setting->secret);
        $this->assertNull($this->owner->refresh()->phone_code_hash);
        $this->assertNull($this->owner->phone_verified_at);
    }

    public function test_saved_sms_settings_override_environment_and_disable_otp_immediately(): void
    {
        config(['services.taqnyat.token' => 'fallback', 'services.taqnyat.sender' => 'other']);
        Http::fake(['https://api.taqnyat.sa/v1/messages' => Http::response(['statusCode' => 201, 'messageId' => 123], 201)]);
        $this->actingAs($this->owner)->put('/admin/messages/taqnyat', self::SMS + ['enabled' => 1])->assertRedirect();
        $this->post('/account/phone/send')->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer '.self::SMS['secret'])
            && $request['sender'] === 'SCHOOL' && str_contains($request['body'], 'رمز التحقق'));
        $this->put('/admin/messages/taqnyat', ['enabled' => 0, 'secret' => ''] + self::SMS)->assertRedirect();
        $this->travel(2)->minutes();
        $this->post('/account/phone/send')->assertSessionHasErrors('phone');
        Http::assertSentCount(1);
    }

    public function test_invalid_settings_and_recipients_do_not_send_or_flash_keys(): void
    {
        $this->actingAs($this->owner)->put('/admin/messages/brevo', ['enabled' => 1, 'login' => 'bad'] + self::EMAIL)
            ->assertSessionHasErrors('login')->assertSessionMissing('_old_input.secret');
        $this->put('/admin/messages/taqnyat', ['enabled' => 1, 'sender_name' => 'SCHOOL'])->assertSessionHasErrors('secret');
        $this->postJson('/admin/messages/brevo/test', self::EMAIL + ['recipient' => 'invalid'])->assertJsonValidationErrors('recipient');
        $this->postJson('/admin/messages/taqnyat/test', self::SMS + ['recipient' => ['123']])->assertJsonValidationErrors('recipient');
        $this->postJson('/admin/messages/taqnyat/test', self::SMS + ['recipient' => '0501234567,0501123456'])->assertJsonValidationErrors('recipient');
        $this->assertDatabaseCount('message_settings', 0);
        $this->assertEmpty($this->configs);
        Http::assertNothingSent();
    }

    public function test_provider_errors_are_sanitized_and_sending_is_rate_limited(): void
    {
        Mail::extend('smtp', function () {
            throw new TransportException('PRIVATE_DETAIL');
        });
        Http::fake(['https://api.taqnyat.sa/v1/messages' => Http::response(['message' => 'PRIVATE_DETAIL'], 401)]);
        $this->actingAs($this->owner)->postJson('/admin/messages/brevo/test', self::EMAIL + ['recipient' => 'recipient@example.org'])
            ->assertOk()->assertJsonPath('ok', false)->assertDontSee('PRIVATE_DETAIL');
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/admin/messages/taqnyat/test', self::SMS + ['recipient' => '0501234567'])
                ->assertOk()->assertJsonPath('ok',false)->assertDontSee('PRIVATE_DETAIL');
        }
        $this->postJson('/admin/messages/taqnyat/test',self::SMS + ['recipient' => '0501234567'])->assertTooManyRequests();
        Http::assertSentCount(4);
    }
}
