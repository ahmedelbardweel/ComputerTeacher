<?php

namespace App\Models;

use Database\Factories\CourseOfferingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['course_id', 'term_id'])]
class CourseOffering extends Model
{
    /** @use HasFactory<CourseOfferingFactory> */
    use HasFactory;

    public function available(): bool
    {
        $date = today()->toDateString();

        return $this->course->is_active && $this->course->grade->is_active && $this->course->grade->stage->is_active
            && $this->term->academicYear->is_active && $this->term->is_active
            && $this->term->starts_on <= $date && $this->term->ends_on >= $date;
    }

    public function label(): string
    {
        return implode(' · ', [$this->course->name, $this->course->grade->stage->name, $this->course->grade->name, $this->term->academicYear->name, $this->term->name]);
    }

    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class, 'plan_offerings');
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class, 'invoice_offerings');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'teacher_course_access')->withTimestamps();
    }
}
