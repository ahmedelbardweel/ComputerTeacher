<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\TeacherServices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeacherServiceController extends Controller
{
    public function index(TeacherServices $services): View
    {
        return view('tools.manage', [
            'catalog' => TeacherServices::CATALOG,
            'audiences' => TeacherServices::AUDIENCES,
            'rules' => $services->rules,
            'plans' => Plan::orderBy('name')->get(['id', 'name', 'is_active'])->keyBy('id'),
        ]);
    }

    public function update(Request $request, string $service): RedirectResponse
    {
        $toggle = $request->routeIs('services.toggle');
        $data = $request->validate(['revision' => 'required|integer|min:1'] + ($toggle ? [
            'enabled' => 'required|boolean',
        ] : [
            'audience' => ['required', 'string', Rule::in(array_keys(TeacherServices::AUDIENCES))],
            'plans' => 'exclude_unless:audience,plans|required|array|list|min:1',
            'plans.*' => 'integer|distinct|exists:plans,id',
        ]), ['plans.required' => 'اختر باقة واحدة على الأقل.', 'plans.*.*' => 'اختر باقات متاحة في القائمة دون تكرار.']);
        $name = TeacherServices::CATALOG[$service][0];
        $action = DB::transaction(function () use ($request, $service, $toggle, $data, $name): string {
            $query = DB::table('teacher_services')->where('code', $service);
            $rule = $query->lockForUpdate()->first();
            abort_unless($rule, 404);
            if ($rule->revision !== $request->integer('revision')) {
                throw ValidationException::withMessages(['service' => 'تغيّرت الإعدادات. حدّث الصفحة وراجع خياراتك.']);
            }
            if ($toggle) {
                $changes = ['enabled' => $request->boolean('enabled')];
                $action = ($changes['enabled'] ? 'تفعيل ' : 'إيقاف ').$name;
            } else {
                $changes = ['audience' => $data['audience']];
                $action = 'تحديث إتاحة '.$name.' · '.TeacherServices::AUDIENCES[$data['audience']];
                DB::table('plan_services')->where('service', $service)->delete();
                if ($data['audience'] === 'plans') {
                    DB::table('plan_services')->insert(array_map(fn (int $plan): array => ['plan_id' => $plan, 'service' => $service], $data['plans']));
                }
            }
            $query->update($changes + ['revision' => $rule->revision + 1]);
            DB::table('account_events')->insert(['actor_id' => $request->user()->id, 'user_id' => $request->user()->id, 'action' => $action]);

            return $action;
        });

        return to_route('services.index')->with('success', 'تم '.$action.'.');
    }

    public function subscription(Subscription $subscription, TeacherServices $services): View
    {
        $invoice = $subscription->invoice;
        abort_unless($invoice->status === 'paid' && $subscription->ends_on >= today()->toDateString(), 404);

        return view('tools.subscription', [
            'subscription' => $subscription, 'invoice' => $invoice,
            'catalog' => TeacherServices::CATALOG, 'rules' => $services->rules,
            'included' => $services->planBenefits($invoice->plan_id),
            'overrides' => DB::table('subscription_services')->where('subscription_id', $subscription->id)->pluck('allowed', 'service'),
        ]);
    }

    public function saveSubscription(Request $request, Subscription $subscription): RedirectResponse
    {
        $data = $request->validate([
            'services' => ['required', 'array:'.implode(',', array_keys(TeacherServices::CATALOG))],
            'services.*' => 'required|string|in:inherit,allow,deny',
        ]);
        DB::transaction(function () use ($subscription, $request, $data): void {
            $invoice = Invoice::lockForUpdate()->findOrFail($subscription->invoice_id);
            $row = Subscription::lockForUpdate()->findOrFail($subscription->id);
            abort_unless($invoice->status === 'paid' && $row->ends_on >= today()->toDateString(), 404);
            foreach ($data['services'] as $code => $value) {
                $key = ['subscription_id' => $row->id, 'service' => $code];
                if ($value === 'inherit') {
                    DB::table('subscription_services')->where($key)->delete();
                } else {
                    DB::table('subscription_services')->updateOrInsert($key, ['allowed' => $value === 'allow']);
                }
            }
            DB::table('account_events')->insert(['actor_id' => $request->user()->id, 'user_id' => $invoice->user_id, 'action' => 'تخصيص خدمات اشتراك الفاتورة '.$invoice->number]);
        });

        return to_route('services.subscription',$subscription)->with('success','حُفظت خيارات هذا الاشتراك.');
    }
}
