<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibraryRequest;
use App\LibrarySection;
use App\Models\Course;
use App\Models\CourseFile;
use App\Services\LibraryResources;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LibraryController extends Controller
{
    public function courses(Request $request): View
    {
        $request->validate(['q' => 'nullable|string|max:120']);
        $courses = Course::with('grade.stage')->withCount(['categories', 'units', 'lessons', 'files'])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->input('q').'%'))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('library.courses', compact('courses'));
    }

    private function options(Course $course, LibrarySection $section): array
    {
        $files = $section === LibrarySection::Files;

        return [
            'course' => $course->loadMissing('grade.stage'),
            'section' => $section,
            'groupNames' => $files ? $course->files()->whereNotNull('resource_group')->distinct()->orderBy('resource_group')->pluck('resource_group') : collect(),
            'regionNames' => $files ? CourseFile::whereNotNull('region')->distinct()->orderBy('region')->pluck('region') : collect(),
            'categories' => $files ? $course->categories()->orderBy('position')->orderBy('id')->get() : collect(),
            'terms' => $files ? $course->terms()->with('academicYear')->orderByDesc('starts_on')->get() : collect(),
            'units' => ($files || $section === LibrarySection::Lessons)
                ? $course->units()->when($files, fn ($q) => $q->with(['lessons' => fn ($lessons) => $lessons->orderBy('position')->orderBy('id')]))->orderBy('position')->orderBy('id')->get()
                : collect(),
        ];
    }

    public function index(Request $request, Course $course, LibrarySection $section): View
    {
        $request->validate([
            'q' => 'nullable|string|max:150',
            'category' => 'nullable|integer',
            'unit' => 'nullable|integer',
            'lesson' => 'nullable|integer',
            'term' => 'nullable|integer',
            'status' => 'nullable|in:active,inactive',
            'public' => 'nullable|boolean',
        ], ['integer' => 'اختر قيمة صحيحة من القائمة.']);

        $counts = [];
        foreach (LibrarySection::cases() as $tab) {
            $counts[$tab->value] = $tab->records($course)->count();
        }
        $query = $section->records($course);
        match ($section) {
            LibrarySection::Categories => $query->withCount('files'),
            LibrarySection::Units => $query->withCount(['lessons', 'files']),
            LibrarySection::Lessons => $query->with('unit')->withCount('files'),
            LibrarySection::Files => $query->with(['category', 'unit', 'lesson.unit', 'term.academicYear']),
        };

        if ($request->filled('q')) {
            $term = '%'.$request->input('q').'%';
            $query->where(function ($q) use ($term, $section): void {
                $q->where('name', 'like', $term);
                if ($section === LibrarySection::Files) {
                    $q->orWhere('original_name', 'like', $term)->orWhere('resource_group', 'like', $term)->orWhere('region', 'like', $term);
                }
            });
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }
        if ($section === LibrarySection::Lessons && $request->filled('unit')) {
            $query->where('course_unit_id', $request->integer('unit'));
        }
        if ($section === LibrarySection::Files) {
            if ($request->boolean('public')) {
                $query->publicLibrary();
            }
            if ($request->filled('category')) {
                $query->where('content_category_id', $request->integer('category'));
            }
            if ($request->filled('unit')) {
                $unit = $request->integer('unit');
                $query->where(fn ($q) => $q->where('course_unit_id', $unit)->orWhereHas('lesson', fn ($lesson) => $lesson->where('course_unit_id', $unit)));
            }
            if ($request->filled('lesson')) {
                $query->where('lesson_id', $request->integer('lesson'));
            }
            if ($request->filled('term')) {
                $query->where(fn ($q) => $q->whereNull('term_id')->orWhere('term_id', $request->integer('term')));
            }
        }

        return view('library.index', [
            ...$this->options($course, $section),
            'counts' => $counts,
            'presets' => LibraryResources::PRESETS,
            'items' => $query->orderBy('position')->orderBy('id')->paginate(12)->withQueryString(),
        ]);
    }

    public function create(Course $course, LibrarySection $section): View
    {
        $item = $section->records($course)->make();
        $item->position = min(9999, 1 + $section->records($course)->max('position'));

        return view('library.form', [...$this->options($course, $section), 'item' => $item]);
    }

    public function edit(Course $course, LibrarySection $section, int $record): View
    {
        $item = $section->records($course)->findOrFail($record);

        return view('library.form', [...$this->options($course, $section), 'item' => $item]);
    }

    public function save(LibraryRequest $request, Course $course, LibrarySection $section, ?int $record = null): RedirectResponse
    {
        $data = $request->safe()->except(['uploads', 'location', 'external_url']);
        $link = $request->validated('external_url');
        $stored = [];
        $previous = null;
        try {
            foreach ($request->validated('uploads', []) as $upload) {
                $path = $upload->store("library/{$course->id}", 'local');
                if (! $path) {
                    throw ValidationException::withMessages(['uploads' => 'تعذّر حفظ الملف. تحقق من مساحة التخزين.']);
                }
                $originalName = $upload->getClientOriginalName();
                $extension = $upload->getClientOriginalExtension();
                $stored[] = [
                    'path' => $path,
                    'original_name' => Str::limit(pathinfo($originalName, PATHINFO_FILENAME), 240, '').'.'.$extension,
                    'size' => $upload->getSize(),
                ];
            }
            DB::transaction(function () use ($course, $section, $record, $data, $stored, $link, &$previous): void {
                $course->newQuery()->lockForUpdate()->findOrFail($course->id);
                $records = $section->records($course);
                $item = $record ? $records->lockForUpdate()->findOrFail($record) : $records->make();
                if ($link) {
                    $previous = $item->path;
                    $item->fill($data)->forceFill(['external_url' => $link, 'path' => null, 'size' => 0,
                        'original_name' => Str::limit(parse_url($link, PHP_URL_HOST), 250, '')])->save();

                    return;
                }
                if (! $stored) {
                    if ($item instanceof CourseFile && $item->external_url && array_key_exists('external_url', request()->all())) {
                        throw ValidationException::withMessages(['external_url' => 'أدخل رابطًا أو ارفع ملفًا بديلًا.']);
                    }
                    $item->fill($data)->save();

                    return;
                }
                $previous = $item->path;
                foreach ($stored as $index => $file) {
                    $target = $index === 0 ? $item : $records->make();
                    $target->fill($data);
                    $target->name = $data['name'] ?? Str::limit(pathinfo($file['original_name'], PATHINFO_FILENAME) ?: $file['original_name'], 150, '');
                    $target->position = min(9999, $data['position'] + $index);
                    $target->forceFill($file + ['external_url' => null])->save();
                }
            });
        } catch (Throwable $exception) {
            if ($stored) {
                Storage::disk('local')->delete(array_column($stored, 'path'));
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => 'الاسم مستخدم بالفعل.']);
            }
            throw $exception;
        }
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return to_route('library.index', [$course, $section])->with('success', $record ? 'تم حفظ التعديلات.' : ($stored ? 'تم رفع الملفات بنجاح.' : 'تمت الإضافة بنجاح.'));
    }

    public function presets(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate(['names' => 'required|array|list|min:1|max:60', 'names.*' => ['string', 'distinct', \Illuminate\Validation\Rule::in(LibraryResources::PRESETS)]]);
        $added = DB::transaction(function () use ($course, $data): int {
            Course::whereKey($course->id)->lockForUpdate()->firstOrFail();
            $missing = array_diff($data['names'], $course->categories()->pluck('name')->all());
            $position = (int) $course->categories()->max('position');
            foreach ($missing as $name) {
                $course->categories()->create(['name' => $name, 'position' => min(9999, ++$position), 'is_active' => true]);
            }

            return count($missing);
        });

        return back()->with('success', "أُضيفت {$added} من التصنيفات الجديدة. بقيت التصنيفات السابقة كما هي.");
    }

    public function download(Course $course, int $record): StreamedResponse|RedirectResponse
    {
        return $course->files()->findOrFail($record)->download();
    }

    public function destroy(Course $course, LibrarySection $section, int $record): RedirectResponse
    {
        try {
            $item = DB::transaction(function () use ($course, $section, $record): Model {
                $item = $section->records($course)->lockForUpdate()->findOrFail($record);
                $item->delete();

                return $item;
            });
        } catch (QueryException $exception) {
            if (! in_array($exception->errorInfo[1] ?? null, [1451, 19, 1811, 787], true)) {
                throw $exception;
            }

            return back()->withErrors(['record' => 'هذا العنصر مرتبط بدروس أو ملفات. انقلها أولًا أو غيّر حالته إلى غير نشط.']);
        }
        if ($item instanceof CourseFile && $item->path) {
            Storage::disk('local')->delete($item->path);
        }

        return to_route('library.index', [$course, $section])->with('success', 'تم الحذف.');
    }
}
