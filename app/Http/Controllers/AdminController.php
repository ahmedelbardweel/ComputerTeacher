<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Role;
use App\Services\PaymentGateways;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(PaymentGateways $gateways): View
    {
        $totals = User::query()->selectRaw('COUNT(*) as total, SUM(is_active) as active, SUM(CASE WHEN role = ? THEN 1 ELSE 0 END) as teachers', [Role::Teacher->value])->first();
        $recent = auth()->user()->can('view-users') ? User::query()->when(! auth()->user()->can('manage-users'), fn ($q) => $q->where('role', Role::Teacher))->latest('id')->limit(5)->get() : collect();
        $counts = User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');

        $settings = $gateways->settings();
        $available = $gateways->available($settings);
        $mode = $gateways->mode($settings);

        return view('admin', compact('totals', 'recent', 'counts', 'available', 'mode'));
    }

    public function activity(): View
    {
        $events = DB::table('account_events as e')->join('users as actor', 'actor.id', '=', 'e.actor_id')->join('users as member', 'member.id', '=', 'e.user_id')->select('e.*', 'actor.name as actor', 'member.name as member')->orderByDesc('e.id')->paginate(15);

        return view('activity', compact('events'));
    }
}
