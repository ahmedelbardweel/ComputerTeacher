<?php

namespace App\Services;

use App\Models\CourseFile;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeviceManager
{
    private const COOKIE = 'platform_device';

    private function label(Request $request): string
    {
        $agent = (string) $request->userAgent();
        $browser = match (true) {
            Str::contains($agent, ['Edg/', 'EdgiOS/', 'EdgA/']) => 'Edge',
            Str::contains($agent, ['Firefox/', 'FxiOS/']) => 'Firefox',
            Str::contains($agent, ['Chrome/', 'CriOS/']) => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'متصفح آخر',
        };
        $os = match (true) {
            str_contains($agent, 'Android') => 'Android',
            Str::contains($agent, ['iPhone', 'iPad']) => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'جهاز غير معروف',
        };

        return $browser.' · '.$os;
    }

    public function record(Request $request, User $user, string $result): void
    {
        DB::table('login_events')->insert(['user_id' => $user->id, 'label' => $this->label($request),
            'ip_address' => $request->ip(), 'result' => $result, 'created_at' => now()]);
    }

    public function current(Request $request): ?int
    {
        return $request->session()->get('device.'.$request->user()->id);
    }

    public function register(Request $request, bool $remember = false): void
    {
        $user = $request->user();
        $values = ['label' => $this->label($request), 'ip_address' => $request->ip(), 'last_seen_at' => now(), 'remembered' => $remember];
        $id = $this->rememberedDevice($request);
        if ($id) {
            DB::table('user_devices')->where('id', $id)->update($values);
        } else {
            $id = DB::table('user_devices')->insertGetId($values + ['user_id' => $user->id, 'created_at' => now()]);
        }
        $request->session()->put('device.'.$user->id, $id);
        Cookie::queue(Cookie::forever(self::COOKIE, (string) $id));
    }

    private function rememberedDevice(Request $request): ?int
    {
        $id = $request->cookie(self::COOKIE);

        return is_string($id) && ctype_digit($id) ? DB::table('user_devices')->where('user_id', $request->user()->id)->where('id', $id)->value('id') : null;
    }

    public function track(Request $request): bool
    {
        $user = $request->user();
        $id = $this->current($request);
        if (! $id && Auth::viaRemember()) {
            $id = $this->rememberedDevice($request);
            if (! $id || ! DB::table('user_devices')->where('id', $id)->where('remembered', true)->exists()) {
                return false;
            }
            $request->session()->put('device.'.$user->id, $id);
            $this->record($request, $user, 'remembered');
        }
        if (! $id) {
            // Sessions created before device tracking are enrolled on their first authenticated request.
            $this->register($request);

            return true;
        }
        $cacheKey = "device.ok.v1.{$user->id}.{$id}";
        $useCache = ! app()->runningUnitTests();
        if ($useCache && Cache::store('file')->get($cacheKey) === 1) {
            return true;
        }
        $device = DB::table('user_devices')->where('user_id', $user->id)->where('id', $id);
        $seen = $device->value('last_seen_at');
        if (! $seen) {
            return false;
        }
        if ($seen < now()->subMinute()->toDateTimeString()) {
            $device->update(['last_seen_at' => now(), 'ip_address' => $request->ip()]);
        }
        if ($useCache) {
            Cache::store('file')->put($cacheKey, 1, now()->addSeconds(20));
        }

        return true;
    }

    public function expireInactive(User $user): void
    {
        DB::table('user_devices')->where('user_id', $user->id)->where('remembered', false)
            ->where('last_seen_at', '<', now()->subMinutes((int) config('session.lifetime') + 1))->delete();
    }

    public function revoke(User $user, ?int $except = null): void
    {
        $ids = DB::table('user_devices')->where('user_id', $user->id)->when($except, fn ($query) => $query->where('id', '!=', $except))->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('user_devices')->whereIn('id', $ids)->delete();
            foreach ($ids as $revokedId) {
                Cache::store('file')->forget("device.ok.v1.{$user->id}.{$revokedId}");
            }
        }
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)->when($except, fn ($query) => $query->where('id', '!=', session()->getId()))->delete();
        }
    }

    public function forget(Request $request): void
    {
        $deviceId = $this->current($request);
        DB::table('user_devices')->where('user_id', $request->user()->id)->where('id', $deviceId)->delete();
        if ($deviceId) {
            Cache::store('file')->forget("device.ok.v1.{$request->user()->id}.{$deviceId}");
        }
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    public function canDownload(Request $request, CourseFile $file): bool
    {
        $user = $request->user();
        if ($file->is_free || $user->activeCourseAccess(manualOnly: true)->get($file->course_id)?->contains(fn ($term) => ! $file->term_id || $term === $file->term_id)) {
            return true;
        }
        $device = $this->current($request);
        $this->expireInactive($user);

        return DB::transaction(function () use ($user, $file, $device): bool {
            $matches = fn ($items) => $items->where('course_id', $file->course_id)->when($file->term_id, fn ($query, $term) => $query->where('term_id', $term));
            $subscriptions = Subscription::current()->whereHas('invoice', fn ($bill) => $bill->where('user_id', $user->id)
                ->where('mode', $user->accessMode())->where('status', 'paid')
                ->where(fn ($q) => $q->whereHas('offerings', $matches)
                    ->orWhereHas('addons', fn ($addon) => $addon->where('valid_until', '>=', today()->toDateString())->whereHas('offerings', $matches))))
                ->orderBy('id')->lockForUpdate()->get();
            if (! $device || ! DB::table('user_devices')->where('id', $device)->where('user_id', $user->id)->lockForUpdate()->first()) {
                return false;
            }
            $slots = DB::table('subscription_devices')->whereIn('subscription_id', $subscriptions->modelKeys())->lockForUpdate()->get();
            if ($slots->contains('device_id', $device)) {
                return true;
            }
            foreach ($subscriptions as $subscription) {
                if ($slots->where('subscription_id', $subscription->id)->count() < $subscription->device_limit) {
                    DB::table('subscription_devices')->insert(['subscription_id' => $subscription->id, 'device_id' => $device, 'created_at' => now()]);

                    return true;
                }
            }

            return false;
        }, 3);
    }
}
