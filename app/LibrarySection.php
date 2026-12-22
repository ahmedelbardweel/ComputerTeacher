<?php

namespace App;

use App\Models\Course;
use Illuminate\Database\Eloquent\Relations\HasMany;

enum LibrarySection: string
{
    case Categories = 'categories';
    case Units = 'units';
    case Lessons = 'lessons';
    case Files = 'files';

    public function title(): string
    {
        return match ($this) {
            self::Categories => 'تصنيفات المحتوى',
            self::Units => 'الوحدات',
            self::Lessons => 'الدروس',
            self::Files => 'الملفات',
        };
    }

    public function singular(): string
    {
        return match ($this) {
            self::Categories => 'تصنيف',
            self::Units => 'وحدة',
            self::Lessons => 'درس',
            self::Files => 'ملف',
        };
    }

    public function records(Course $course): HasMany
    {
        return match ($this) {
            self::Categories => $course->categories(),
            self::Units => $course->units(),
            self::Lessons => $course->lessons(),
            self::Files => $course->files(),
        };
    }
}
