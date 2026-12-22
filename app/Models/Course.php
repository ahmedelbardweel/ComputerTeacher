<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'is_active', 'grade_id'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    #[Scope]
    protected function personalized(Builder $query, User $teacher, bool $includeHidden = false): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('courses.*');
        }
        $query->leftJoin('teacher_course_preferences as pref', fn ($join) => $join->on('pref.course_id', '=', 'courses.id')->where('pref.user_id', $teacher->id))
            ->addSelect('pref.pinned', 'pref.hidden')
            ->when(! $includeHidden, fn ($q) => $q->where(fn ($pref) => $pref->whereNull('pref.hidden')->orWhere('pref.hidden', false)))
            ->orderByRaw('COALESCE(pref.pinned, 0) DESC')
            ->orderByRaw('CASE WHEN pref.position IS NULL THEN 1 ELSE 0 END')
            ->orderBy('pref.position');
    }

    #[Scope]
    protected function visibleToTeachers(Builder $query): void
    {
        $query->where('courses.is_active', true)
            ->whereHas('grade', fn ($grade) => $grade->where('is_active', true)
                ->whereHas('stage', fn ($stage) => $stage->where('is_active', true)))
            ->where(fn ($courses) => $courses->doesntHave('terms')
                ->orWhereHas('terms', fn ($terms) => $terms->visibleToTeachers()));
    }

    public function categories(): HasMany
    {
        return $this->hasMany(ContentCategory::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(CourseUnit::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(CourseFile::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(Term::class, 'course_offerings')->withTimestamps();
    }
}
