<?php

namespace App;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Stage;
use App\Models\Term;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

enum AcademicSection: string
{
    case Years = 'years';
    case Terms = 'terms';
    case Stages = 'stages';
    case Grades = 'grades';
    case Courses = 'courses';

    public function title(): string
    {
        return match ($this) {
            self::Years => 'السنوات الدراسية',
            self::Terms => 'الفصول الدراسية',
            self::Stages => 'المراحل',
            self::Grades => 'الصفوف',
            self::Courses => 'المقررات',
        };
    }

    public function singular(): string
    {
        return match ($this) {
            self::Years => 'سنة دراسية',
            self::Terms => 'فصل دراسي',
            self::Stages => 'مرحلة',
            self::Grades => 'صف',
            self::Courses => 'مقرر',
        };
    }

    public function example(): string
    {
        return match ($this) {
            self::Years => '1448 هـ',
            self::Terms => 'الفصل الأول',
            self::Stages => 'المرحلة الثانوية',
            self::Grades => 'الأول الثانوي',
            self::Courses => 'تقنية رقمية 1',
        };
    }

    public function model(): Model
    {
        return match ($this) {
            self::Years => new AcademicYear,
            self::Terms => new Term,
            self::Stages => new Stage,
            self::Grades => new Grade,
            self::Courses => new Course,
        };
    }

    public function parent(): ?self
    {
        return match ($this) {
            self::Terms => self::Years,
            self::Grades => self::Stages,
            self::Courses => self::Grades,
            default => null,
        };
    }

    public function foreignKey(): ?string
    {
        return $this->parent()?->model()->getForeignKey();
    }

    public function dated(): bool
    {
        return $this === self::Years || $this === self::Terms;
    }

    public function query(): Builder
    {
        $query = $this->model()->newQuery();

        return match ($this) {
            self::Years => $query->orderByDesc('starts_on'),
            self::Terms => $query->with('academicYear')->orderByDesc('starts_on'),
            self::Stages => $query->orderBy('name'),
            self::Grades => $query->with('stage')->orderBy('stage_id')->orderBy('name'),
            self::Courses => $query->with(['grade.stage', 'terms.academicYear'])->latest('id'),
        };
    }
}
