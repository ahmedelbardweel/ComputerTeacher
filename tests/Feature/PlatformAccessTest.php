<?php

namespace Tests\Feature;

use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_requires_a_local_code_and_closes_after_creating_owner(): void
    {
        $disk = Storage::fake('local');
        $this->get('/setup')->assertNotFound();
        $this->artisan('platform:setup')->assertSuccessful();
        $this->get('/setup')->assertOk()->assertSee('إنشاء حساب المالك');
        $data = ['name' => 'المالك', 'email' => 'owner@example.org', 'password' => 'test-password-123', 'password_confirmation' => 'test-password-123'];
        $this->post('/setup', $data + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertDatabaseCount('users', 0);
        $this->post('/setup', $data + ['current_password' => $disk->get('owner-code.txt')])->assertRedirect('/admin');
        $disk->assertMissing('owner-code.txt');
        $this->assertSame(Role::Owner, User::first()->role);
        $this->get('/admin')->assertOk()->assertSee('إضافة مستخدم');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/setup')->assertNotFound();
        $this->post('/setup', $data)->assertNotFound();
        $this->artisan('platform:setup')->assertFailed();
        $this->post('/login', ['email' => $data['email'], 'password' => $data['password']])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('المالك');
        $this->assertNotNull(User::first()->last_login_at);
    }

    public function test_owner_can_manage_accounts_filter_and_audit_but_not_grant_ownership(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);
        $this->actingAs($owner);
        foreach (['/admin', '/admin/roles', '/admin/users', '/admin/users/create', '/admin/activity', '/account'] as $path) {
            $this->get($path)->assertOk();
        }
        $data = ['name' => 'مشرف جديد', 'role' => 'teacher', 'is_active' => 1, 'email' => 'new@example.org', 'password' => 'test-password-123', 'password_confirmation' => 'test-password-123'];
        $this->post('/admin/users', [...$data, 'role' => 'owner'])->assertSessionHasErrors('role');
        $this->post('/admin/users', $data)->assertSessionHasNoErrors()->assertRedirect('/admin/users');
        $user = User::whereEmail($data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $user->password));
        $this->get('/admin/users/'.$user->id.'/edit')->assertOk()->assertSee($user->email);
        unset($data['password'], $data['password_confirmation']);
        $this->put('/admin/users/'.$user->id, [...$data, 'role' => 'admin', 'is_active' => 0])->assertRedirect('/admin/users');
        $this->assertFalse($user->refresh()->is_active);
        $this->assertSame(Role::Admin, $user->role);
        $this->get('/admin/users?status=inactive&role=admin&q=new')->assertOk()->assertSee($user->email)->assertDontSee($owner->email);
        $this->get('/admin/activity')->assertOk()->assertSee('إنشاء حساب')->assertSee('تعديل الدور')->assertDontSee('test-password-123');
        $this->put('/admin/users/'.$owner->id, $data)->assertForbidden();
    }

    public function test_guest_and_teacher_limits_and_password_change(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/teacher');
        $this->get('/account')->assertOk();
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->put('/account', ['current_password' => 'wrong', 'password' => 'updated-password', 'password_confirmation' => 'updated-password'])->assertSessionHasErrors('current_password');
        $this->put('/account', ['current_password' => 'password', 'password' => 'updated-password', 'password_confirmation' => 'updated-password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('updated-password', $user->refresh()->password));
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_manage_teachers_but_cannot_touch_owner_or_other_admins(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $otherAdmin = User::factory()->create(['role' => Role::Admin]);
        $teacher = User::factory()->create();
        $owner = User::factory()->create(['role' => Role::Owner]);

        $this->actingAs($admin)->get('/admin/users')->assertSee($teacher->email)->assertDontSee($owner->email)->assertDontSee($otherAdmin->email);
        $this->get('/admin/users?q='.urlencode($owner->email))->assertDontSee($owner->name);

        // Admin can create a teacher, but cannot create an admin or owner
        $data = ['name' => 'معلم مضاف', 'role' => 'teacher', 'is_active' => 1, 'email' => 'added@example.org', 'password' => 'test-password-123', 'password_confirmation' => 'test-password-123'];
        $this->post('/admin/users', [...$data, 'role' => 'admin'])->assertSessionHasErrors('role');
        $this->post('/admin/users', [...$data, 'role' => 'owner'])->assertSessionHasErrors('role');
        $this->post('/admin/users', $data)->assertSessionHasNoErrors()->assertRedirect('/admin/users');
        $created = User::whereEmail('added@example.org')->firstOrFail();

        // Admin can edit & delete a teacher, but cannot edit or delete Owner or another Admin
        $this->put('/admin/users/'.$created->id, ['name' => 'معلم معدّل', 'email' => $created->email, 'role' => 'teacher', 'is_active' => 1])->assertRedirect('/admin/users');
        $this->assertSame('معلم معدّل', $created->refresh()->name);
        $this->delete('/admin/users/'.$created->id)->assertRedirect('/admin/users');
        $this->assertModelMissing($created);

        $this->put('/admin/users/'.$owner->id, ['name' => 'x', 'email' => $owner->email, 'role' => 'teacher', 'is_active' => 1])->assertForbidden();
        $this->delete('/admin/users/'.$owner->id)->assertForbidden();
        $this->put('/admin/users/'.$otherAdmin->id, ['name' => 'x', 'email' => $otherAdmin->email, 'role' => 'teacher', 'is_active' => 1])->assertForbidden();
        $this->delete('/admin/users/'.$otherAdmin->id)->assertForbidden();
        $this->get('/admin/activity')->assertForbidden();
    }

    public function test_three_local_logins_and_their_permissions(): void
    {
        $disk = Storage::fake('local');
        $this->artisan('platform:setup')->assertSuccessful();
        $this->artisan('platform:local-accounts')->assertSuccessful();
        $disk->assertMissing('owner-code.txt');
        $this->assertDatabaseCount('users', 3);
        $credentials = $disk->get('platform-logins.txt');
        $lines = explode(PHP_EOL, $credentials);
        $this->assertCount(3, Role::cases());
        foreach (Role::cases() as $role) {
            $email = $role->value.'@example.test';
            $index = array_search($email, $lines, true);
            $this->assertNotFalse($index);
            $staff = $role !== Role::Teacher;
            $this->post('/login', ['email' => $email, 'password' => $lines[$index + 1]])->assertRedirect($staff ? '/admin' : '/teacher');
            $this->assertSame($role, auth()->user()->role);
            foreach (['manage-content', 'view-finance'] as $permission) {
                $this->assertSame($staff, auth()->user()->can($permission));
            }
            if ($staff) {
                $this->get('/admin')->assertOk();
                $this->get('/admin/roles')->assertOk()->assertSee('الأدمن')->assertSee('الإشراف على المحتوى')->assertSee('عرض البيانات المالية');
            }
            $this->post('/logout')->assertRedirect('/login');
        }
        $this->artisan('platform:local-accounts')->assertFailed();
        $this->assertSame($credentials, $disk->get('platform-logins.txt'));
    }

    public function test_disabled_users_lose_access_and_cannot_sign_in(): void
    {
        $user = User::factory()->create(['is_active' => false, 'role' => Role::Owner]);
        $this->actingAs($user)->get('/admin')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'bad'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
