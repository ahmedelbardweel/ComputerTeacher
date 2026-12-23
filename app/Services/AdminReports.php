<?php

namespace App\Services;

use App\Role;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminReports
{
    public const METRICS = [
        'revenue' => ['الإيرادات', 'billing.index'],
        'subscriptions' => ['اشتراكات جديدة', 'plans.index'],
        'teachers' => ['معلمون جدد', 'users.index'],
        'previews' => ['مشاهدات الملفات', 'eye'],
        'downloads' => ['التحميلات', 'download'],
    ];

    public function summary(string $from, string $to, string $mode, string $metric): array
    {
        $until = CarbonImmutable::parse($to)->addDay()->toDateString();
        $teachers = DB::table('users')->where('role', Role::Teacher->value);
        $accounts = (clone $teachers)->selectRaw('COUNT(*) as total, COUNT(email_verified_at) as email_verified, COUNT(phone_verified_at) as phone_verified, COALESCE(SUM(is_active),0) as active')->first();
        $logins = DB::table('login_events as e')->join('users as u', 'u.id', '=', 'e.user_id')
            ->where('u.role', Role::Teacher->value)->whereIn('e.result', ['success', 'remembered'])
            ->where('e.created_at', '>=', $from)->where('e.created_at', '<', $until)
            ->distinct()->count('e.user_id');

        $paid = DB::table('invoices as i')->where('i.status', 'paid')->where('i.mode', $mode)->where('i.currency', 'SAR');
        $subscriptions = $this->subscriptionSnapshot(clone $paid);
        $paid->where('i.amount', '>', 0)->where('i.paid_at', '>=', $from)->where('i.paid_at', '<', $until);
        $gateways = (clone $paid)->selectRaw('i.gateway, COUNT(*) as payments, SUM(i.amount) as amount')
            ->groupBy('i.gateway')->get()->keyBy('gateway');
        $plans = (clone $paid)->selectRaw('i.plan_name, COUNT(*) as payments, SUM(i.amount) as amount')
            ->groupBy('i.plan_name')->orderByDesc('amount')->orderBy('i.plan_name')->limit(5)->get();

        $courses = (clone $paid)->join('invoice_offerings as io', 'io.invoice_id', '=', 'i.id')
            ->join('course_offerings as co', 'co.id', '=', 'io.course_offering_id')->join('courses as c', 'c.id', '=', 'co.course_id')
            ->selectRaw('c.id, c.name, COUNT(DISTINCT i.id) as purchases, COUNT(DISTINCT i.user_id) as teachers')
            ->groupBy('c.id', 'c.name')->orderByDesc('purchases')->orderBy('c.name')->limit(10)->get();
        $tax = 0;
        foreach ((clone $paid)->select('i.pricing')->cursor() as $invoice) {
            $tax += (int) (json_decode($invoice->pricing ?? '{}', true)['tax'] ?? 0);
        }
        $refunds = DB::table('invoices')->where('status', 'refunded')->where('mode', $mode)->where('currency', 'SAR')
            ->where('paid_at', '>=', $from)->where('paid_at', '<', $until)->sum('amount');
        $expenses = $mode === 'live' ? DB::table('operating_expenses')->whereBetween('spent_on', [$from, $to])->orderByDesc('spent_on')->get() : collect();
        $activity = DB::table('file_daily_stats')->whereBetween('activity_date', [$from, $to]);
        $rankings = [
            'previews' => $this->topFiles(clone $activity, 'previews'),
            'downloads' => $this->topFiles(clone $activity, 'downloads'),
        ];

        $registrations = $teachers->where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw('DATE(created_at) as day_key, COUNT(*) as teachers')
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day_key');
        $sales = $paid->leftJoin('subscriptions as s', 's.invoice_id', '=', 'i.id')
            ->selectRaw('DATE(i.paid_at) as day_key, COUNT(s.id) as subscriptions, SUM(i.amount) as revenue')
            ->groupByRaw('DATE(i.paid_at)')->get()->keyBy('day_key');
        $files = $activity->selectRaw('activity_date, SUM(previews) as previews, SUM(downloads) as downloads')
            ->groupBy('activity_date')->get()->keyBy('activity_date');
        $totals = [
            'teachers' => $registrations->sum('teachers'),
            'subscriptions' => $sales->sum('subscriptions'),
            'revenue' => $sales->sum('revenue'),
            'previews' => $files->sum('previews'),
            'downloads' => $files->sum('downloads'),
        ];
        $series = match ($metric) {
            'teachers' => $registrations,
            'revenue','subscriptions' => $sales,
            'previews','downloads' => $files,
        };
        $trend = $this->trend($series, $metric, $from, $to);

        $profit = $totals['revenue'] - $tax - $expenses->sum('amount');

        return compact('tax', 'profit', 'expenses', 'refunds', 'courses', 'accounts', 'logins', 'subscriptions', 'gateways', 'plans', 'rankings', 'totals', 'trend');
    }

    private function subscriptionSnapshot(Builder $paid): object
    {
        $today = today()->toDateString();
        $active = 's.starts_on <= ? AND s.ends_on >= ? AND s.suspended_at IS NULL';

        return $paid->join('subscriptions as s', 's.invoice_id', '=', 'i.id')
            ->selectRaw("COUNT(CASE WHEN $active THEN 1 END) as active,
                COUNT(DISTINCT CASE WHEN $active THEN i.user_id END) as subscribers,
                COUNT(CASE WHEN $active AND s.ends_on <= ? THEN 1 END) as ending,
                COUNT(CASE WHEN s.ends_on < ? THEN 1 END) as expired,
                COUNT(CASE WHEN s.ends_on >= ? AND s.suspended_at IS NOT NULL THEN 1 END) as suspended",
                [$today, $today, $today, $today, $today, $today, today()->addDays(7)->toDateString(), $today, $today])
            ->first();
    }

    private function topFiles(Builder $activity, string $metric): Collection
    {
        $ranked = $activity->select('course_file_id')->selectRaw("SUM($metric) as hits")
            ->where($metric, '>', 0)->groupBy('course_file_id')
            ->orderByDesc('hits')->orderBy('course_file_id')->limit(10);

        return DB::query()->fromSub($ranked, 'r')
            ->leftJoin('course_files as f', 'f.id', '=', 'r.course_file_id')
            ->leftJoin('courses as c', 'c.id', '=', 'f.course_id')
            ->orderByDesc('r.hits')->orderBy('r.course_file_id')
            ->get(['r.course_file_id', 'r.hits', 'f.name', 'f.course_id', 'c.name as course']);
    }

    /** @return array{interval:string, points:list<array{from:string,to:string,value:int}>} */
    private function trend(Collection $series, string $metric, string $from, string $to): array
    {
        $day = CarbonImmutable::parse($from);
        $end = CarbonImmutable::parse($to);
        $days = $day->diffInDays($end) + 1;
        $interval = match (true) {
            $days <= 31 => 'يومي',
            $days <= 182 => 'أسبوعي',
            default => 'شهري',
        };
        $points = [];
        while ($day <= $end) {
            $first = $day;
            $last = match ($interval) {
                'يومي' => $day,
                'أسبوعي' => $day->addDays(6),
                default => $day->endOfMonth()->startOfDay(),
            };
            $last = $last->min($end);
            $value = 0;
            while ($day <= $last) {
                $value += (int) ($series->get($day->toDateString())?->{$metric} ?? 0);
                $day = $day->addDay();
            }
            $points[] = ['from' => $first->toDateString(), 'to' => $last->toDateString(), 'value' => $value];
        }

        return compact('interval', 'points');
    }
}
