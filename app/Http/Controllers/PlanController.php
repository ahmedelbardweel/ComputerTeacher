<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlanRequest;
use App\Models\CourseOffering;
use App\Models\Invoice;
use App\Models\Plan;
use App\Services\PaymentGateways;
use App\Services\SubscriptionPricing;
use App\Services\TeacherServices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request, PaymentGateways $gateway, SubscriptionPricing $pricing, TeacherServices $services): View
    {
        $teacher = $request->user()->can('teacher');
        $plans = Plan::with(['offerings.course.grade.stage', 'offerings.term.academicYear'])
            ->when($teacher, fn ($query) => $query->where('is_active', true))
            ->orderBy('amount')->get();
        if ($teacher) {
            $plans = $plans->filter(fn (Plan $plan) => $plan->available());
        }

        $settings = $gateway->settings();
        $mode = $gateway->mode($settings);
        $quotes = $teacher ? $plans->mapWithKeys(fn ($plan) => [$plan->id => $pricing->quote($plan->amount, $plan->id, $mode)]) : collect();
        $usedTrials = $teacher ? Invoice::where('user_id', $request->user()->id)->where('kind', 'trial')->pluck('plan_id') : collect();

        return view('billing.plans', [
            'benefits' => $plans->mapWithKeys(fn (Plan $plan): array => [$plan->id => $services->planBenefits($plan->id)]),
            'availableServices' => $teacher ? $services->activeBenefits($request->user()) : [],
            'subscribedPlans' => $teacher ? Invoice::where('user_id', $request->user()->id)->where('mode', $request->user()->accessMode())->where('status', 'paid')->whereHas('subscription', fn ($subscription) => $subscription->where('ends_on', '>=', today()->toDateString()))->pluck('plan_id') : collect(),
            'quotes' => $quotes, 'usedTrials' => $usedTrials,
            'plans' => $plans, 'teacher' => $teacher, 'available' => $gateway->available($settings), 'mode' => $gateway->mode($settings),
            'access' => $teacher ? $request->user()->activeCourseAccess() : collect(),
        ]);
    }

    public function form(?Plan $plan = null): View
    {
        $plan ??= new Plan;
        $offerings = CourseOffering::with(['course.grade.stage', 'term.academicYear'])->latest('id')->get();

        return view('billing.form', compact('plan', 'offerings'));
    }

    public function save(PlanRequest $request, ?Plan $plan = null): RedirectResponse
    {
        DB::transaction(function () use ($plan, $request): void {
            $item = $plan ? Plan::lockForUpdate()->findOrFail($plan->id) : new Plan;
            $item->fill($request->safe()->only(['name', 'description', 'days', 'is_active']));
            $item->amount = $request->amount();
            $item->trial_days = $request->validated('trial_days', $item->trial_days ?? 0);
            $item->device_limit = $request->validated('device_limit', $item->device_limit ?? 4);
            if ($item->exists) {
                $item->revision++;
            }
            $item->save();
            $item->offerings()->sync($request->validated('offerings'));
        });

        return to_route('plans.index')->with('success', 'تم حفظ الباقة. الفواتير السابقة تحتفظ بالسعر والمقررات الأصلية.');
    }
}
