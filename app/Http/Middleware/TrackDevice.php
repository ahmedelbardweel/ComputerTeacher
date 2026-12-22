<?php

namespace App\Http\Middleware;

use App\Services\DeviceManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackDevice
{
    public function __construct(private DeviceManager $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_active && ! $this->devices->track($request)) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->withErrors(['email' => 'انتهت جلسة هذا الجهاز. سجّل الدخول من جديد.']);
        }

        return $next($request);
    }
}
