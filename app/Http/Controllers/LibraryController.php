<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibraryRequest;
use App\LibrarySection;
use App\Models\Course;
use App\Models\CourseFile;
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
                    $q->orWhere('original_name', 'like', $term);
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
        $data = $request->safe()->except(['uploads', 'location']);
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
            DB::transaction(function () use ($course, $section, $record, $data, $stored, &$previous): void {
                $course->newQuery()->lockForUpdate()->findOrFail($course->id);
                $records = $section->records($course);
                $item = $record ? $records->lockForUpdate()->findOrFail($record) : $records->make();
                if (! $stored) {
                    $item->fill($data)->save();

                    return;
                }
                $previous = $item->path;
                foreach ($stored as $index => $file) {
                    $target = $index === 0 ? $item : $records->make();
                    $target->fill($data);
                    $target->name = $data['name'] ?? Str::limit(pathinfo($file['original_name'], PATHINFO_FILENAME) ?: $file['original_name'], 150, '');
                    $target->position = min(9999, $data['position'] + $index);
                    $target->forceFill($file)->save();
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

    public function download(Course $course, int $record): StreamedResponse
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
        if ($item instanceof CourseFile) {
            Storage::disk('local')->delete($item->path);
        }

        return to_route('library.index', [$course, $section])->with('success', 'تم الحذف.');
    }
}
