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
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitorController extends Controller
{
    public function home(Request $request, PaymentGateways $gateway, SubscriptionPricing $pricing, TeacherServices $services): View|RedirectResponse
    {
        if ($request->user() && ! $request->routeIs('visitor.preview')) {
            return to_route($request->user()->can('admin') ? 'admin' : 'teacher');
        }
        $site = SiteOptions::get();
        $request->validate(['q' => 'nullable|string|max:100']);
        $courses = Course::visibleToTeachers()->with('grade.stage')->when($request->filled('q'), fn ($q) => $q->where('courses.name', 'like', '%'.$request->input('q').'%'))
            ->orderBy('courses.name')->paginate(6)->withQueryString()->fragment('courses');
        $plans = Plan::with(['offerings.course.grade.stage', 'offerings.term.academicYear'])->where('is_active', true)->orderBy('amount')->get()->filter(fn (Plan $plan): bool => $plan->available());
        $mode = $gateway->mode();
        $quotes = $plans->mapWithKeys(fn (Plan $plan): array => [$plan->id => $pricing->quote($plan->amount, $plan->id, $mode)]);
        $benefits = $plans->mapWithKeys(fn (Plan $plan): array => [$plan->id => $services->planBenefits($plan->id)]);
        $features = [];
        foreach ($benefits as $items) {
            $features += $items;
        }
        $publicTools = $services->rules->where('enabled', true)->where('audience', 'everyone')->keys()->map(fn (string $code): string => TeacherServices::CATALOG[$code][0]);
        $serviceCatalog = collect(TeacherServices::CATALOG)
            ->filter(fn (array $meta, string $code): bool => (bool) ($services->rules->get($code)?->enabled ?? true))
            ->map(fn (array $meta, string $code): array => [
                'code' => $code,
                'title' => $meta[0],
                'icon' => $meta[1],
                'description' => $meta[2],
                'free' => ($services->rules->get($code)?->audience ?? 'everyone') === 'everyone',
            ])
            ->values();
        $samples = CourseFile::visibleToTeachers()->where('is_free', true)->whereKey($site['samples'])->with('course')->get();
        $installed = User::where('role', Role::Owner)->exists();
        $testimonials = Testimonial::approved()
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderByDesc('id')
            ->limit(6)
            ->get();
        $reviewAverage = Testimonial::approved()->avg('rating');
        $reviewCount = Testimonial::approved()->count();
        $newsPosts = NewsPost::published()
            ->with('category')
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
        $landingStats = [
            'courses' => Course::visibleToTeachers()->count(),
            'files' => CourseFile::visibleToTeachers()->count(),
            'teachers' => User::where('role', Role::Teacher)->where('is_active', true)->count(),
        ];

        return view('visitors', compact(
            'site',
            'courses',
            'plans',
            'benefits',
            'features',
            'quotes',
            'samples',
            'installed',
            'publicTools',
            'serviceCatalog',
            'testimonials',
            'reviewAverage',
            'reviewCount',
            'newsPosts',
            'landingStats',
        ));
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
