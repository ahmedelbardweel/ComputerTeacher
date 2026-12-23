<?php

namespace App\Http\Controllers;

use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Services\SiteOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'q' => 'nullable|string|max:120',
            'category' => 'nullable|integer',
            'status' => 'nullable|in:published,draft',
        ]);

        $query = NewsPost::with(['category', 'author']);

        if ($request->filled('q')) {
            $search = '%'.$request->input('q').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $search)->orWhere('excerpt', 'like', $search)->orWhere('body', 'like', $search));
        }

        if ($request->filled('category')) {
            $query->where('news_category_id', $request->integer('category'));
        }

        if ($request->input('status') === 'published') {
            $query->where('is_published', true);
        } elseif ($request->input('status') === 'draft') {
            $query->where('is_published', false);
        }

        $posts = $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $categories = NewsCategory::orderBy('position')->orderBy('name')->get();

        $stats = [
            'total' => NewsPost::count(),
            'published' => NewsPost::where('is_published', true)->count(),
            'draft' => NewsPost::where('is_published', false)->count(),
            'categories' => $categories->count(),
        ];

        return view('news.index', compact('posts', 'categories', 'stats'));
    }

    public function create(): View
    {
        $categories = NewsCategory::where('is_active', true)->orderBy('position')->orderBy('name')->get();

        return view('news.form', ['post' => new NewsPost(['is_published' => true]), 'categories' => $categories]);
    }

    public function edit(NewsPost $post): View
    {
        $categories = NewsCategory::orderBy('position')->orderBy('name')->get();

        return view('news.form', compact('post', 'categories'));
    }

    public function save(Request $request, ?NewsPost $post = null): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'news_category_id' => ['nullable', 'integer', 'exists:news_categories,id'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => ['required', 'string', 'max:20000'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_cover' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ], [
            'title.required' => 'أدخل عنوان الخبر.',
            'body.required' => 'أدخل نص الخبر وتفاصيله.',
            'cover.mimes' => 'صورة الغلاف يجب أن تكون بصيغة JPG أو PNG أو WebP.',
            'cover.max' => 'حجم صورة الغلاف يجب ألا يتجاوز 4 ميجابايت.',
        ]);

        $isNew = ! $post?->exists;
        $record = $post ?? new NewsPost;

        $coverPath = $record->cover_path;
        if ($request->boolean('remove_cover') && $coverPath) {
            Storage::disk('local')->delete($coverPath);
            $coverPath = null;
        }
        if ($request->hasFile('cover')) {
            if ($coverPath) {
                Storage::disk('local')->delete($coverPath);
            }
            $coverPath = Storage::disk('local')->putFile('news-covers', $request->file('cover'));
        }

        $isPublished = $request->boolean('is_published');
        $publishedAt = $data['published_at'] ?? ($isPublished ? ($record->published_at ?? now()) : null);

        $record->fill([
            'news_category_id' => ($data['news_category_id'] ?? null) ?: null,
            'user_id' => $record->user_id ?? $request->user()->id,
            'title' => trim($data['title']),
            'slug' => $isNew ? $this->uniqueSlug($data['title'], 'news_posts') : $record->slug,
            'excerpt' => filled($data['excerpt'] ?? null) ? trim($data['excerpt']) : null,
            'body' => trim($data['body']),
            'cover_path' => $coverPath,
            'is_published' => $isPublished,
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => $publishedAt,
        ])->save();

        SiteOptions::flushHomepageCache();

        return to_route('news.index')->with('success', $isNew ? 'تم نشر الخبر وحفظه بنجاح.' : 'تم تحديث بيانات الخبر بنجاح.');
    }

    public function destroy(NewsPost $post): RedirectResponse
    {
        if ($post->cover_path) {
            Storage::disk('local')->delete($post->cover_path);
        }
        $post->delete();
        SiteOptions::flushHomepageCache();

        return to_route('news.index')->with('success', 'تم حذف الخبر نهائيًا.');
    }

    public function categories(Request $request): View
    {
        $categories = NewsCategory::withCount('posts')->orderBy('position')->orderBy('id')->get();
        $editing = $request->filled('edit') ? $categories->firstWhere('id', $request->integer('edit')) : null;

        return view('news.categories', compact('categories', 'editing'));
    }

    public function saveCategory(Request $request, ?NewsCategory $category = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'أدخل اسم تصنيف الأخبار.',
        ]);

        $isNew = ! $category?->exists;
        $record = $category ?? new NewsCategory;

        $record->fill([
            'name' => trim($data['name']),
            'slug' => $isNew ? $this->uniqueSlug($data['name'], 'news_categories') : $record->slug,
            'position' => (int) ($data['position'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ])->save();

        return to_route('news.categories')->with('success', $isNew ? 'تمت إضافة التصنيف بنجاح.' : 'تم تحديث التصنيف بنجاح.');
    }

    public function destroyCategory(NewsCategory $category): RedirectResponse
    {
        $category->delete();

        return to_route('news.categories')->with('success', 'تم حذف التصنيف بنجاح.');
    }

    public function teacherIndex(Request $request): View
    {
        $request->validate([
            'q' => 'nullable|string|max:120',
            'category' => 'nullable|integer',
        ]);

        $categories = NewsCategory::where('is_active', true)
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        $query = NewsPost::published()->with(['category', 'author']);

        if ($request->filled('q')) {
            $search = '%'.$request->input('q').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $search)->orWhere('excerpt', 'like', $search)->orWhere('body', 'like', $search));
        }

        if ($request->filled('category')) {
            $query->where('news_category_id', $request->integer('category'));
        }

        $posts = $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('news.feed', compact('posts', 'categories'));
    }

    public function teacherShow(NewsPost $post): View
    {
        abort_unless($post->is_published && (! $post->published_at || $post->published_at->isPast()), 404);
        $post->load(['category', 'author']);
        $related = NewsPost::published()
            ->whereKeyNot($post->id)
            ->when($post->news_category_id, fn ($q) => $q->where('news_category_id', $post->news_category_id))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('news.show', compact('post', 'related'));
    }

    public function cover(Request $request, NewsPost $post): BinaryFileResponse
    {
        $canView = ($post->is_published && (! $post->published_at || $post->published_at->isPast()))
            || $request->user()?->can('manage-content');
        abort_unless($canView && $post->cover_path && Storage::disk('local')->exists($post->cover_path), 404);

        return response()->file(Storage::disk('local')->path($post->cover_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function uniqueSlug(string $source, string $table): string
    {
        $base = Str::slug($source, '-', null);
        if ($base === '') {
            $base = 'item-'.Str::lower(Str::random(6));
        }
        $base = Str::limit($base, 140, '');
        $slug = $base;
        $counter = 2;
        $model = $table === 'news_categories' ? NewsCategory::class : NewsPost::class;
        while ($model::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
