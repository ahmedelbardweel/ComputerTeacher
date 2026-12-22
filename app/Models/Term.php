<?php

namespace App\Models;

use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'is_active', 'starts_on', 'ends_on', 'academic_year_id'])]
class Term extends Model
{
    /** @use HasFactory<TermFactory> */
    use HasFactory;

    #[Scope]
    protected function visibleToTeachers(Builder $query): void
    {
        $query->where('terms.is_active', true)
            ->whereHas('academicYear', fn ($year) => $year->where('is_active', true));
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_offerings')->withTimestamps();
    }
}
