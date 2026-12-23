<?php

namespace App\Http\Controllers;

use App\Services\TeacherNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherNotificationController extends Controller
{
    public function index(Request $request, TeacherNotifications $notifications): View
    {
        $request->validate(['filter' => 'nullable|in:unread,subscriptions,files,support,notice']);
        $query = $notifications->feed($request->user());
        match ($request->input('filter')) {
            'unread' => $query->whereNull('r.read_at'),
            'subscriptions' => $query->whereNotNull('n.ends_on'),
            'notice' => $query->where('n.kind', 'notice'),
            'support' => $query->where('n.kind', 'support'),
            'files' => $query->whereNotNull('n.course_id'),
            default => null,
        };
        $notices = $query->orderByRaw('CASE WHEN r.read_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('n.event_at')->orderByDesc('n.item_id')->orderBy('n.kind')->paginate(15)->withQueryString();

        return view('teacher.notifications', compact('notices'));
    }

    public function read(Request $request, TeacherNotifications $notifications, string $kind, int $item): RedirectResponse
    {
        $user = $request->user();
        abort_unless($notifications->feed($user)->where('n.kind', $kind)->where('n.item_id', $item)->exists(), 404);
        DB::table('teacher_notice_reads')->insertOrIgnore(['user_id' => $user->id, 'kind' => $kind, 'item_id' => $item, 'read_at' => now()]);
        Cache::store('file')->forget("nav.unread.v1.{$user->id}");

        return back();
    }

    public function readAll(Request $request, TeacherNotifications $notifications): RedirectResponse
    {
        $user = $request->user();
        $unread = $notifications->feed($user)->whereNull('r.read_at')->select(['n.kind', 'n.item_id'])
            ->selectRaw('? as user_id, ? as read_at', [$user->id, now()]);
        DB::table('teacher_notice_reads')->insertOrIgnoreUsing(['kind', 'item_id', 'user_id', 'read_at'], $unread);
        Cache::store('file')->forget("nav.unread.v1.{$user->id}");

        return to_route('teacher.notifications')->with('success', 'تم تحديد جميع الإشعارات كمقروءة.');
    }
}
