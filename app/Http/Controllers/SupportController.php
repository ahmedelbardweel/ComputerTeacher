<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupportMessageRequest;
use App\Services\SupportTickets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupportController extends Controller
{
    public function __construct(private SupportTickets $tickets) {}

    private function prefix(Request $request): string
    {
        return $request->user()->can('admin') ? 'admin.support.' : 'teacher.support.';
    }

    public function index(Request $request): View
    {
        $request->validate([
            'q' => 'nullable|string|max:150', 'unread' => 'nullable|boolean',
            'status' => ['nullable', 'string', Rule::in(array_keys(SupportTickets::STATUSES))],
            'category' => ['nullable', 'string', Rule::in(array_keys(SupportTickets::CATEGORIES))],
            'priority' => ['nullable', 'string', Rule::in(array_keys(SupportTickets::PRIORITIES))],
        ]);
        $user = $request->user();
        $staff = $user->can('admin');
        $query = $this->tickets->accessible($user);
        $counts = (clone $query)->selectRaw('t.status, COUNT(*) as total')->groupBy('t.status')->pluck('total', 'status');
        $unread = $this->tickets->unread($user)->select('m.ticket_id')->distinct();
        $unreadCount = (clone $unread)->count('m.ticket_id');
        $query->join('users as u', 'u.id', '=', 't.teacher_id')
            ->join('support_messages as last_message', 'last_message.id', '=', 't.last_message_id')
            ->leftJoinSub($unread, 'new_messages', 'new_messages.ticket_id', '=', 't.id')
            ->select('t.*', 'u.name as teacher', 'last_message.body', 'last_message.kind', 'new_messages.ticket_id as unread');
        if ($request->boolean('unread')) {
            $query->whereNotNull('new_messages.ticket_id');
        }
        foreach (['category', 'priority', 'status'] as $field) {
            if ($request->filled($field)) {
                $query->where('t.'.$field, $request->input($field));
            }
        }
        if ($request->filled('q')) {
            $text = ltrim($request->input('q'), '#');
            $query->where(function ($search) use ($text, $staff): void {
                $search->where('t.subject', 'like', '%'.$text.'%');
                if (ctype_digit($text)) {
                    $search->orWhere('t.id', $text);
                }
                if ($staff) {
                    $search->orWhere('u.name', 'like', '%'.$text.'%')->orWhere('u.email', 'like', '%'.$text.'%');
                }
            });
        }
        $tickets = $query->orderByDesc('t.last_message_id')->paginate(15)->withQueryString();
        $base = $this->prefix($request);

        return view('support.index', compact('staff', 'base', 'counts', 'unreadCount', 'tickets'));
    }

    public function create(Request $request): View
    {
        $email = null;
        if ($request->user()->can('admin') && $request->filled('teacher')) {
            $email = DB::table('users')->where('id', $request->integer('teacher'))->where('role', 'teacher')->value('email');
        }

        return view('support.create', ['base' => $this->prefix($request), 'email' => $email]);
    }

    public function store(SupportMessageRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->post($request->user(), null, 'opened', $request->validated());

        return to_route($this->prefix($request).'show', $ticket)->with('success', 'فُتحت التذكرة بنجاح.');
    }

    public function show(Request $request, int $ticket): View
    {
        $user = $request->user();
        $row = $this->tickets->find($user, $ticket);
        $perPage = 30;
        $page = null;
        if ($request->filled('message')) {
            $target = $request->integer('message');
            $thread = DB::table('support_messages')->where('ticket_id', $ticket);
            abort_unless((clone $thread)->where('id', $target)->exists(), 404);
            $page = 1 + intdiv($thread->where('id', '>', $target)->count(), $perPage);
        }
        $messages = DB::table('support_messages as m')->join('users as a', 'a.id', '=', 'm.author_id')
            ->where('m.ticket_id', $ticket)->select('m.*', 'a.name as author')
            ->orderByDesc('m.id')->paginate($perPage, ['*'], 'page', $page);
        $ids = $messages->pluck('id')->all();
        $attachments = DB::table('support_attachments')->whereIn('message_id', $ids)
            ->orderBy('id')->get(['id', 'message_id', 'name', 'size'])->groupBy('message_id');
        if ($ids && ! $request->isMethod('HEAD')) {
            $this->tickets->markRead($user, $ids);
        }

        return view('support.show', [
            'base' => $this->prefix($request), 'ticket' => $row, 'messages' => $messages, 'attachments' => $attachments,
            'teacher' => DB::table('users')->where('id', $row->teacher_id)->first(['name', 'email']),
        ]);
    }

    public function reply(SupportMessageRequest $request, int $ticket): RedirectResponse
    {
        $this->tickets->post($request->user(), $ticket, 'reply', $request->validated());

        return to_route($this->prefix($request).'show', $ticket)->with('success', 'تم إرسال ردّك.');
    }

    public function status(Request $request, int $ticket, string $action): RedirectResponse
    {
        $closing = $action === 'close';
        $this->tickets->post($request->user(), $ticket, $closing ? 'closed' : 'reopened');

        return to_route($this->prefix($request).'show', $ticket)->with('success', $closing ? 'تم إغلاق التذكرة.' : 'أُعيد فتح التذكرة.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->tickets->markRead($request->user(), null);

        return to_route($this->prefix($request).'index')->with('success', 'تم تحديد إشعارات الدعم كمقروءة.');
    }

    public function download(Request $request, int $ticket, int $attachment): StreamedResponse
    {
        $this->tickets->find($request->user(), $ticket);
        $file = DB::table('support_attachments as f')->join('support_messages as m', 'm.id', '=', 'f.message_id')
            ->where('m.ticket_id', $ticket)->where('f.id', $attachment)->first(['f.path', 'f.name']);
        $disk = Storage::disk('local');
        abort_unless($file && $disk->exists($file->path),404);

        return $disk->download($file->path,$file->name,[
            'Content-Type' => 'application/octet-stream', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
