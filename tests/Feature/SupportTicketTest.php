<?php

namespace Tests\Feature;

use App\Models\User;
use App\Role;
use App\Services\SupportTickets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->teacher = User::factory()->create();
        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->owner = User::factory()->create(['role' => Role::Owner]);
    }

    private function data(): array
    {
        return ['subject' => 'ملفات الفصل الثاني', 'category' => 'content', 'priority' => 'urgent', 'body' => 'تعذر فتح ملف الوحدة'];
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('طلب.pdf', "%PDF-1.4\n%%EOF\n");
    }

    private function open(array $extra = []): int
    {
        $this->actingAs($this->teacher)->post('/teacher/support', [...$this->data(), ...$extra])->assertSessionHasNoErrors()->assertRedirect();

        return DB::table('support_tickets')->max('id');
    }

    public function test_ticket_conversation_and_notifications_are_independent_for_each_recipient(): void
    {
        $this->get('/teacher/support')->assertRedirect('/login');
        $this->actingAs($this->teacher)->get('/teacher/support')->assertOk()->assertSee('فتح تذكرة');
        $this->get('/teacher/support/create')->assertOk()->assertDontSee('بريد المعلم');
        $id = $this->open();
        $this->get('/teacher/support/'.$id)->assertOk()->assertSee('بانتظار الدعم')->assertSee('تعذر فتح ملف الوحدة');
        $this->get('/teacher/notifications?filter=support')->assertDontSee('ملفات الفصل الثاني');
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('تذاكر الدعم غير المقروءة 1');
        $this->get('/admin/support?unread=1')->assertOk()->assertSee('ملفات الفصل الثاني')->assertSee($this->teacher->name);
        $this->get('/admin/support/'.$id)->assertOk()->assertSee('تذاكر الدعم غير المقروءة 0');
        $this->post('/admin/support/'.$id.'/reply', ['body' => 'جرّب الآن'])->assertRedirect('/admin/support/'.$id);
        $this->get('/admin/support/'.$id)->assertOk()->assertSeeInOrder(['تعذر فتح ملف الوحدة', 'جرّب الآن'])->assertSee('بانتظار المعلم');
        $this->actingAs($this->owner)->get('/admin/support?unread=1')->assertSee('تذاكر الدعم غير المقروءة 1')->assertSee('ملفات الفصل الثاني');
        $this->put('/admin/support/read-all')->assertRedirect('/admin/support');
        $this->get('/admin/support?unread=1')->assertDontSee('ملفات الفصل الثاني');
        $this->actingAs($this->teacher)->get('/teacher/notifications?filter=support')->assertOk()
            ->assertSee('الإشعارات غير المقروءة 1')->assertSee('رد جديد')->assertSee('/teacher/support/'.$id);
        $this->get('/teacher/notifications?filter=subscriptions')->assertDontSee('ملفات الفصل الثاني');
        $this->get('/teacher/support?unread=1')->assertSee('ملفات الفصل الثاني');
        $this->get('/teacher/support/'.$id)->assertOk()->assertSee('جرّب الآن')->assertSee('الإشعارات غير المقروءة 0');
        $this->post('/teacher/support/'.$id.'/reply', ['body' => 'شكرًا لكم'])->assertRedirect();
        $this->actingAs($this->admin)->get('/admin/support?status=waiting_staff')->assertSee('شكرًا لكم')->assertSee('تذاكر الدعم غير المقروءة 1');
    }

    public function test_attachment_downloads_require_both_ticket_access_and_message_membership(): void
    {
        $id = $this->open(['attachments' => [$this->pdf()]]);
        $teacherFile = DB::table('support_attachments')->sole();
        Storage::disk('local')->assertExists($teacherFile->path);
        $this->actingAs($this->admin)->get('/admin/support/'.$id)->assertOk()->assertSee('طلب.pdf')->assertDontSee($teacherFile->path);
        $download = $this->get('/admin/support/'.$id.'/attachments/'.$teacherFile->id)->assertDownload();
        $this->assertStringContainsString("filename*=utf-8''".rawurlencode('طلب.pdf'), $download->headers->get('Content-Disposition'));
        $this->assertSame("%PDF-1.4\n%%EOF\n", $download->streamedContent());
        $this->post('/admin/support/'.$id.'/reply', ['body' => 'المرفقات هنا', 'attachments' => [$this->pdf(), $this->pdf()]])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('support_attachments', 3);
        $adminFile = DB::table('support_attachments')->latest('id')->first();
        $path = '/teacher/support/'.$id.'/attachments/'.$adminFile->id;
        $this->actingAs($this->teacher)->get($path)->assertDownload()->assertHeader('X-Content-Type-Options', 'nosniff');
        $second = $this->open();
        $this->get('/teacher/support/'.$second.'/attachments/'.$adminFile->id)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($path)->assertNotFound();
        Storage::disk('local')->delete($adminFile->path);
        $this->actingAs($this->teacher)->get($path)->assertNotFound();
    }

    public function test_teacher_cannot_spoof_identity_or_read_or_change_other_tickets(): void
    {
        $other = User::factory()->create();
        $id = $this->open(['author_id' => $other->id, 'email' => $other->email, 'teacher_id' => $other->id, 'from_staff' => true, 'status' => 'closed']);
        $this->assertDatabaseHas('support_tickets', ['teacher_id' => $this->teacher->id, 'status' => 'waiting_staff']);
        $this->assertDatabaseHas('support_messages', ['author_id' => $this->teacher->id, 'from_staff' => false]);
        $this->actingAs($this->admin)->post('/admin/support/'.$id.'/reply', ['body' => 'رد خاص'])->assertRedirect();
        $this->get('/teacher/support')->assertForbidden();
        $this->actingAs($other)->get('/admin/support')->assertForbidden();
        $this->get('/teacher/support?q='.$id)->assertOk()->assertDontSee('ملفات الفصل الثاني');
        $this->get('/teacher/support/'.$id)->assertNotFound();
        $this->post('/teacher/support/'.$id.'/reply', ['body' => 'محاولة'])->assertNotFound();
        $this->put('/teacher/support/'.$id.'/close')->assertNotFound();
        $this->get('/teacher/notifications?filter=support')->assertDontSee('ملفات الفصل الثاني');
        $this->put('/teacher/notifications/support/'.DB::table('support_messages')->max('id'))->assertNotFound();
        $this->assertDatabaseCount('support_messages', 2);
    }

    public function test_staff_can_open_for_a_teacher_and_both_sides_can_close_and_reopen(): void
    {
        $this->actingAs($this->owner)->get('/admin/support/create?teacher='.$this->teacher->id)->assertOk()->assertSee($this->teacher->email);
        $this->post('/admin/support', $this->data() + ['email' => $this->admin->email])->assertSessionHasErrors('email');
        $this->post('/admin/support', $this->data() + ['email' => $this->teacher->email])->assertRedirect();
        $id = DB::table('support_tickets')->sole()->id;
        $base = '/teacher/support/'.$id;
        $this->actingAs($this->teacher)->get('/teacher/notifications?filter=support')->assertSee('تذكرة جديدة')->assertSee('ملفات الفصل الثاني');
        $this->put('/teacher/notifications/read-all')->assertRedirect();
        $this->get('/teacher/support?unread=1')->assertDontSee('ملفات الفصل الثاني');
        $this->put($base.'/close')->assertRedirect($base);
        $this->get($base)->assertOk()->assertSee('إعادة فتح التذكرة')->assertDontSee('إرسال الرد');
        $this->post($base.'/reply', ['body' => 'رد متأخر', 'attachments' => [$this->pdf()]])->assertSessionHasErrors('ticket');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->put($base.'/reopen')->assertRedirect();
        $this->actingAs($this->admin)->get('/admin/support?category=content&priority=urgent')->assertSee('ملفات الفصل الثاني');
        $this->get('/admin/support?category=account')->assertDontSee('ملفات الفصل الثاني');
        $this->put('/admin/support/'.$id.'/close')->assertRedirect();
        $this->actingAs($this->teacher)->get('/teacher/notifications?filter=unread')->assertOk()->assertSee('أُغلقت التذكرة');
        $this->put('/teacher/support/read-all')->assertRedirect();
        $this->get('/teacher/notifications?filter=unread')->assertDontSee('ملفات الفصل الثاني');
    }

    public function test_old_notice_opens_the_page_with_its_message_and_only_marks_visible_replies_read(): void
    {
        $id = $this->open();
        $service = app(SupportTickets::class);
        foreach (range(1, 31) as $i) {
            $service->post($this->admin, $id, 'reply', ['body' => 'الرسالة رقم '.$i]);
        }
        $first = DB::table('support_messages')->where('from_staff', true)->min('id');
        $this->get('/teacher/support/'.$id.'?message='.$first)->assertOk()
            ->assertSee('الرسالة رقم 1')->assertDontSee('الرسالة رقم 31')->assertSee('الإشعارات غير المقروءة 30');
        $this->get('/teacher/support/'.$id)->assertSee('الإشعارات غير المقروءة 0');
        $this->get('/teacher/support/'.$id.'?message=999999')->assertNotFound();
    }

    public function test_invalid_messages_and_attachments_are_rejected_before_saving(): void
    {
        $this->actingAs($this->teacher)->post('/teacher/support', [])->assertSessionHasErrors(['body', 'subject', 'priority', 'category']);
        $this->post('/teacher/support', $this->data() + ['attachments' => [$this->pdf(), $this->pdf(), $this->pdf(), $this->pdf()]])->assertSessionHasErrors('attachments');
        foreach ([
            UploadedFile::fake()->createWithContent('fake.pdf', '<html>bad</html>'),
            UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'),
            UploadedFile::fake()->createWithContent('unsafe.svg', '<svg></svg>'),
        ] as $file) {
            $this->post('/teacher/support', $this->data() + ['attachments' => [$file]])->assertSessionHasErrors('attachments.0');
        }
        $this->assertDatabaseCount('support_tickets', 0);
        $this->assertSame([],Storage::disk('local')->allFiles());
    }
}
