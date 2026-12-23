<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseFile;
use App\Models\NewsPost;
use App\Models\Plan;
use App\Models\Testimonial;
use App\Models\User;
use App\Role;
use App\Services\PaymentGateways;
use App\Services\SiteOptions;
use App\Services\SubscriptionPricing;
use App\Services\TeacherServices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitorController extends Controller
{
    public function home(Request $request): View|RedirectResponse
    {
        if ($request->user() && ! $request->routeIs('visitor.preview')) {
            return to_route($request->user()->can('admin') ? 'admin' : 'teacher');
        }

        $site = SiteOptions::get();
        $isPreview = $request->routeIs('visitor.preview');

        $buildPayload = static function (): array {
            $gateway = app(PaymentGateways::class);
            $pricing = app(SubscriptionPricing::class);
            $services = app(TeacherServices::class);

            $planModels = Plan::with(['offerings.course.grade.stage', 'offerings.term.academicYear'])
                ->where('is_active', true)
                ->orderBy('amount')
                ->get()
                ->filter(fn (Plan $plan): bool => $plan->available())
                ->values();

            $mode = $gateway->mode();
            $plans = $planModels->map(function (Plan $plan) use ($pricing, $services, $mode): array {
                $quote = $pricing->quote($plan->amount, $plan->id, $mode);

                return [
                    'id' => (int) $plan->id,
                    'name' => (string) $plan->name,
                    'description' => $plan->description,
                    'price' => number_format($quote['total'] / 100, 2),
                    'days' => (int) $plan->days,
                    'device_limit' => (int) $plan->device_limit,
                    'trial_days' => (int) $plan->trial_days,
                    'discount' => (int) ($quote['discount'] ?? 0),
                    'offer' => (string) ($quote['offer'] ?? ''),
                    'offerings' => $plan->offerings->map(fn ($offering): array => [
                        'course' => (string) $offering->course->name,
                        'term' => (string) $offering->term->name,
                    ])->values()->all(),
                    'benefits' => array_values($services->planBenefits($plan->id)),
                ];
            })->all();

            $serviceCatalog = collect(TeacherServices::CATALOG)
                ->filter(fn (array $meta, string $code): bool => (bool) ($services->rules->get($code)?->enabled ?? true))
                ->map(fn (array $meta, string $code): array => [
                    'code' => $code,
                    'title' => $meta[0],
                    'icon' => $meta[1],
                    'description' => $meta[2],
                    'free' => ($services->rules->get($code)?->audience ?? 'everyone') === 'everyone',
                ])
                ->values()
                ->all();

            $installed = User::where('role', Role::Owner)->exists();
            $testimonials = Testimonial::approved()
                ->orderByDesc('is_featured')
                ->orderBy('position')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
                ->map(fn (Testimonial $review): array => [
                    'author_name' => (string) $review->author_name,
                    'author_role' => $review->author_role,
                    'rating' => (int) $review->rating,
                    'body' => (string) $review->body,
                    'is_featured' => (bool) $review->is_featured,
                ])
                ->all();
            $reviewMetrics = Testimonial::approved()
                ->selectRaw('count(*) as total, avg(rating) as average')
                ->first();
            $newsPosts = NewsPost::published()
                ->with('category')
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (NewsPost $post): array => [
                    'id' => (int) $post->id,
                    'title' => (string) $post->title,
                    'excerpt' => $post->excerpt,
                    'body' => (string) $post->body,
                    'cover_url' => $post->cover_path ? route('news.cover', $post->id) : null,
                    'url' => route('visitor.news', $post->id),
                    'is_pinned' => (bool) $post->is_pinned,
                    'category' => $post->category?->name,
                    'date' => ($post->published_at ?? $post->created_at)?->format('Y/m/d'),
                ])
                ->all();
            $landingStats = [
                'courses' => Course::visibleToTeachers()->count(),
                'files' => CourseFile::visibleToTeachers()->count(),
            ];

            return [
                'plans' => $plans,
                'installed' => $installed,
                'serviceCatalog' => $serviceCatalog,
                'testimonials' => $testimonials,
                'reviewAverage' => $reviewMetrics?->average !== null ? (float) $reviewMetrics->average : null,
                'reviewCount' => (int) ($reviewMetrics?->total ?? 0),
                'newsPosts' => $newsPosts,
                'landingStats' => $landingStats,
            ];
        };

        $payload = (app()->runningUnitTests() || $isPreview)
            ? $buildPayload()
            : Cache::store('file')->remember('visitor.home.v2', 120, $buildPayload);

        return view('visitors', ['site' => $site] + $payload);
    }

    public function news(NewsPost $post): View
    {
        abort_unless($post->is_published && (! $post->published_at || $post->published_at->isPast()), 404);
        $post->load(['category', 'author']);

        return view('visitors', [
            'site' => SiteOptions::get(),
            'page' => 'news',
            'title' => $post->title,
            'post' => $post,
            'installed' => User::where('role', Role::Owner)->exists(),
        ]);
    }

    public function sample(int $id): StreamedResponse|RedirectResponse
    {
        abort_unless(in_array($id, SiteOptions::get()['samples'], true), 404);

        return CourseFile::visibleToTeachers()->where('is_free', true)->findOrFail($id)->download();
    }

    public function policy(string $page): View
    {
        $site = SiteOptions::get();

        return view('visitors', ['site' => $site, 'page' => $page, 'title' => SiteOptions::POLICIES[$page], 'text' => $site['published'][$page] ?? null]);
    }

    public function worksheet(): View
    {
        return view('visitors', ['site' => SiteOptions::get(), 'page' => 'worksheet', 'title' => 'ورقة عمل · التفكير الخوارزمي']);
    }

    public function contact(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:180', 'body' => 'required|string|max:2000']);
        DB::table('visitor_messages')->insert($data + ['created_at' => now()]);

        return redirect()->to(route('home').'#contact')->with('success','وصلت رسالتك إلى فريق الدعم.');
    }
}
