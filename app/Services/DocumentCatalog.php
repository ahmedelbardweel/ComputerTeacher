<?php

namespace App\Services;

class DocumentCatalog
{
    public const TYPES = [
        'portfolio' => ['ملف الإنجاز الإلكتروني', 'library', 'وثّق أعمالك وشواهدك وخطة تطوّرك المهني.', 'ملف إنجاز'],
        'cv' => ['السيرة الذاتية', 'account', 'اعرض خبراتك ومؤهلاتك في قالب تختاره.', 'سيرة ذاتية'],
        'report' => ['التقارير المدرسية', 'reports.index', 'سجّل تنفيذ نشاط ونتائجه وأرفق الشواهد.', 'تقرير مدرسي'],
        'certificate' => ['شهادات الشكر والتقدير', 'award', 'صمّم شهادة أو مجموعة شهادات بالأسماء.', 'شهادة شكر وتقدير'],
        'exam' => ['الاختبارات', 'lessons', 'كوّن ورقة أسئلة ونموذج إجابة من البنك.', 'اختبار'],
        'tracking' => ['سجلات المتابعة', 'grades', 'تابع حضور الطلاب وواجباتهم ومشاركتهم.', 'سجل متابعة'],
        'active' => ['التعلم النشط', 'users.index', 'وثّق استراتيجياتك ومهام المجموعات وتقييمها.', 'سجل تعلم نشط'],
    ];

    public const TEMPLATES = ['modern' => 'عصري', 'classic' => 'كلاسيكي', 'simple' => 'بسيط'];

    public const QUESTION_TYPES = ['choice' => 'اختيار من متعدد', 'boolean' => 'صح أو خطأ', 'written' => 'إجابة مكتوبة'];

    public const COLUMNS = [
        'tracking' => ['name' => 'اسم الطالب', 'attendance' => 'الحضور', 'homework' => 'الواجب', 'participation' => 'المشاركة', 'score' => 'الدرجة', 'notes' => 'ملاحظات'],
        'active' => ['name' => 'المجموعة أو الطالب', 'role' => 'الدور', 'task' => 'المهمة', 'output' => 'ناتج التعلم', 'evaluation' => 'التقييم'],
    ];

    /** @return array<string,array{0:string,1:string,2?:bool}> */
    public static function fields(string $kind): array
    {
        $teacher = ['teacher' => ['اسم المعلم', 'text', true]];
        $school = ['school' => ['المدرسة أو الجهة', 'text', true]];
        $date = ['date' => ['التاريخ', 'date', true]];
        $class = ['subject' => ['المادة', 'text', true], 'grade' => ['الصف والفصل', 'text', true]];
        $profile = ['email' => ['البريد الإلكتروني', 'email'], 'phone' => ['الجوال', 'text'], 'intro' => ['نبذة مهنية', 'area', true]];

        return match ($kind) {
            'portfolio' => $teacher + $school + ['year' => ['العام الدراسي', 'text', true], 'specialty' => ['التخصص', 'text']] + $profile + [
                'vision' => ['الرؤية والأهداف', 'area'], 'experience' => ['الخبرات والمؤهلات', 'area'],
                'work' => ['الإنجازات والمبادرات', 'area', true], 'training' => ['التطوير المهني', 'area'],
                'evidence' => ['وصف الشواهد وأثرها', 'area'], 'reflection' => ['التأمل وخطة التحسين', 'area'],
            ],
            'cv' => $teacher + ['job' => ['المسمى الوظيفي', 'text', true], 'city' => ['المدينة', 'text']] + $profile + [
                'education' => ['المؤهلات العلمية', 'area', true], 'experience' => ['الخبرة العملية', 'area'],
                'skills' => ['المهارات', 'area'], 'training' => ['الدورات والشهادات', 'area'],
                'achievements' => ['الإنجازات', 'area'], 'languages' => ['اللغات', 'area'],
            ],
            'report' => $teacher + $school + $date + ['audience' => ['الفئة المستهدفة', 'text'], 'place' => ['مكان التنفيذ', 'text'],
                'count' => ['عدد المستفيدين', 'number'], 'goals' => ['الأهداف', 'area', true], 'execution' => ['وصف التنفيذ', 'area', true],
                'results' => ['النتائج ومؤشرات النجاح', 'area'], 'recommendations' => ['التوصيات', 'area'], 'principal' => ['مدير المدرسة', 'text']],
            'certificate' => $school + $date + ['recipients' => ['أسماء المكرّمين، اسم واحد في كل سطر', 'area', true],
                'reason' => ['نص التقدير', 'area', true], 'signer' => ['اسم الموقّع', 'text', true], 'position' => ['صفة الموقّع', 'text', true]],
            'exam' => $teacher + $school + $class + $date + ['minutes' => ['المدة بالدقائق', 'number', true], 'instructions' => ['تعليمات الاختبار', 'area']],
            'tracking' => $teacher + $school + $class + $date + ['period' => ['الفترة أو الحصة', 'text']],
            'active' => $teacher + $school + $class + $date + ['strategy' => ['استراتيجية التعلم', 'text', true], 'goal' => ['هدف النشاط', 'area', true], 'reflection' => ['ملاحظات التحسين', 'area']],
        };
    }
}
