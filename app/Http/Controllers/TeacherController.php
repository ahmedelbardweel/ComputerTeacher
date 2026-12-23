<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseFile;
use App\Models\Invoice;
use App\Models\Stage;
use App\Models\Term;
use App\Services\DeviceManager;
use App\Services\LibraryResources;
use App\Services\PaymentGateways;
use App\Services\TeacherActivity;
use App\Services\TeacherServices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherController extends Controller
{
    public function __construct(private TeacherActivity $activity, private DeviceManager $devices) {}

    private function catalog(): Builder
    {
        return Course::visibleToTeachers()
            ->with(['grade.stage', 'terms' => fn ($terms) => $terms->visibleToTeachers()->with('academicYear')->orderByDesc('starts_on')])
            ->withCount([
                'units' => fn ($units) => $units->where('is_active', true),
                'lessons' => fn ($lessons) => $lessons->where('is_active', true)->whereHas('unit', fn ($unit) => $unit->where('is_active', true)),
                'files' => fn ($files) => $files->visibleToTeachers(),
            ]);
    }

    public function dashboard(Request $request, PaymentGateways $gateways, TeacherServices $services): View
    {
        $user = $request->user();
        $access = $user->activeCourseAccess();
        $courses = $this->catalog()->personalized($user)->latest('courses.id')->limit(6)->get();

        $allowed = $services->allowed($user);
        $locked = $services->rules->where('enabled', true)->except(array_keys($allowed))->whereIn('audience', ['subscribers', 'plans']);
        $docCounts = DB::table('teacher_documents')->where('user_id', $user->id)
            ->selectRaw('kind, count(*) as total')->groupBy('kind')->pluck('total', 'kind');
        $questionCount = DB::table('teacher_questions')->where('user_id', $user->id)->count();
        $lessons = DB::table('license_lessons')->where('published', true);
        $licenseTotal = $lessons->count();
        $licenseDone = $lessons->join('license_progress as p', 'p.lesson_id', '=', 'license_lessons.id')
            ->where('p.user_id', $user->id)->whereNotNull('completed_at')->count();
        $lastViewed = $this->activity->history($user)->whereIn('v.course_id', $courses->modelKeys())->first();
        $courseCount = Course::visibleToTeachers()->count();
        $fileCount = CourseFile::visibleToTeachers()->count();
        $pendingInvoice = Invoice::where('user_id', $user->id)->where('mode', $gateways->mode())
            ->where('status', 'pending')->where(fn ($query) => $query->whereNotNull('provider_id')->orWhere('pay_before', '>', now()))->latest('id')->first();

        return view('teacher.dashboard', compact(
            'access',
            'courses',
            'courseCount',
            'fileCount',
            'allowed',
            'locked',
            'docCounts',
            'questionCount',
            'licenseTotal',
            'licenseDone',
            'lastViewed',
            'pendingInvoice',
        ));
    }

    public function courses(Request $request): View
    {
        $request->validate([
            'q' => 'nullable|string|max:120',
            'stage' => 'nullable|integer',
            'term' => 'nullable|integer',
            'activated' => 'nullable|boolean',
        ], ['integer' => 'اختر قيمة صحيحة من القائمة.']);
        $access = $request->user()->activeCourseAccess();
        $catalog = $this->catalog()->personalized($request->user());
        if ($request->filled('q')) {
            $search = '%'.$request->input('q').'%';
            $catalog->where(fn ($query) => $query->where('name', 'like', $search)
                ->orWhereHas('grade', fn ($grade) => $grade->where('name', 'like', $search)));
        }
        if ($request->filled('stage')) {
            $catalog->whereHas('grade', fn ($grade) => $grade->where('stage_id', $request->integer('stage')));
        }
        if ($request->filled('term')) {
            $catalog->whereHas('terms', fn ($terms) => $terms->visibleToTeachers()->whereKey($request->integer('term')));
        }
        if ($request->boolean('activated')) {
            $catalog->whereKey($access->filter(fn ($terms) => ! $request->filled('term') || $terms->contains($request->integer('term')))->keys()->all());
        }

        $stages = Stage::where('is_active', true)
            ->withCount(['grades' => fn ($grades) => $grades->where('is_active', true)])
            ->orderBy('name')
            ->get();
        $hiddenCourseIds = DB::table('teacher_course_preferences')
            ->where('user_id', $request->user()->id)
            ->where('hidden', true)
            ->pluck('course_id');
        $stageCourseCounts = Course::visibleToTeachers()
            ->when($hiddenCourseIds->isNotEmpty(), fn ($q) => $q->whereNotIn('courses.id', $hiddenCourseIds))
            ->join('grades as g', 'g.id', '=', 'courses.grade_id')
            ->selectRaw('g.stage_id, count(courses.id) as total')
            ->groupBy('g.stage_id')
            ->pluck('total', 'g.stage_id');
        $selectedStage = $request->filled('stage') ? $stages->firstWhere('id', $request->integer('stage')) : null;

        return view('teacher.courses', [
            'courses' => $catalog->orderBy('name')->orderBy('courses.id')->paginate(12)->withQueryString(),
            'stages' => $stages,
            'stageCourseCounts' => $stageCourseCounts,
            'selectedStage' => $selectedStage,
            'terms' => Term::visibleToTeachers()->with('academicYear')->orderByDesc('starts_on')->get(),
            'access' => $access,
        ]);
    }

    public function show(Request $request, int $course, ?int $category = null): View
    {
        $request->validate([
            'term' => 'nullable|integer',
            'unit' => 'nullable|integer',
            'lesson' => 'nullable|integer',
            'category' => 'nullable|integer',
            'file' => 'nullable|integer',
            'region' => 'nullable|string|max:100',
            'q' => 'nullable|string|max:150',
            'available' => 'nullable|boolean',
        ], ['integer' => 'اختر قيمة صحيحة من القائمة.']);
        $selectedCategoryId = $category ?? ($request->filled('category') ? $request->integer('category') : null);
        $course = $this->catalog()->findOrFail($course);
        $units = $course->units()->where('is_active', true)
            ->with(['lessons' => fn ($lessons) => $lessons->where('is_active', true)->orderBy('position')->orderBy('id')])
            ->orderBy('position')->orderBy('id')->get();
        $regions = $course->files()->visibleToTeachers()->whereNotNull('region')->distinct()->orderBy('region')->pluck('region');
        $defaultRegion = $regions->containsStrict($request->user()->region) ? $request->user()->region : null;
        $region = $request->has('region') ? $request->input('region') : $defaultRegion;
        $categories = $course->categories()->where('is_active', true)->orderedFor($request->user())
            ->withCount(['files' => fn ($files) => $files->visibleToTeachers()->forRegion($region)])->get();
        $access = $request->user()->activeCourseAccess();
        $query = $course->files()->forTeacher($request->user(), withRelations: false);
        if ($request->filled('file')) {
            $query->whereKey($request->integer('file'));
        } else {
            $query->whereIn('content_category_id', $categories->modelKeys())->forRegion($region);
        }
        $unit = null;
        $lesson = null;
        if ($request->filled('term')) {
            $term = $course->terms->find($request->integer('term'));
            abort_unless($term, 404);
            $query->where(fn ($files) => $files->whereNull('term_id')->orWhere('term_id', $term->id));
        }
        if ($request->filled('lesson')) {
            $lesson = $units->flatMap->lessons->firstWhere('id', $request->integer('lesson'));
            abort_unless($lesson, 404);
            $unit = $units->find($lesson->course_unit_id);
            abort_if($request->filled('unit') && $request->integer('unit') !== $unit->id, 404);
            $query->where('lesson_id', $lesson->id);
        } elseif ($request->filled('unit')) {
            $unit = $units->find($request->integer('unit'));
            abort_unless($unit, 404);
            $query->where(fn ($files) => $files->where('course_unit_id', $unit->id)
                ->orWhereIn('lesson_id', $unit->lessons->modelKeys()));
        }
        if ($selectedCategoryId !== null) {
            abort_unless($categories->find($selectedCategoryId), 404);
            $query->where('content_category_id', $selectedCategoryId);
        }
        if ($request->filled('q')) {
            $search = '%'.$request->input('q').'%';
            $query->where(fn ($files) => $files->where('name', 'like', $search)->orWhere('original_name', 'like', $search)->orWhere('resource_group', 'like', $search)
                ->orWhereHas('lesson', fn ($lesson) => $lesson->where('name', 'like', $search)));
        }
        if ($request->boolean('available')) {
            $granted = $access->get($course->id);
            $query->where(function ($files) use ($granted): void {
                $files->where('is_free', true);
                if ($granted) {
                    $files->orWhereNull('term_id')->orWhereIn('term_id', $granted);
                }
            });
        }
        $cards = LibraryResources::cards($query);
        $files = $cards->getCollection()->collapse();
        if ($files->isNotEmpty()) {
            $categoriesById = $categories->keyBy('id');
            $unitsById = $units->keyBy('id');
            $lessonsById = $units->flatMap(fn ($u) => $u->lessons->each(fn ($l) => $l->setRelation('unit', $u)))->keyBy('id');
            $termsById = $course->terms->keyBy('id');
            $missingCategoryIds = [];
            foreach ($files as $file) {
                $file->setRelation('course', $course);
                if ($categoriesById->has($file->content_category_id)) {
                    $file->setRelation('category', $categoriesById->get($file->content_category_id));
                } else {
                    $missingCategoryIds[] = $file->content_category_id;
                }
                $file->setRelation('unit', $file->course_unit_id ? $unitsById->get($file->course_unit_id) : null);
                $file->setRelation('lesson', $file->lesson_id ? $lessonsById->get($file->lesson_id) : null);
                $file->setRelation('term', $file->term_id ? $termsById->get($file->term_id) : null);
            }
            if ($missingCategoryIds !== []) {
                $extraCategories = \App\Models\ContentCategory::whereIn('id', array_unique($missingCategoryIds))->get()->keyBy('id');
                foreach ($files as $file) {
                    if (! $file->relationLoaded('category')) {
                        $file->setRelation('category', $extraCategories->get($file->content_category_id));
                    }
                }
            }
        }
        $favoriteCategoryIds = DB::table('teacher_favorite_categories')
            ->where('user_id', $request->user()->id)
            ->whereIn('content_category_id', $categories->modelKeys())
            ->pluck('content_category_id')
            ->all();
        if (! $request->isMethod('HEAD')) {
            $this->activity->viewed($request->user(), $course->id, $unit?->id, $lesson?->id, term: $request->integer('term') ?: null);
        }

        return view('teacher.course', compact('course', 'units', 'unit', 'lesson', 'categories', 'selectedCategoryId', 'favoriteCategoryIds', 'files', 'cards', 'regions', 'region', 'access'));
    }

    private function accessibleFile(Request $request, int $course, int $file, bool $preview = false): CourseFile|RedirectResponse
    {
        $resource = CourseFile::forTeacher($request->user())->where('course_id', $course)->findOrFail($file);
        abort_unless($resource->downloadableWith($request->user()->activeCourseAccess()), 403);
        $disk = Storage::disk('local');
        abort_unless($resource->external_url || ($resource->path && $disk->exists($resource->path)), 404);
        if ($preview) {
            abort_unless($resource->previewType() && $disk->mimeType($resource->path) === $resource->previewType(), 415);
        }
        if (! $this->devices->canDownload($request, $resource)) {
            return to_route('security.index')->withErrors(['device' => 'بلغت الحد المسموح للأجهزة لهذا الاشتراك. سجّل خروج جهاز آخر ثم أعد التحميل.']);
        }

        return $resource;
    }

    public function download(Request $request, int $course, int $file): StreamedResponse|RedirectResponse
    {
        $resource = $this->accessibleFile($request, $course, $file);
        if ($resource instanceof RedirectResponse) {
            return $resource;
        }
        $response = $resource->download();
        if (! $request->isMethod('HEAD')) {
            $this->activity->downloaded($request->user(), $resource);
        }

        return $response;
    }

    public function preview(Request $request, int $course, int $file): View|RedirectResponse
    {
        $resource = $this->accessibleFile($request, $course, $file, true);
        if ($resource instanceof RedirectResponse) {
            return $resource;
        }
        if (! $request->isMethod('HEAD')) {
            $this->activity->viewed($request->user(), $course, $resource->lesson?->course_unit_id ?? $resource->course_unit_id, $resource->lesson_id, $resource->id, $resource->term_id);
        }

        return view('teacher.preview', ['file' => $resource]);
    }

    public function inline(Request $request, int $course, int $file): BinaryFileResponse|RedirectResponse
    {
        $resource = $this->accessibleFile($request, $course, $file, true);
        if ($resource instanceof RedirectResponse) {
            return $resource;
        }
        $response = response()->file(Storage::disk('local')->path($resource->path), [
            'Content-Type' => $resource->previewType(), 'Content-Disposition' => 'inline', 'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN', 'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'none'",
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
