<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseFile;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TeacherActivity
{
    public function viewed(User $teacher, int $course, ?int $unit = null, ?int $lesson = null, ?int $file = null, ?int $term = null): void
    {
        $key = match (true) {
            $file !== null => 'file-'.$file,
            $lesson !== null => 'lesson-'.$lesson,
            $unit !== null => 'unit-'.$unit,
            default => 'course-'.$course,
        };
        $time = now();
        $row = [
            'user_id' => $teacher->id, 'resource' => $key, 'course_id' => $course, 'course_unit_id' => $unit,
            'lesson_id' => $lesson, 'course_file_id' => $file, 'term_id' => $term, 'viewed_at' => $time->format('Y-m-d H:i:s.u'),
        ];
        if ($file === null) {
            DB::table('teacher_views')->upsert([$row], ['user_id', 'resource'], ['viewed_at', 'course_unit_id', 'lesson_id', 'term_id']);

            return;
        }
        DB::transaction(function () use ($row, $file, $time): void {
            DB::table('teacher_views')->upsert([$row], ['user_id', 'resource'], ['viewed_at', 'course_unit_id', 'lesson_id', 'term_id']);
            $this->incrementFileActivity($file, $time->toDateString(), 'previews');
        });
    }

    public function history(User $teacher): Builder
    {
        return DB::table('teacher_views as v')
            ->where('v.user_id', $teacher->id)
            ->join('courses as c', 'c.id', '=', 'v.course_id')
            ->leftJoin('course_units as u', 'u.id', '=', 'v.course_unit_id')
            ->leftJoin('lessons as l', 'l.id', '=', 'v.lesson_id')
            ->leftJoin('course_files as f', 'f.id', '=', 'v.course_file_id')
            ->whereIn('c.id', Course::visibleToTeachers()->select('courses.id'))
            ->where(fn ($q) => $q->whereNull('v.course_unit_id')->orWhere('u.is_active', true))
            ->where(fn ($q) => $q->whereNull('v.lesson_id')->orWhere(fn ($lesson) => $lesson->where('l.is_active', true)->whereColumn('l.course_unit_id', 'v.course_unit_id')))
            ->where(fn ($q) => $q->whereNull('v.term_id')->orWhereExists(
                DB::table('course_offerings')->whereColumn('course_id', 'v.course_id')->whereColumn('term_id', 'v.term_id')
                    ->whereIn('term_id', Term::visibleToTeachers()->select('terms.id'))
            ))
            ->where(fn ($q) => $q->whereNull('v.course_file_id')->orWhereIn('v.course_file_id', CourseFile::visibleToTeachers()->select('course_files.id')))
            ->select('v.*', 'c.name as course', 'u.name as unit', 'l.name as lesson', 'f.name as file', 'f.is_free', 'f.term_id as file_term_id')
            ->orderByDesc('v.viewed_at')->orderByDesc('v.id');
    }

    public function downloaded(User $teacher, CourseFile $file): void
    {
        DB::transaction(function () use ($teacher, $file): void {
            $time = now();
            DB::table('teacher_downloads')->insert(['user_id' => $teacher->id, 'course_file_id' => $file->id, 'created_at' => $time]);
            $this->incrementFileActivity($file->id, $time->toDateString(), 'downloads');
        });
    }

    private function incrementFileActivity(int $file, string $date, string $counter): void
    {
        DB::table('file_daily_stats')->upsert(
            [['activity_date' => $date, 'course_file_id' => $file, $counter => 1]],
            ['activity_date', 'course_file_id'],
            [$counter => DB::raw($counter.' + 1')]
        );
    }
}
