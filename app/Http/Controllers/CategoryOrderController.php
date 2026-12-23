<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryOrderController extends Controller
{
    public function index(Request $request, int $course): View
    {
        $course = Course::visibleToTeachers()->findOrFail($course);
        $categories = $course->categories()->where('is_active', true)
            ->orderedFor($request->user(), true)->withCount(['files' => fn ($files) => $files->visibleToTeachers()])->get();

        return view('teacher.category-order', compact('course', 'categories'));
    }

    public function save(Request $request, int $course): RedirectResponse|JsonResponse
    {
        $course = Course::visibleToTeachers()->findOrFail($course);
        $data = $request->validate([
            'order' => 'required|array|list', 'order.*' => 'required|integer|distinct',
            'pinned' => 'sometimes|array|list', 'pinned.*' => 'required|integer|distinct',
            'hidden' => 'sometimes|array|list', 'hidden.*' => 'required|integer|distinct',
        ]);
        $ids = $course->categories()->where('is_active', true)->pluck('id');
        $order = array_map('intval', $data['order']);
        $hidden = array_map('intval', $data['hidden'] ?? []);
        $pinned = array_map('intval', $data['pinned'] ?? []);
        if ($ids->count() !== count($order) || $ids->diff($order)->isNotEmpty() || array_diff([...$hidden, ...$pinned], $order)) {
            throw ValidationException::withMessages(['order' => 'تغيّرت الأقسام، أعد تحميل الصفحة قبل الحفظ.']);
        }
        $rows = [];
        foreach ($order as $index => $id) {
            $rows[] = ['user_id' => $request->user()->id, 'content_category_id' => $id, 'position' => $index,
                'pinned' => in_array($id, $pinned, true), 'hidden' => in_array($id, $hidden, true)];
        }
        DB::table('teacher_category_preferences')->upsert($rows, ['user_id', 'content_category_id'], ['position', 'pinned', 'hidden']);

        return $request->expectsJson() ? response()->json(['saved' => true]) : to_route('teacher.course', $course)->with('success', 'تم حفظ ترتيب الأقسام.');
    }

    public function reset(Request $request, int $course): RedirectResponse
    {
        $course = Course::visibleToTeachers()->findOrFail($course);
        DB::table('teacher_category_preferences')->where('user_id', $request->user()->id)
            ->whereIn('content_category_id', $course->categories()->select('id'))->delete();

        return to_route('teacher.course', $course)->with('success', 'تمت استعادة ترتيب الأقسام.');
    }
}
