<?php

namespace App\Services;

use App\Models\CourseFile;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TeacherNotifications
{
    public const LABELS = ['notice' => 'إشعار الإدارة', 'scheduled' => 'تجديد مجدول', 'support' => 'الدعم الفني', 'file' => 'ملف جديد', 'active' => 'اشتراك نشط', 'ending' => 'اشتراك قارب على الانتهاء', 'expired' => 'انتهى الاشتراك', 'suspended' => 'اشتراك موقوف'];

    // Build the feed from visible resources, so withdrawn files disappear immediately.
    public function feed(User $teacher): Builder
    {
        $files = CourseFile::visibleToTeachers()
            ->where('course_files.created_at', '>=', $teacher->created_at)
            ->whereNotIn('course_files.course_id', DB::table('teacher_course_preferences')->select('course_id')->where('user_id', $teacher->id)->where('hidden', true))
            ->selectRaw("'file' as kind, course_files.id as item_id, course_files.name as title, course_files.course_id, course_files.created_at as event_at, NULL as ends_on, NULL as ticket_id, NULL as ticket_event")
            ->toBase();
        $bills = DB::table('subscriptions as s')->join('invoices as i', 'i.id', '=', 's.invoice_id')
            ->where('i.user_id', $teacher->id)->where('i.status', 'paid')->where('i.mode', $teacher->accessMode())
            ->selectRaw("CASE WHEN s.ends_on < ? THEN 'expired' WHEN s.suspended_at IS NOT NULL THEN 'suspended' WHEN s.starts_on > ? THEN 'scheduled' WHEN s.ends_on <= ? THEN 'ending' ELSE 'active' END as kind,
                i.id as item_id, i.plan_name as title, NULL as course_id, s.updated_at as event_at, s.ends_on, NULL as ticket_id, NULL as ticket_event",
                [today()->toDateString(), today()->toDateString(), today()->addDays(7)->toDateString()]);

        $support = DB::table('support_messages as m')->join('support_tickets as t', 't.id', '=', 'm.ticket_id')
            ->where('t.teacher_id', $teacher->id)->where('m.from_staff', true)
            ->selectRaw("'support' as kind, m.id as item_id, t.subject as title, NULL as course_id, m.created_at as event_at, NULL as ends_on, t.id as ticket_id, m.kind as ticket_event");

        $announcements = DB::table('announcements as a')->join('announcement_recipients as ar', 'ar.announcement_id', '=', 'a.id')
            ->where('ar.user_id', $teacher->id)
            ->selectRaw("'notice' as kind, a.id as item_id, a.title, NULL as course_id, a.created_at as event_at, NULL as ends_on, NULL as ticket_id, a.body as ticket_event");

        return DB::query()->fromSub($files->unionAll($bills)->unionAll($support)->unionAll($announcements), 'n')
            ->leftJoin('teacher_notice_reads as r', fn ($join) => $join->on('r.kind', '=', 'n.kind')->on('r.item_id', '=', 'n.item_id')->where('r.user_id', $teacher->id))
            ->leftJoin('courses as c', 'c.id', '=', 'n.course_id')
            ->select('n.*', 'r.read_at', 'c.name as course_name');
    }

    public function unread(User $teacher): int
    {
        return $this->feed($teacher)->whereNull('r.read_at')->count();
    }
}
