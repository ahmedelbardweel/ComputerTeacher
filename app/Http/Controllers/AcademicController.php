<?php

namespace App\Http\Controllers;

use App\AcademicSection;
use App\Http\Requests\AcademicRequest;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Term;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function index(Request $request, AcademicSection $section): View
    {
        $request->validate([
            'q' => 'nullable|string|max:120',
            'parent' => 'nullable|integer',
            'term' => 'nullable|integer',
            'status' => 'nullable|in:active,inactive',
        ], ['integer' => 'اختر قيمة صحيحة من القائمة.']);

        $query = $section->query();
        match ($section) {
            AcademicSection::Years => $query->withCount('terms'),
            AcademicSection::Terms, AcademicSection::Grades => $query->withCount('courses'),
            AcademicSection::Stages => $query->withCount('grades'),
            AcademicSection::Courses => $query->withCount(['units', 'lessons', 'files']),
        };
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->input('q').'%');
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }
        if ($section->foreignKey() && $request->filled('parent')) {
            $query->where($section->foreignKey(), $request->integer('parent'));
        }
        if ($section === AcademicSection::Courses && $request->filled('term')) {
            $query->whereHas('terms', fn ($q) => $q->whereKey($request->integer('term')));
        }
        $counts = [];
        foreach (AcademicSection::cases() as $tab) {
            $counts[$tab->value] = $tab->model()->newQuery()->count();
        }

        return view('academics.index', [
            ...$this->options($section),
            'records' => $query->paginate(12)->withQueryString(),
            'counts' => $counts,
        ]);
    }

    private function options(AcademicSection $section): array
    {
        return [
            'section' => $section,
            'parents' => $section->parent()?->query()->get() ?? collect(),
            'terms' => $section === AcademicSection::Courses ? AcademicSection::Terms->query()->get() : collect(),
        ];
    }

    public function create(AcademicSection $section): View
    {
        return view('academics.form', [...$this->options($section), 'item' => $section->model()]);
    }

    public function edit(AcademicSection $section, int $record): View
    {
        return view('academics.form', [...$this->options($section), 'item' => $section->query()->findOrFail($record)]);
    }

    public function save(AcademicRequest $request, AcademicSection $section, ?int $record = null): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $section, $record): void {
                $item = $record === null ? $section->model() : $section->model()->newQuery()->lockForUpdate()->findOrFail($record);
                $item->fill($request->safe()->except('terms'));
                $this->checkDates($item);
                $item->save();
                if ($item instanceof Course) {
                    $terms = $request->validated('terms', []);
                    if ($item->files()->whereNotNull('term_id')->whereNotIn('term_id', $terms)->exists()) {
                        throw ValidationException::withMessages(['terms' => 'يوجد ملف مخصص لفصل تحاول إزالته. غيّر ارتباط الملف أولًا من مكتبة المحتوى.']);
                    }
                    if (CourseOffering::where('course_id', $item->id)->whereNotIn('term_id', $terms)->has('teachers')->exists()) {
                        throw ValidationException::withMessages(['terms' => 'ألغِ تفعيل المقرر للمعلمين قبل إزالة الفصل المرتبط به.']);
                    }
                    if (CourseOffering::where('course_id', $item->id)->whereNotIn('term_id', $terms)
                        ->where(fn ($query) => $query->has('plans')->orHas('invoices'))->exists()) {
                        throw ValidationException::withMessages(['terms' => 'الفصل مرتبط بباقة أو فاتورة. احتفظ بالربط لحماية سجل الاشتراكات.']);
                    }
                    $item->terms()->sync($terms);
                }
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'الاسم أو الربط موجود مسبقًا.']);
        }

        return to_route('academics.index', $section)->with('success', $record ? 'تم حفظ التعديلات.' : 'تمت الإضافة بنجاح.');
    }

    private function checkDates(Model $item): void
    {
        if ($item instanceof Term) {
            $year = AcademicYear::query()->lockForUpdate()->findOrFail($item->academic_year_id);
            if ($item->starts_on < $year->starts_on || $item->ends_on > $year->ends_on) {
                throw ValidationException::withMessages(['starts_on' => 'يجب أن يقع الفصل ضمن السنة الدراسية من '.$year->starts_on.' إلى '.$year->ends_on.'.']);
            }
        }
        if ($item instanceof AcademicYear && $item->exists && $item->terms()
            ->where(fn ($query) => $query->where('starts_on', '<', $item->starts_on)->orWhere('ends_on', '>', $item->ends_on))->exists()) {
            throw ValidationException::withMessages(['ends_on' => 'هذه الفترة تستبعد فصلًا مرتبطًا بالسنة. عدّل تواريخ الفصل أولًا.']);
        }
    }

    public function destroy(AcademicSection $section, int $record): RedirectResponse
    {
        $item = $section->model()->newQuery()->findOrFail($record);
        try {
            $item->delete();
        } catch (QueryException $exception) {
            if (! in_array($exception->errorInfo[1] ?? null, [1451, 19, 1811, 787], true)) {
                throw $exception;
            }

            return back()->withErrors(['record' => 'تعذّر الحذف لوجود سجلات مرتبطة. أزل الارتباطات أولًا أو غيّر الحالة إلى غير نشط.']);
        }

        return to_route('academics.index', $section)->with('success', 'تم حذف السجل.');
    }
}
