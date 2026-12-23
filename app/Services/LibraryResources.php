<?php

namespace App\Services;

use App\Models\CourseFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LibraryResources
{
    public const PRESETS = [
        'التحضير', 'التقويم الرسمي', 'توزيع المقرر', 'المسرد', 'مذكرة الخطة الأسبوعية', 'أهداف التعليم', 'أنماط التعلم', 'استراتيجيات التدريس',
        'العرض الترحيبي', 'العروض التقديمية', 'أوراق العمل', 'الأنشطة الصفية والواجبات المنزلية', 'إثراءات الفيديو', 'الملخصات', 'دروس المدونة', 'كتاب الطالب', 'دليل المعلم', 'حلول كتاب الطالب',
        'الاختبار التشخيصي', 'الاختبار الفتري الأول', 'الاختبار الفتري الثاني', 'بنك الأسئلة', 'تقويم الوحدات', 'تقويم الدرس الورقي', 'تقويم الدرس الإلكتروني', 'الواجبات الإلكترونية', 'تحليل الفقرات', 'تحليل النتائج',
        'سجلات المتابعة', 'المسابقات', 'المهارات الأساسية', 'الخطط الإثرائية', 'الخطط العلاجية', 'مهارات التفكير', 'الفاقد التعليمي الورقي', 'الفاقد التعليمي الإلكتروني', 'همسات توعوية',
        'دليل البدائل للبرامج', 'الأكواد البرمجية', 'مرفقات المنهج', 'البرامج', 'الخطوط',
        'كتاب الرخصة المهنية', 'ملف الإنجاز الإلكتروني', 'ملف الإنجاز الورقي', 'السيرة الذاتية', 'التقارير', 'شهادات الشكر',
    ];

    private const GROUP = ['course_id', 'content_category_id', 'course_unit_id', 'lesson_id', 'term_id', 'region', 'resource_group'];

    /** @return LengthAwarePaginator<int, Collection<int, CourseFile>> */
    public static function cards(Builder|Relation $query): LengthAwarePaginator
    {
        $rows = (clone $query)->toBase()->reorder()->select(self::GROUP)
            ->selectRaw('CASE WHEN resource_group IS NULL THEN id ELSE 0 END AS single_id, MIN(position) AS first_position, MIN(id) AS first_id')
            ->groupBy([...self::GROUP, 'single_id']);
        $cards = $rows->newQuery()->fromSub($rows, 'resources')
            ->orderBy('first_position')->orderBy('first_id')->paginate(12)->withQueryString();
        if ($cards->isEmpty()) {
            return $cards;
        }

        $files = $query->where(function ($filter) use ($cards): void {
            foreach ($cards as $card) {
                $filter->orWhere($card->single_id ? ['id' => (int) $card->single_id] : array_intersect_key((array) $card, array_flip(self::GROUP)));
            }
        })->orderBy('position')->orderBy('id')->get();

        return $cards->through(function (object $card) use ($files): Collection {
            return $files->filter(function (CourseFile $file) use ($card): bool {
                if ($card->single_id) {
                    return $file->id === (int) $card->single_id;
                }
                foreach (self::GROUP as $column) {
                    $fileVal = $file->$column;
                    $cardVal = $card->$column;
                    if ($fileVal === null && $cardVal === null) {
                        continue;
                    }
                    if ($fileVal === null || $cardVal === null) {
                        return false;
                    }
                    if ($column === 'resource_group') {
                        if (mb_strtolower((string) $fileVal) !== mb_strtolower((string) $cardVal)) {
                            return false;
                        }
                    } elseif ((string) $fileVal !== (string) $cardVal) {
                        return false;
                    }
                }

                return true;
            })->sortBy(fn (CourseFile $file): int => match ($file->variant) {
                'questions' => 0, 'answers' => 2, default => 1,
            })->values();
        });
    }
}
