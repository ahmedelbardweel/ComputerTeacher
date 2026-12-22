<?php

namespace Tests\Feature;

use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const DETAILS = [
        'name' => 'معلم تجريبي',
        'phone' => '٠٥٠ ١٢٣-٤٥٦٧',
        'email' => 'Teacher@Example.test',
        'password' => 'test-password-123',
        'password_confirmation' => 'test-password-123',
    ];

    public function test_registration_cannot_prevent_first_owner_setup(): void
    {
        $this->get('/')->assertDontSee('إنشاء حساب معلم');
        $this->get('/register')->assertNotFound();
        $this->post('/register', self::DETAILS)->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_teacher_can_register_then_log_out_and_sign_in_again(): void
    {
        User::factory()->create(['role' => Role::Owner]);
        $this->get('/login')->assertOk()->assertSee(route('register'))->assertSee('إنشاء حساب معلم');
        $this->get('/register')->assertOk()->assertSee('رقم الهاتف')->assertSee('تأكيد كلمة المرور')->assertSee(route('login'));
        $this->post('/register', self::DETAILS)->assertRedirect('/teacher');
        $teacher = User::whereEmail('teacher@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($teacher);
        $this->assertSame(Role::Teacher, $teacher->role);
        $this->assertTrue($teacher->is_active);
        $this->assertTrue(Hash::check(self::DETAILS['password'], $teacher->password));
        $this->assertNotNull($teacher->last_login_at);
        $this->assertSame('0501234567', $teacher->phone);
        $this->get('/teacher')->assertOk()->assertSee('تم إنشاء حسابك');
        $this->get('/account')->assertOk()->assertSee('0501234567')->assertSee(self::DETAILS['name']);
        $this->get('/admin')->assertForbidden();
        $this->get('/register')->assertRedirect();
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['email' => self::DETAILS['email'], 'password' => self::DETAILS['password']])->assertRedirect('/teacher');
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_registration_requires_a_valid_phone_and_accepts_international_numbers(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);
        foreach ([null, '123', '05invalid', '1234567890123456'] as $phone) {
            $this->post('/register', [...self::DETAILS, 'phone' => $phone])->assertSessionHasErrors('phone');
        }
        $this->assertDatabaseCount('users', 1);
        $this->post('/register', [...self::DETAILS, 'phone' => '+966 50 123 4567'])->assertRedirect('/teacher');
        $this->post('/logout');
        $this->actingAs($owner)->get('/admin/users')->assertSee('+966501234567');
    }

    public function test_public_registration_ignores_privileged_fields(): void
    {
        User::factory()->create(['role' => Role::Owner]);
        $this->post('/register', self::DETAILS + ['role' => 'owner', 'is_active' => 0, 'email_verified_at' => now()])->assertRedirect('/teacher');
        $user = auth()->user()->refresh();
        $this->assertSame(Role::Teacher, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_invalid_data_and_duplicate_email_do_not_create_accounts(): void
    {
        User::factory()->create(['role' => Role::Owner, 'email' => 'teacher@example.test']);
        $this->from('/register')->post('/register', self::DETAILS)
            ->assertRedirect('/register')->assertSessionHasErrors('email');
        $this->post('/register', ['name' => '', 'email' => 'invalid', 'password' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
        $this->post('/register', [...self::DETAILS, 'email' => 'other@example.test', 'password_confirmation' => 'mismatch'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }
}
