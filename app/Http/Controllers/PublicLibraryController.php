<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseFile;
use App\Services\LibraryResources;
use App\Services\SiteOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicLibraryController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'q' => 'nullable|string|max:150',
            'stage' => 'nullable|integer|min:1',
            'grade' => 'nullable|integer|min:1',
            'course' => 'nullable|integer|min:1',
            'category' => 'nullable|string|max:150',
            'region' => 'nullable|string|max:100',
        ]);
        $catalog = Course::visibleToTeachers()->whereHas('files', fn ($files) => $files->publicLibrary())
            ->with('grade.stage')->orderBy('name')->get();
        $stages = $catalog->pluck('grade.stage')->unique('id')->sortBy('name');
        $courses = $catalog->when($request->filled('stage'), fn ($list) => $list->where('grade.stage_id', $request->integer('stage')));
        $grades = $courses->pluck('grade')->unique('id')->sortBy('name');
        if ($request->filled('grade')) {
            $courses = $courses->where('grade_id', $request->integer('grade'));
        }
        $query = CourseFile::publicLibrary()->whereIn('course_id', $courses->pluck('id'))
            ->when($request->filled('course'), fn ($files) => $files->where('course_id', $request->integer('course')));
        $regions = (clone $query)->whereNotNull('region')->distinct()->orderBy('region')->pluck('region');
        $categories = \App\Models\ContentCategory::whereIn('id', (clone $query)->select('content_category_id'))
            ->distinct()->orderBy('name')->pluck('name');
        $query->forRegion($request->input('region'))
            ->when($request->filled('category'), fn ($files) => $files->whereHas('category', fn ($cat) => $cat->where('name', $request->input('category'))));
        if ($request->filled('q')) {
            $pattern = '%'.$request->input('q').'%';
            $query->where(fn ($files) => $files->where('name', 'like', $pattern)
                ->orWhere('original_name', 'like', $pattern)->orWhere('resource_group', 'like', $pattern)
                ->orWhereHas('lesson', fn ($lesson) => $lesson->where('name', 'like', $pattern))
                ->orWhereHas('course', fn ($course) => $course->where('name', 'like', $pattern)));
        }
        $cards = LibraryResources::cards($query->with(['course.grade.stage', 'category', 'lesson.unit', 'unit', 'term.academicYear']));

        return view('visitors', compact('stages', 'grades', 'courses', 'regions', 'categories', 'cards') + [
            'page' => 'library', 'title' => 'مكتبة الطلاب', 'site' => SiteOptions::get(),
        ]);
    }

    public function download(int $file): StreamedResponse|RedirectResponse
    {
        return CourseFile::publicLibrary()->findOrFail($file)->download();
    }
}
