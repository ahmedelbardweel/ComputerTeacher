<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\Plan;
use App\Services\SubscriptionPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MarketingController extends Controller
{
    public function index(SubscriptionPricing $pricing): View
    {
        return view('billing.marketing', [
            'plans' => Plan::orderBy('name')->get(),
            'items' => CourseOffering::with(['course.grade.stage', 'term.academicYear'])->latest('id')->get(),
            'offers' => DB::table('promotions as p')->leftJoin('plans as b', 'b.id', '=', 'p.plan_id')
                ->select('p.*', 'b.name as plan')->orderByDesc('p.id')->paginate(15),
            'tax' => $pricing->tax(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'code' => ['nullable', 'string', 'regex:/^[a-zA-Z0-9_-]{3,40}$/D'],
            'plan_id' => 'nullable|integer|exists:plans,id', 'type' => 'required|in:fixed,percent',
            'value' => ['required', 'numeric', 'min:0.01', 'regex:/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/D', $request->input('type') === 'percent' ? 'max:99.99' : 'max:999999.99'],
            'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'usage_limit' => 'nullable|integer|between:1,1000000',
        ], ['code.*' => 'استخدم من 3 إلى 40 حرفًا إنجليزيًا أو رقمًا أو شرطة.', 'value.*' => 'قيمة الخصم غير صالحة. النسبة أقل من 100%.', 'ends_on.*' => 'تحقق من تاريخ انتهاء العرض.']);
        $data['code'] = filled($data['code'] ?? null) ? strtoupper($data['code']) : null;
        $data['value'] = SubscriptionPricing::minor((string) $data['value']);
        if (! DB::table('promotions')->insertOrIgnore($data + ['created_at' => now(), 'updated_at' => now()])) {
            return back()->withErrors(['code' => 'الكود مستخدم بالفعل.'])->withInput();
        }

        return to_route('marketing.index')->with('success', 'حُفظ العرض.');
    }

    public function toggle(Request $request, int $promotion): RedirectResponse
    {
        $request->validate(['enabled' => 'required|boolean']);
        DB::table('promotions')->where('id', $promotion)->update(['enabled' => $request->boolean('enabled'), 'updated_at' => now()]);

        return back()->with('success', 'تم تحديث حالة العرض.');
    }

    public function price(Request $request): RedirectResponse
    {
        $data = $request->validate(['offering' => 'required|integer|exists:course_offerings,id',
            'price' => ['nullable', 'numeric', 'min:1', 'regex:/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/D']]);
        CourseOffering::whereKey($data['offering'])->update(['addon_amount' => $request->filled('price') ? SubscriptionPricing::minor((string) $data['price']) : null]);

        return back()->with('success', 'تم تحديث سعر المقرر الإضافي.');
    }

    public function tax(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => 'sometimes|boolean', 'seller' => 'required_if:enabled,1|nullable|string|max:150',
            'vat' => 'required_if:enabled,1|nullable|string|max:50', 'address' => 'required_if:enabled,1|nullable|string|max:255',
            'registration' => 'nullable|string|max:60', 'note' => 'nullable|string|max:350',
            'method' => 'required|in:inclusive,exclusive', 'rate' => ['required_if:enabled,1', 'nullable', 'numeric', 'between:0,100', 'decimal:0,2'],
        ], ['required_if' => 'أكمل بيانات المنشأة والرقم الضريبي والنسبة قبل التفعيل.']);
        $data['enabled'] = $request->boolean('enabled');
        $data['rate'] = (int) round((float) ($data['rate'] ?? 0) * 100);
        DB::table('billing_preferences')->upsert([['id' => 1, 'tax' => json_encode($data, JSON_THROW_ON_ERROR)]], ['id'], ['tax']);

        return back()->with('success', 'تم حفظ إعدادات الفواتير للطلبات الجديدة.');
    }
}
