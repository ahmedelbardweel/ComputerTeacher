<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseOrderRequest;
use App\Models\ContentCategory;
use App\Models\Course;
use App\Models\CourseFile;
use App\Models\CourseUnit;
use App\Models\Lesson;
use App\Models\User;
use App\Services\TeacherActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherLibraryController extends Controller
{
    public function favorite(Request $request, int $file): RedirectResponse
    {
        $key = ['user_id' => $request->user()->id, 'course_file_id' => $file];
        if ($request->isMethod('delete')) {
            DB::table('teacher_favorites')->where($key)->delete();

            return back()->with('success', 'أُزيل الملف من المفضلة.');
        }
        CourseFile::visibleToTeachers()->findOrFail($file);
        DB::table('teacher_favorites')->insertOrIgnore($key + ['created_at' => now()]);

        return back()->with('success', 'حُفظ الملف في المفضلة.');
    }

    public function favoriteCategory(Request $request, int $category): RedirectResponse
    {
        $key = ['user_id' => $request->user()->id, 'content_category_id' => $category];
        if ($request->isMethod('delete')) {
            DB::table('teacher_favorite_categories')->where($key)->delete();

            return back()->with('success', 'أُزيل القسم من المفضلة.');
        }
        ContentCategory::where('is_active', true)
            ->whereHas('course', fn ($course) => $course->visibleToTeachers())
            ->findOrFail($category);
        DB::table('teacher_favorite_categories')->insertOrIgnore($key + ['created_at' => now()]);

        return back()->with('success', 'حُفظ القسم في المفضلة.');
    }

    public function collection(Request $request): View
    {
        $request->validate(['q' => 'nullable|string|max:150']);
        $user = $request->user();
        $favorites = $request->routeIs('teacher.favorites');
        $query = CourseFile::forTeacher($user);
        $favoriteCategories = collect();
        if ($favorites) {
            $query->whereIn('course_files.id', DB::table('teacher_favorites')->select('course_file_id')->where('user_id', $user->id))
                ->orderByDesc('favorite_id');
            $catQuery = ContentCategory::where('is_active', true)
                ->whereHas('course', fn ($course) => $course->visibleToTeachers())
                ->whereIn('id', DB::table('teacher_favorite_categories')->select('content_category_id')->where('user_id', $user->id))
                ->with('course')
                ->withCount(['files' => fn ($files) => $files->visibleToTeachers()]);
            if ($request->filled('q')) {
                $pattern = '%'.$request->input('q').'%';
                $catQuery->where(fn ($q) => $q->where('name', 'like', $pattern)
                    ->orWhereHas('course', fn ($course) => $course->where('name', 'like', $pattern)));
            }
            $favoriteCategories = $catQuery->orderBy('name')->get();
        } else {
            $query->join('teacher_downloads as d', 'd.course_file_id', '=', 'course_files.id')
                ->where('d.user_id', $user->id)->addSelect('d.created_at as downloaded_at')->orderByDesc('d.id');
        }
        if ($request->filled('q')) {
            $this->filterFiles($query, '%'.$request->input('q').'%');
        }

        return view('teacher.collection', [
            'favorites' => $favorites,
            'favoriteCategories' => $favoriteCategories,
            'files' => $query->paginate(15)->withQueryString(),
            'access' => $user->activeCourseAccess(),
        ]);
    }

    public function history(Request $request, TeacherActivity $activity): View
    {
        return view('teacher.history', [
            'items' => $activity->history($request->user())->paginate(15),
            'access' => $request->user()->activeCourseAccess(),
        ]);
    }

    public function clear(Request $request): RedirectResponse
    {
        $history = $request->routeIs('teacher.history.clear');
        DB::table($history ? 'teacher_views' : 'teacher_downloads')->where('user_id', $request->user()->id)->delete();

        return to_route($history ? 'teacher.history' : 'teacher.downloads')->with('success', 'تم مسح السجل.');
    }

    public function order(Request $request): View
    {
        $courses = Course::visibleToTeachers()->personalized($request->user(), true)->with('grade.stage')
            ->orderBy('name')->orderBy('courses.id')->get();

        return view('teacher.order', compact('courses'));
    }

    public function saveOrder(CourseOrderRequest $request): RedirectResponse
    {
        $user = $request->user();
        $rows = [];
        foreach ($request->validated('order') as $position => $course) {
            $rows[] = [
                'user_id' => $user->id, 'course_id' => $course, 'position' => $position,
                'pinned' => in_array($course, $request->validated('pinned', [])),
                'hidden' => in_array($course, $request->validated('hidden', [])),
            ];
        }
        DB::transaction(function () use ($user, $rows): void {
            User::lockForUpdate()->findOrFail($user->id);
            DB::table('teacher_course_preferences')->upsert($rows, ['user_id', 'course_id'], ['position', 'pinned', 'hidden']);
        });

        return to_route('teacher.courses')->with('success', 'تم حفظ ترتيب مقرراتك. يمكنك إظهار المقررات المخفية من تخصيص الترتيب.');
    }

    public function resetOrder(Request $request): RedirectResponse
    {
        DB::table('teacher_course_preferences')->where('user_id', $request->user()->id)->delete();

        return to_route('teacher.courses')->with('success', 'استعدت ترتيب المقررات الافتراضي.');
    }

    private function filterFiles(Builder $query, string $pattern): void
    {
        $query->where(fn ($q) => $q->where('course_files.name', 'like', $pattern)->orWhere('original_name', 'like', $pattern)
            ->orWhereHas('course', fn ($course) => $course->where('name', 'like', $pattern))
            ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $pattern))
            ->orWhereHas('lesson', fn ($lesson) => $lesson->where('name', 'like', $pattern))
            ->orWhereHas('lesson.unit', fn ($unit) => $unit->where('name', 'like', $pattern))
            ->orWhereHas('unit', fn ($unit) => $unit->where('name', 'like', $pattern)));
    }

    public function search(Request $request): View
    {
        $request->validate(['q' => 'nullable|string|max:150', 'type' => 'nullable|string|in:all,courses,units,lessons,categories,files']);
        $type = $request->input('type') ?: 'all';
        $labels = ['courses' => 'المقررات', 'units' => 'الوحدات', 'lessons' => 'الدروس', 'categories' => 'التصنيفات', 'files' => 'الملفات'];
        $groups = [];
        $access = $request->user()->activeCourseAccess();
        if ($request->filled('q')) {
            $pattern = '%'.$request->input('q').'%';
            $visible = fn ($query) => $query->visibleToTeachers();
            $queries = [
                'courses' => Course::visibleToTeachers()->with('grade.stage')->where(fn ($query) => $query->where('name', 'like', $pattern)
                    ->orWhereHas('grade', fn ($grade) => $grade->where('name', 'like', $pattern))
                    ->orWhereHas('grade.stage', fn ($stage) => $stage->where('name', 'like', $pattern))),
                'units' => CourseUnit::where('is_active', true)->whereHas('course', $visible)->with('course')->where('name', 'like', $pattern),
                'lessons' => Lesson::where('is_active', true)->whereHas('course', $visible)
                    ->whereHas('unit', fn ($unit) => $unit->where('is_active', true))->with(['unit', 'course'])->where('name', 'like', $pattern),
                'categories' => ContentCategory::where('is_active', true)->whereHas('course', $visible)->with('course')->where('name', 'like', $pattern),
                'files' => CourseFile::forTeacher($request->user()),
            ];
            $this->filterFiles($queries['files'], $pattern);
            foreach ($queries as $key => $query) {
                if ($type !== 'all' && $type !== $key) {
                    continue;
                }
                $groups[$key] = $query->orderBy('name')->orderBy('id')->paginate($type === 'all' ? 4 : 15,['*'],'page',$type === 'all' ? 1 : null)->withQueryString();
            }
        }

        return view('teacher.search',compact('groups','type','labels','access'));
    }
}
