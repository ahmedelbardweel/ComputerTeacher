<?php

namespace App\Models;

use Database\Factories\CourseFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Fillable(['name', 'position', 'is_active', 'content_category_id', 'course_unit_id', 'lesson_id', 'term_id', 'is_free', 'is_public', 'region', 'resource_group', 'variant'])]
class CourseFile extends Model
{
    /** @use HasFactory<CourseFileFactory> */
    use HasFactory;

    #[Scope]
    protected function forTeacher(Builder $query, User $teacher, bool $withRelations = true): void
    {
        $query->visibleToTeachers()->select('course_files.*')
            ->when($withRelations, fn ($q) => $q->with(['course', 'category', 'lesson.unit', 'unit', 'term.academicYear']))
            ->addSelect([
                'favorite_id' => DB::table('teacher_favorites')->select('id')->whereColumn('course_file_id', 'course_files.id')->where('user_id', $teacher->id),
                'download_count' => DB::table('teacher_downloads')->selectRaw('count(*)')->whereColumn('course_file_id', 'course_files.id')->where('user_id', $teacher->id),
            ]);
    }

    public const VARIANTS = ['material' => 'ملف', 'questions' => 'الأسئلة', 'answers' => 'نموذج الإجابة'];

    #[Scope]
    protected function publicLibrary(Builder $query): void
    {
        $query->visibleToTeachers()->where('is_free', true)->where('is_public', true);
    }

    #[Scope]
    protected function forRegion(Builder $query, ?string $region): void
    {
        if (filled($region)) {
            $query->where(fn ($files) => $files->whereNull('region')->orWhere('region', $region));
        }
    }

    public function formatLabel(): string
    {
        return $this->external_url ? 'رابط' : strtoupper(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    public function previewType(): ?string
    {
        if ($this->external_url) {
            return null;
        }

        return match (strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpeg', 'jpg' => 'image/jpeg',
            'webp' => 'image/webp',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            default => null,
        };
    }

    #[Scope]
    protected function visibleToTeachers(Builder $query): void
    {
        $query->where('course_files.is_active', true)
            ->whereHas('course', fn ($course) => $course->visibleToTeachers())
            ->whereHas('category', fn ($category) => $category->where('is_active', true))
            ->where(fn ($row) => $row->whereNull('term_id')
                ->orWhereHas('term', fn ($term) => $term->visibleToTeachers()))
            ->where(fn ($row) => $row->whereNull('course_unit_id')
                ->orWhereHas('unit', fn ($unit) => $unit->where('is_active', true)))
            ->where(fn ($row) => $row->whereNull('lesson_id')
                ->orWhereHas('lesson', fn ($lesson) => $lesson->where('is_active', true)
                    ->whereHas('unit', fn ($unit) => $unit->where('is_active', true))));
    }

    public function download(): StreamedResponse|RedirectResponse
    {
        if ($this->external_url) {
            abort_unless(parse_url($this->external_url, PHP_URL_SCHEME) === 'https', 404);

            return redirect()->away($this->external_url, 302, ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'private, no-store']);
        }
        $disk = Storage::disk('local');
        abort_unless($this->path && $disk->exists($this->path), 404);
        abort_unless($disk->exists($this->path), 404);

        return $disk->download($this->path, $this->original_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function downloadableWith(Collection $access): bool
    {
        return $this->is_free || self::hasCourseAccess($access, $this->course_id, $this->term_id);
    }

    public static function hasCourseAccess(Collection $access, int $course, ?int $term): bool
    {
        $terms = $access->get($course);

        return $terms && ($term === null || $terms->contains($term));
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ContentCategory::class, 'content_category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CourseUnit::class, 'course_unit_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }
}
