<?php

namespace App\Services;

use App\Models\User;
use App\Role;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupportTickets
{
    public const CATEGORIES = [
        'technical' => 'مشكلة تقنية', 'account' => 'الحساب وتسجيل الدخول',
        'billing' => 'الاشتراكات والدفع', 'content' => 'المقررات والملفات', 'other' => 'استفسار آخر',
    ];

    public const PRIORITIES = ['normal' => 'عادية', 'urgent' => 'عاجلة'];

    public const STATUSES = [
        'waiting_staff' => 'بانتظار الدعم', 'waiting_teacher' => 'بانتظار المعلم', 'closed' => 'مغلقة',
    ];

    public const EVENTS = [
        'opened' => 'تذكرة جديدة', 'reply' => 'رد جديد', 'closed' => 'أُغلقت التذكرة', 'reopened' => 'أُعيد فتح التذكرة',
    ];

    public function accessible(User $user): Builder
    {
        return DB::table('support_tickets as t')
            ->when(! $user->can('admin'), fn ($query) => $query->where('t.teacher_id', $user->id));
    }

    public function find(User $user, int $ticket): object
    {
        $row = $this->accessible($user)->where('t.id', $ticket)->first();
        abort_unless($row, 404);

        return $row;
    }

    public function unread(User $user): Builder
    {
        $staff = $user->can('admin');

        return DB::table('support_messages as m')->where('m.from_staff', ! $staff)
            ->when(! $staff, fn ($query) => $query->whereIn('m.ticket_id', $this->accessible($user)->select('t.id')))
            ->leftJoin($staff ? 'support_staff_reads as r' : 'teacher_notice_reads as r', function ($join) use ($staff, $user): void {
                $join->on($staff ? 'r.message_id' : 'r.item_id', '=', 'm.id')->where('r.user_id', $user->id);
                if (! $staff) {
                    $join->where('r.kind', 'support');
                }
            })->whereNull('r.user_id');
    }

    public function markRead(User $user, ?array $messageIds): void
    {
        $messages = $this->unread($user)->when($messageIds !== null, fn ($query) => $query->whereIn('m.id', $messageIds))
            ->select('m.id')->selectRaw('? as user_id', [$user->id]);
        if ($user->can('admin')) {
            DB::table('support_staff_reads')->insertOrIgnoreUsing(['message_id', 'user_id'], $messages);
        } else {
            $messages->selectRaw("'support' as kind, ? as read_at", [now()]);
            DB::table('teacher_notice_reads')->insertOrIgnoreUsing(['item_id', 'user_id', 'kind', 'read_at'], $messages);
        }
    }

    public function post(User $actor, ?int $ticket, string $kind, array $data = []): int
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($actor, $ticket, $kind, $data, &$paths): int {
                $staff = $actor->can('admin');
                $status = match ($kind) {
                    'closed' => 'closed',
                    'reopened' => 'waiting_staff',
                    default => $staff ? 'waiting_teacher' : 'waiting_staff',
                };
                if ($ticket === null) {
                    $teacher = $staff ? User::where('role', Role::Teacher)->where('is_active', true)
                        ->where('email', $data['email'])->firstOrFail() : $actor;
                    $ticket = DB::table('support_tickets')->insertGetId([
                        'teacher_id' => $teacher->id, 'subject' => $data['subject'], 'priority' => $data['priority'],
                        'category' => $data['category'], 'status' => $status, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                } else {
                    $row = $this->accessible($actor)->where('t.id', $ticket)->lockForUpdate()->first();
                    abort_unless($row, 404);
                    if (($row->status === 'closed') !== ($kind === 'reopened')) {
                        throw ValidationException::withMessages(['ticket' => 'تغيّرت حالة التذكرة. راجع المحادثة قبل المتابعة.']);
                    }
                }
                $message = DB::table('support_messages')->insertGetId([
                    'ticket_id' => $ticket, 'author_id' => $actor->id, 'from_staff' => $staff,
                    'kind' => $kind, 'body' => $data['body'] ?? null, 'created_at' => now(),
                ]);
                foreach ($data['attachments'] ?? [] as $file) {
                    $path = $file->store('support/'.$ticket, 'local');
                    if (! $path) {
                        throw ValidationException::withMessages(['attachments' => 'تعذّر حفظ المرفق. أعد المحاولة.']);
                    }
                    $paths[] = $path;
                    $name = preg_replace('/[\p{C}\/\\\\]+/u', '', $file->getClientOriginalName());
                    $extension = strtolower($file->getClientOriginalExtension());
                    $base = Str::limit(pathinfo($name, PATHINFO_FILENAME), 170, '') ?: 'attachment';
                    DB::table('support_attachments')->insert([
                        'message_id' => $message, 'path' => $path, 'name' => $base.'.'.$extension, 'size' => $file->getSize(),
                    ]);
                }
                DB::table('support_tickets')->where('id', $ticket)->update([
                    'status' => $status, 'last_message_id' => $message, 'updated_at' => now(),
                ]);

                return $ticket;
            });
        } catch (Throwable $error) {
            if ($paths) {
                Storage::disk('local')->delete($paths);
            }
            throw $error;
        }
    }
}
