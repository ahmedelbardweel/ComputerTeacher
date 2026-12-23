<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\User;
use App\Role;
use App\Services\DeviceManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function __construct(private DeviceManager $manager) {}

    public function index(Request $request, ?User $user = null): View
    {
        if ($user && ! $user->is($request->user()) && $request->user()->role !== Role::Owner) {
            abort_unless($user->role === Role::Teacher, 403);
        }
        $member = $user ?? $request->user();
        $own = $member->is($request->user());
        $this->manager->expireInactive($member);
        $current = $own ? $this->manager->current($request) : null;
        $devices = DB::table('user_devices')->where('user_id', $member->id)->orderByDesc('last_seen_at')->get();
        $events = DB::table('login_events')->where('user_id', $member->id)->latest('id')->paginate(15);
        $subscriptions = Subscription::current()->with('invoice')->whereHas('invoice', fn ($q) => $q
            ->where('user_id', $member->id)->where('status', 'paid')->where('mode', $member->accessMode()))->get();
        $slots = DB::table('subscription_devices')->whereIn('subscription_id', $subscriptions->modelKeys())->get();

        return view('security', compact('member', 'own', 'current', 'devices', 'events', 'subscriptions', 'slots'));
    }

    public function remove(Request $request, int $device): RedirectResponse
    {
        return $this->removeFor($request, $request->user(), $device);
    }

    public function removeFor(Request $request, User $user, int $device): RedirectResponse
    {
        if (! $user->is($request->user()) && $request->user()->role !== Role::Owner) {
            abort_unless($user->role === Role::Teacher, 403);
        }
        abort_if($user->is($request->user()) && $this->manager->current($request) === $device, 403);
        abort_unless(DB::table('user_devices')->where('user_id', $user->id)->where('id', $device)->delete(), 404);
        DB::table('account_events')->insert(['actor_id' => $request->user()->id, 'user_id' => $user->id, 'action' => 'إنهاء جلسة جهاز']);

        return back()->with('success', 'تم إنهاء جلسة الجهاز وتحرير مقاعده في الاشتراكات.');
    }

    public function others(Request $request): RedirectResponse
    {
        $this->manager->revoke($request->user(), $this->manager->current($request));

        return to_route('security.index')->with('success', 'تم تسجيل الخروج من الأجهزة الأخرى.');
    }

    public function limit(Request $request, Subscription $subscription): RedirectResponse
    {
        $request->validate(['device_limit' => 'required|integer|between:1,50'], ['device_limit.*' => 'اختر من جهاز واحد إلى 50 جهازًا.']);
        DB::transaction(function () use ($subscription, $request): void {
            $row = Subscription::lockForUpdate()->findOrFail($subscription->id);
            abort_unless($row->invoice->status === 'paid', 409);
            $limit = $request->integer('device_limit');
            if (DB::table('subscription_devices')->where('subscription_id', $row->id)->count() > $limit) {
                throw ValidationException::withMessages(['device_limit' => 'العدد أقل من الأجهزة المستخدمة. أنهِ جلسات الأجهزة الزائدة أولًا.']);
            }
            $row->device_limit = $limit;
            $row->save();
            DB::table('account_events')->insert(['actor_id' => $request->user()->id, 'user_id' => $row->invoice->user_id,
                'action' => 'تحديد أجهزة الاشتراك في الفاتورة '.$row->invoice->number.' إلى '.$limit]);
        });

        return back()->with('success','تم تحديث حد الأجهزة لهذا الاشتراك فقط.');
    }
}
