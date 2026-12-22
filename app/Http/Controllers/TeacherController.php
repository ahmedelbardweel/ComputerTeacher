<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseFile;
use App\Models\Invoice;
use App\Models\Stage;
use App\Models\Term;
use App\Services\DeviceManager;
use App\Services\PaymentGateways;
use App\Services\TeacherActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function dashboard(Request $request, PaymentGateways $gateways): View
    {
        $access = $request->user()->activeCourseAccess();
        $courses = $this->catalog()->personalized($request->user())->latest('courses.id')->limit(3)->get();
        $lastViewed = $this->activity->history($request->user())->first();
        $files = CourseFile::forTeacher($request->user())
            ->whereIn('course_id', Course::visibleToTeachers()->personalized($request->user())->reorder()->select('courses.id'))
            ->latest('id')->limit(5)->get();

        $courseCount = Course::visibleToTeachers()->count();
        $fileCount = CourseFile::visibleToTeachers()->count();

        $pendingInvoice = Invoice::where('user_id', $request->user()->id)->where('mode', $gateways->mode())
            ->where('status', 'pending')->where(fn ($query) => $query->whereNotNull('provider_id')->orWhere('pay_before', '>', now()))->latest('id')->first();

        return view('teacher.dashboard', compact('access', 'courses', 'files', 'courseCount', 'fileCount', 'pendingInvoice', 'lastViewed'));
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

        return view('teacher.courses', [
            'courses' => $catalog->orderBy('name')->orderBy('courses.id')->paginate(12)->withQueryString(),
            'stages' => Stage::where('is_active', true)->orderBy('name')->get(),
            'terms' => Term::visibleToTeachers()->with('academicYear')->orderByDesc('starts_on')->get(),
            'access' => $access,
        ]);
    }

    public function show(Request $request, int $course): View
    {
        $request->validate([
            'term' => 'nullable|integer',
            'unit' => 'nullable|integer',
            'lesson' => 'nullable|integer',
            'category' => 'nullable|integer',
            'file' => 'nullable|integer',
            'q' => 'nullable|string|max:150',
            'available' => 'nullable|boolean',
        ], ['integer' => 'اختر قيمة صحيحة من القائمة.']);
        $course = $this->catalog()->findOrFail($course);
        $units = $course->units()->where('is_active', true)
            ->with(['lessons' => fn ($lessons) => $lessons->where('is_active', true)->orderBy('position')->orderBy('id')])
            ->orderBy('position')->orderBy('id')->get();
        $categories = $course->categories()->where('is_active', true)->orderBy('position')->orderBy('id')->get();
        $access = $request->user()->activeCourseAccess();
        $query = $course->files()->forTeacher($request->user());
        if ($request->filled('file')) {
            $query->whereKey($request->integer('file'));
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
        if ($request->filled('category')) {
            abort_unless($categories->find($request->integer('category')), 404);
            $query->where('content_category_id', $request->integer('category'));
        }
        if ($request->filled('q')) {
            $search = '%'.$request->input('q').'%';
            $query->where(fn ($files) => $files->where('name', 'like', $search)->orWhere('original_name', 'like', $search)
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
        $files = $query->orderBy('position')->orderBy('id')->paginate(12)->withQueryString();
        if (! $request->isMethod('HEAD')) {
            $this->activity->viewed($request->user(), $course->id, $unit?->id, $lesson?->id, term: $request->integer('term') ?: null);
        }

        return view('teacher.course', compact('course', 'units', 'unit', 'lesson', 'categories', 'files', 'access'));
    }

    private function accessibleFile(Request $request, int $course, int $file, bool $preview = false): CourseFile|RedirectResponse
    {
        $resource = CourseFile::forTeacher($request->user())->where('course_id', $course)->findOrFail($file);
        abort_unless($resource->downloadableWith($request->user()->activeCourseAccess()), 403);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($resource->path), 404);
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
        $response->headers->set('Cache-Control','private, no-store');

        return $response;
    }
}
