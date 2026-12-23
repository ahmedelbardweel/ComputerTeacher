<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use App\Services\SiteOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'q' => 'nullable|string|max:120',
            'status' => 'nullable|in:approved,pending',
            'edit' => 'nullable|integer',
        ]);

        $query = Testimonial::with('user');

        if ($request->filled('q')) {
            $search = '%'.$request->input('q').'%';
            $query->where(fn ($q) => $q->where('author_name', 'like', $search)
                ->orWhere('author_role', 'like', $search)
                ->orWhere('body', 'like', $search));
        }

        if ($request->input('status') === 'approved') {
            $query->where('is_approved', true);
        } elseif ($request->input('status') === 'pending') {
            $query->where('is_approved', false);
        }

        $reviews = $query
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $editing = $request->filled('edit') ? Testimonial::find($request->integer('edit')) : null;

        $avg = Testimonial::approved()->avg('rating');
        $stats = [
            'total' => Testimonial::count(),
            'approved' => Testimonial::approved()->count(),
            'pending' => Testimonial::where('is_approved', false)->count(),
            'average' => $avg ? number_format((float) $avg, 1) : '—',
        ];

        return view('reviews.admin', compact('reviews', 'editing', 'stats'));
    }

    public function save(Request $request, ?Testimonial $testimonial = null): RedirectResponse
    {
        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:120'],
            'author_role' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'max:1500'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_approved' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ], [
            'author_name.required' => 'أدخل اسم العميل أو المعلم.',
            'rating.required' => 'اختر التقييم من 1 إلى 5 نجوم.',
            'body.required' => 'أدخل نص رأي العميل.',
        ]);

        $isNew = ! $testimonial?->exists;
        $record = $testimonial ?? new Testimonial;

        $record->fill([
            'author_name' => trim($data['author_name']),
            'author_role' => filled($data['author_role'] ?? null) ? trim($data['author_role']) : null,
            'rating' => (int) $data['rating'],
            'body' => trim($data['body']),
            'position' => (int) ($data['position'] ?? 0),
            'is_approved' => $request->boolean('is_approved'),
            'is_featured' => $request->boolean('is_featured'),
        ])->save();

        SiteOptions::flushHomepageCache();

        return to_route('reviews.index')->with('success', $isNew ? 'تمت إضافة رأي العميل بنجاح.' : 'تم تحديث رأي العميل بنجاح.');
    }

    public function toggle(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['is_approved' => ! $testimonial->is_approved]);
        SiteOptions::flushHomepageCache();

        return back()->with('success', $testimonial->is_approved ? 'تم اعتماد ونشر الرأي للعملاء.' : 'تم إخفاء الرأي من العرض العام.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();
        SiteOptions::flushHomepageCache();

        return to_route('reviews.index')->with('success', 'تم حذف رأي العميل نهائيًا.');
    }

    public function teacherIndex(Request $request): View
    {
        $user = $request->user();
        $myReview = Testimonial::where('user_id', $user->id)->latest('id')->first();
        $reviews = Testimonial::approved()
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderByDesc('id')
            ->paginate(12);

        $avg = Testimonial::approved()->avg('rating');
        $summary = [
            'count' => Testimonial::approved()->count(),
            'average' => $avg ? number_format((float) $avg, 1) : '—',
        ];

        return view('reviews.teacher', compact('reviews', 'myReview', 'summary'));
    }

    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'author_role' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'min:10', 'max:1500'],
        ], [
            'rating.required' => 'اختر تقييمك للمنصة.',
            'body.required' => 'اكتب رأيك وتجربتك مع المنصة.',
            'body.min' => 'يرجى كتابة رأي واضح لا يقل عن 10 أحرف.',
        ]);

        $user = $request->user();
        $existing = Testimonial::where('user_id', $user->id)->latest('id')->first();

        Testimonial::updateOrCreate(
            ['id' => $existing?->id],
            [
                'user_id' => $user->id,
                'author_name' => $user->name,
                'author_role' => filled($data['author_role'] ?? null) ? trim($data['author_role']) : 'معلم حاسب',
                'rating' => (int) $data['rating'],
                'body' => trim($data['body']),
                'is_approved' => false,
            ]
        );

        return to_route('teacher.reviews.index')->with('success', 'شكرًا لمشاركتك! تم إرسال رأيك للمراجعة وسيظهر فور اعتماده.');
    }
}
