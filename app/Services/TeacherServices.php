<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TeacherServices
{
    public const CATALOG = DocumentCatalog::TYPES + [
        'questions' => ['بنك الأسئلة', 'categories', 'أنشئ أسئلتك واحفظ إجاباتها ودرجاتها.'],
        'license' => ['دورة الرخصة المهنية', 'license.index', 'تعلّم بالترتيب الذي يناسبك وتابع تقدّمك.'],
        'print' => ['الطباعة وتصدير PDF', 'print', 'اطبع مستنداتك أو نزّلها بصيغة PDF من صفحة المعاينة.'],
    ];

    public const AUDIENCES = [
        'everyone' => 'كل المعلمين',
        'subscribers' => 'كل المشتركين',
        'plans' => 'باقات محددة',
        'individual' => 'اشتراكات فردية فقط',
    ];

    public readonly Collection $rules;

    private ?Collection $restrictedTemplates = null;

    public function __construct()
    {
        $links = DB::table('plan_services')->get()->groupBy('service');
        $this->rules = DB::table('teacher_services')->get()->keyBy('code')->only(array_keys(self::CATALOG));
        foreach ($this->rules as $code => $rule) {
            $rule->plans = $links->get($code, collect())->pluck('plan_id')->all();
        }
    }

    private function includes(object $rule, int $planId): bool
    {
        return $rule->audience === 'subscribers' || ($rule->audience === 'plans' && in_array($planId, $rule->plans, true));
    }

    /** @return array<string,string> Subscription benefits, excluding public tools. */
    public function planBenefits(int $planId): array
    {
        $benefits = [];
        foreach ($this->rules as $code => $rule) {
            if ($rule->enabled && $this->includes($rule, $planId)) {
                $benefits[$code] = self::CATALOG[$code][0];
            }
        }

        foreach ($this->templates() as $template) {
            $service = $this->rules->get($template->kind);
            if ($service?->enabled && ($service->audience === 'everyone' || isset($benefits[$template->kind]))
                && DocumentTemplates::eligible($template, [$planId])) {
                $benefits['template-'.$template->id] = 'قالب '.DocumentCatalog::TYPES[$template->kind][3].' · '.$template->name;
            }
        }

        return $benefits;
    }

    private function templates(): Collection
    {
        return $this->restrictedTemplates ??= app(DocumentTemplates::class)->catalog(publishedOnly: true)->where('audience', '!=', 'everyone');
    }

    public function activeBenefits(User $teacher): array
    {
        $benefits = $this->allowed($teacher);
        if ($this->templates()->isNotEmpty()) {
            $plans = self::activePlans($teacher)->all();
            foreach ($this->templates() as $template) {
                if (isset($benefits[$template->kind]) && DocumentTemplates::eligible($template, $plans)) {
                    $benefits['template-'.$template->id] = $template->name;
                }
            }
        }

        return $benefits;
    }

    public function addsBenefits(User $teacher, int $planId): bool
    {
        $included = $this->planBenefits($planId);

        return $included && array_diff_key($included, $this->activeBenefits($teacher));
    }

    /** @return Collection<int,int> Plan IDs keyed by active subscription ID. */
    public static function activePlans(User $teacher): Collection
    {
        return Subscription::current()->join('invoices', 'invoices.id', '=', 'subscriptions.invoice_id')
            ->where('invoices.user_id', $teacher->id)->where('invoices.status', 'paid')
            ->where('invoices.mode', $teacher->accessMode())->where('invoices.kind', '!=', 'addon')
            ->pluck('invoices.plan_id', 'subscriptions.id');
    }

    /** @return array<string,string> Service names keyed by code. */
    public function allowed(User $teacher): array
    {
        $enabled = $this->rules->where('enabled', true);
        $subscriptions = collect();
        $overrides = collect();
        if ($enabled->contains(fn (object $rule): bool => $rule->audience !== 'everyone')) {
            $subscriptions = self::activePlans($teacher);
            if ($subscriptions->isNotEmpty()) {
                $overrides = DB::table('subscription_services')->whereIn('subscription_id', $subscriptions->keys())
                    ->get()->groupBy('service');
            }
        }
        $allowed = [];
        foreach ($enabled as $code => $rule) {
            $exceptions = $overrides->get($code, collect())->pluck('allowed', 'subscription_id');
            if ($rule->audience === 'everyone' || $subscriptions->contains(
                fn (int $planId, int $subscriptionId): bool => (bool) ($exceptions[$subscriptionId] ?? $this->includes($rule, $planId))
            )) {
                $allowed[$code] = self::CATALOG[$code][0];
            }
        }

        return $allowed;
    }
}
