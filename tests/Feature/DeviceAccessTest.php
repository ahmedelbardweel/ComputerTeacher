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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeviceAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-02 10:00:00');
        Storage::fake('local');
        config(['services.payments.mode' => 'test']);
        $this->teacher = User::factory()->create();
    }

    private function device(User $user, string $label = 'Other'): int
    {
        return DB::table('user_devices')->insertGetId(['user_id' => $user->id, 'label' => $label, 'last_seen_at' => now(), 'created_at' => now()]);
    }

    private function purchase(): array
    {
        $offering = CourseOffering::factory()->create();
        $course = $offering->course;
        $unit = CourseUnit::factory()->for($course)->create();
        $file = CourseFile::factory()->for($course)->create([
            'term_id' => $offering->term_id, 'is_free' => false,
            'content_category_id' => ContentCategory::factory()->for($course)->create()->id,
            'lesson_id' => Lesson::factory()->for($course)->create(['course_unit_id' => $unit->id])->id,
        ]);
        Storage::disk('local')->put($file->path, 'paid file');
        $invoice = Invoice::factory()->for($this->teacher)->create(['status' => 'paid', 'device_limit' => 1]);
        $invoice->offerings()->attach($offering, ['label' => $offering->label()]);
        $subscription = Subscription::factory()->for($invoice)->create(['device_limit' => 1]);

        return [route('teacher.download', [$course, $file]), $subscription, $file, $offering];
    }

    public function test_login_history_is_private_and_removing_device_ends_its_session(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0');
        $this->post('/login', ['email' => $this->teacher->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $this->teacher->email, 'password' => 'password', 'remember' => 1])->assertRedirect('/teacher')->assertCookie('platform_device');
        $this->assertDatabaseCount('login_events', 2);
        $id = DB::table('user_devices')->sole()->id;
        $this->get('/account/devices')->assertOk()->assertSee('Chrome · Windows')->assertSee('هذا الجهاز')->assertSee('محاولة فاشلة')->assertSee('دخول ناجح');
        $this->delete('/account/devices/'.$id)->assertForbidden();
        $this->delete('/account/devices/'.$this->device(User::factory()->create()))->assertNotFound();
        $this->get(route('users.devices', $this->teacher))->assertForbidden();
        $admin = User::factory()->create(['role' => Role::Admin]);
        $owner = User::factory()->create(['role' => Role::Owner]);
        $this->actingAs($admin)->get(route('users.devices', $this->teacher))->assertOk()->assertSee('محاولة فاشلة');
        $this->actingAs($admin)->get(route('users.devices', $owner))->assertForbidden();
        $this->actingAs($owner)->get(route('users.devices', $this->teacher))->assertOk()->assertSee('محاولة فاشلة');
        $this->delete(route('users.devices.remove', [$this->teacher, $id]))->assertRedirect();
        $this->actingAs($this->teacher)->get('/teacher')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_members_can_end_other_sessions_and_keep_their_current_one(): void
    {
        $this->actingAs($this->teacher)->get('/account')->assertOk();
        $id = DB::table('user_devices')->sole()->id;
        $other = $this->device($this->teacher);
        $this->device($this->teacher);
        $this->delete('/account/devices/'.$other)->assertRedirect();
        $this->assertDatabaseMissing('user_devices', ['id' => $other]);
        $this->delete('/account/devices/others')->assertRedirect('/account/devices');
        $this->assertSame($id, DB::table('user_devices')->sole()->id);
        $this->get('/teacher')->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertDatabaseCount('user_devices', 0);
    }

    public function test_remembered_browser_is_reused_and_a_revoked_cookie_cannot_restore_a_device(): void
    {
        $response = $this->post('/login', ['email' => $this->teacher->email, 'password' => 'password', 'remember' => 1]);
        $remember = Auth::guard()->getRecallerName();
        $cookies = [$remember => $response->getCookie($remember)->getValue(), 'platform_device' => $response->getCookie('platform_device')->getValue()];
        $id = DB::table('user_devices')->sole()->id;
        Auth::forgetGuards();
        $this->flushSession();
        $this->withCookies($cookies)->get('/')->assertRedirect('/teacher');
        $this->assertSame($id, DB::table('user_devices')->sole()->id);
        $this->assertDatabaseHas('login_events', ['user_id' => $this->teacher->id, 'result' => 'remembered']);
        DB::table('user_devices')->where('id', $id)->delete();
        Auth::forgetGuards();
        $this->flushSession();
        $this->withCookies($cookies)->get('/')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseCount('user_devices', 0);
    }

    public function test_download_enforces_each_subscription_separately_and_releasing_device_reopens_slot(): void
    {
        [$url,$subscription] = $this->purchase();
        [$second,$another] = $this->purchase();
        $other = $this->device($this->teacher);
        DB::table('subscription_devices')->insert(['device_id' => $other, 'subscription_id' => $subscription->id, 'created_at' => now()]);
        $this->actingAs($this->teacher)->get($url)->assertRedirect('/account/devices')->assertSessionHasErrors('device');
        $this->get('/account/devices')->assertOk()->assertSee('1 من 1')->assertSee('0 من 1');
        $this->get($second)->assertOk();
        $this->get($second)->assertOk();
        $this->assertDatabaseCount('subscription_devices', 2);
        $this->delete('/account/devices/'.$other)->assertRedirect();
        $this->assertDatabaseCount('subscription_devices', 1);
        $this->get($url)->assertOk();
        $this->assertDatabaseCount('subscription_devices', 2);
        $this->assertDatabaseHas('subscription_devices', ['subscription_id' => $another->id]);
    }

    public function test_paid_previews_respect_device_limits_and_subscription_expiration(): void
    {
        [$download,$subscription,$file] = $this->purchase();
        Storage::disk('local')->put($file->path, "%PDF-1.4\n%%EOF\n");
        $preview = route('teacher.preview', [$file->course_id, $file]);
        $inline = route('teacher.inline', [$file->course_id, $file]);
        $other = $this->device($this->teacher);
        DB::table('subscription_devices')->insert(['device_id' => $other, 'subscription_id' => $subscription->id, 'created_at' => now()]);
        $this->actingAs($this->teacher)->get($preview)->assertRedirect('/account/devices');
        $this->get($inline)->assertRedirect('/account/devices');
        $this->assertDatabaseCount('teacher_views', 0);
        $this->delete('/account/devices/'.$other)->assertRedirect();
        $this->get($preview)->assertOk()->assertSee($inline);
        $this->get($inline)->assertOk();
        $this->assertDatabaseCount('subscription_devices', 1);
        $this->assertDatabaseCount('teacher_downloads', 0);
        $this->get($download)->assertDownload();
        $this->assertDatabaseCount('subscription_devices', 1);
        $this->travel(30)->days();
        $this->get($inline)->assertForbidden();
        $target = route('teacher.course', ['course' => $file->course_id, 'file' => $file->id]);
        $this->get('/teacher/history')->assertOk()->assertSee($target)->assertSee('يتطلب اشتراكًا')->assertDontSee($preview);
        $this->get($target)->assertOk()->assertSee($file->name)->assertSee('للمشتركين فقط')->assertDontSee($download);
    }

    public function test_free_and_manually_granted_files_use_no_paid_slots(): void
    {
        [$url,$subscription,$file,$offering] = $this->purchase();
        $file->forceFill(['is_free' => true])->save();
        $this->actingAs($this->teacher)->get($url)->assertOk();
        $file->forceFill(['is_free' => false])->save();
        $this->teacher->offerings()->attach($offering);
        $this->get($url)->assertOk();
        $this->assertDatabaseCount('subscription_devices', 0);
    }

    public function test_only_owner_can_change_limit_and_cannot_displace_existing_devices(): void
    {
        [$url,$subscription] = $this->purchase();
        $limit = route('subscriptions.limit', $subscription);
        $this->actingAs($this->teacher)->put($limit, ['device_limit' => 2])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->put($limit, ['device_limit' => 2])->assertForbidden();
        $owner = User::factory()->create(['role' => Role::Owner]);
        $this->actingAs($owner)->get(route('billing.show', $subscription->invoice))->assertOk()->assertSee('حفظ الحد');
        $this->put($limit, ['device_limit' => 0])->assertSessionHasErrors('device_limit');
        $this->put($limit, ['device_limit' => 2])->assertRedirect();
        $this->assertSame(2, $subscription->refresh()->device_limit);
        foreach ([1, 2] as $i) {
            DB::table('subscription_devices')->insert(['device_id' => $this->device($this->teacher), 'subscription_id' => $subscription->id, 'created_at' => now()]);
        }
        $this->put($limit, ['device_limit' => 1])->assertSessionHasErrors('device_limit');
        $this->assertSame(2, $subscription->refresh()->device_limit);
    }

    public function test_plan_limit_is_validated_and_frozen_on_order(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);
        $data = ['name' => 'اشتراك المعلم', 'days' => 30, 'price' => '45', 'is_active' => 1, 'offerings' => [CourseOffering::factory()->create()->id]];
        $this->actingAs($owner)->post('/admin/plans', $data + ['device_limit' => 51])->assertSessionHasErrors('device_limit');
        $this->post('/admin/plans', $data + ['device_limit' => 2])->assertRedirect('/admin/plans');
        $plan = Plan::sole();
        $this->actingAs($this->teacher)->post(route('teacher.order', $plan), ['revision' => 1, 'device_limit' => 45])->assertRedirect();
        $this->actingAs($owner)->put(route('plans.update', $plan), $data + ['device_limit' => 5])->assertRedirect('/admin/plans');
        $this->assertSame(2, Invoice::sole()->device_limit);
        $this->assertSame(5, $plan->refresh()->device_limit);
    }
}
