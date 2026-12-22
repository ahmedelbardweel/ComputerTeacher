<?php

namespace Tests\Feature;

use App\Models\User;
use App\Role;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://school.test', 'services.taqnyat.token' => 'test-token', 'services.taqnyat.sender' => 'SCHOOL']);
        Http::preventStrayRequests();
    }

    public function test_password_reset_is_private_single_use_and_revokes_devices(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        DB::table('user_devices')->insert(['user_id' => $user->id, 'label' => 'Chrome', 'last_seen_at' => now(), 'created_at' => now()]);
        $this->get('/login')->assertOk()->assertSee('نسيت كلمة المرور');
        $this->get('/forgot-password')->assertOk()->assertDontSee('كلمة المرور الجديدة');
        $this->post('/forgot-password', ['email' => 'missing@example.org'])->assertRedirect('/forgot-password');
        $message = session('success');
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success', $message);
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $mail = $notification->toMail($user);
        $url = $mail->viewData['url'];
        $this->assertStringStartsWith('https://school.test/reset-password/', $url);
        $this->assertStringContainsString('إعادة تعيين', view($mail->view, $mail->viewData)->render());
        $this->get($url)->assertOk()->assertSee($user->email)->assertSee('كلمة المرور الجديدة');
        $data = ['email' => $user->email, 'password' => 'my-new-long-password', 'password_confirmation' => 'my-new-long-password', 'token' => $notification->token];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertGuest();
        $this->assertTrue(Hash::check($data['password'], $user->refresh()->password));
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertDatabaseCount('user_devices', 0);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_disabled_users_and_expired_password_tokens_are_rejected(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_active' => false]);
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');
        Notification::assertNothingSent();
        $user->forceFill(['is_active' => true])->save();
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'my-new-long-password', 'password_confirmation' => 'my-new-long-password'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_personal_profile_does_not_grant_privileges_and_sensitive_edits_require_password(): void
    {
        $user = User::factory()->create(['phone' => '0500000000', 'phone_verified_at' => now()]);
        $token = Password::createToken($user);
        $old = clone $user;
        $this->actingAs($user)->get('/account')->assertOk()->assertSee('الجوال موثّق');
        $data = ['name' => 'معلم', 'phone' => '٠٥٠ ٠٠٠ ٠٠٠٠', 'email' => $user->email, 'region' => 'الرياض', 'school' => 'مدرسة الأفق', 'education_department' => 'التعليم', 'role' => 'owner'];
        $this->put('/account/profile', $data)->assertRedirect('/account');
        $this->assertSame(Role::Teacher, $user->refresh()->role);
        $this->assertSame('مدرسة الأفق', $user->school);
        $this->assertNotNull($user->phone_verified_at);
        $data['phone'] = '0501234567';
        $data['email'] = 'Teacher2@Example.org';
        $this->put('/account/profile', $data)->assertSessionHasErrors('current_password');
        $this->put('/account/profile', $data + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertNull($user->refresh()->phone_verified_at);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('teacher2@example.org', $user->email);
        $this->assertFalse(Password::tokenExists($old, $token));
    }

    public function test_email_verification_is_signed_and_bound_to_account_and_address(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->post(route('verification.send'))->assertRedirect('/account');
        $notification = Notification::sent($user, VerifyEmail::class)->sole();
        $url = $notification->toMail($user)->viewData['url'];
        $this->assertStringStartsWith('https://school.test/email/verify/', $url);
        $this->get($url.'x')->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($user)->get($url)->assertRedirect('/account');
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $user->update(['email' => 'new@example.org']);
        $this->get($url)->assertForbidden();
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
    }

    public function test_taqnyat_sends_one_code_for_the_correct_number_and_verifies_only_once(): void
    {
        $user = User::factory()->create(['phone' => '0501234567']);
        Http::fake(['https://api.taqnyat.sa/v1/messages' => Http::response(['statusCode' => 201, 'messageId' => 123], 201)]);
        $this->actingAs($user)->post('/account/phone/send')->assertRedirect('/account');
        $this->post('/account/phone/send')->assertTooManyRequests();
        Http::assertSentCount(1);
        $request = Http::recorded()->first()[0];
        $this->assertTrue($request->hasHeader('Authorization', 'Bearer test-token'));
        $this->assertSame(['966501234567'], $request['recipients']);
        $this->assertSame('SCHOOL', $request['sender']);
        preg_match('/[0-9]{6}/', $request['body'], $matches);
        $this->assertTrue(Hash::check($matches[0], $user->refresh()->phone_code_hash));
        $this->get('/account')->assertOk()->assertSee('تأكيد الرمز')->assertDontSee($matches[0]);
        $this->post('/account/phone/verify', ['code' => $matches[0]])->assertSessionHasNoErrors();
        $this->assertNotNull($user->refresh()->phone_verified_at);
        $this->assertNull($user->phone_code_hash);
        $this->post('/account/phone/verify', ['code' => $matches[0]])->assertSessionHasErrors('code');
    }

    public function test_expired_code_attempt_limit_and_provider_errors_do_not_verify_phone(): void
    {
        $user = User::factory()->create(['phone' => '+966501234567', 'phone_code_hash' => Hash::make('123456'), 'phone_code_expires_at' => now()->addMinutes(5)]);
        $this->actingAs($user);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/account/phone/verify', ['code' => '000000'])->assertSessionHasErrors('code')->assertSessionMissing('_old_input.code');
        }
        $this->assertNull($user->refresh()->phone_code_hash);
        $user->forceFill(['phone_code_hash' => Hash::make('123456'), 'phone_code_expires_at' => now()->subMinute()])->save();
        $this->post('/account/phone/verify', ['code' => '123456'])->assertSessionHasErrors('code');
        Http::fake(['https://api.taqnyat.sa/v1/messages' => Http::response(['statusCode' => 401], 401)]);
        $this->post('/account/phone/send')->assertSessionHasErrors('phone');
        $this->assertNull($user->refresh()->phone_code_hash);
        $this->assertNull($user->phone_verified_at);
    }
}
