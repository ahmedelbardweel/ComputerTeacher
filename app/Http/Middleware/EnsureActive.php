<?php

namespace App\Http\Middleware;

use App\Services\SiteOptions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'هذا الحساب موقوف. تواصل مع الإدارة.']);
        }

        $site = SiteOptions::read();
        $request->attributes->set('siteOptions', $site);
        if ($site['maintenance'] && ! $request->user()?->can('admin') && ! $request->routeIs('login', 'login.submit', 'logout', 'setup', 'setup.*', 'billing.return', 'site.logo', 'password.*')) {
            return response()->view('maintenance', compact('site'), 503, ['Retry-After' => '600', 'Cache-Control' => 'no-store']);
        }

        return $next($request);
    }
}
