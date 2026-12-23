<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ContentCategory;
use App\Models\Course;
use App\Models\CourseFile;
use App\Models\CourseOffering;
use App\Models\CourseUnit;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\Plan;
use App\Models\Stage;
use App\Models\Term;
use App\Models\Testimonial;
use App\Models\User;
use App\Role;
use App\Services\SiteOptions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class PlatformDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Accounts (preserve existing Owner/Admin, add realistic demo teachers)
        $owner = User::firstOrCreate(
            ['email' => 'owner@example.test'],
            [
                'name' => 'مالك النظام',
                'password' => Hash::make('password'),
                'role' => Role::Owner,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@example.test'],
            [
                'name' => 'الأدمن',
                'password' => Hash::make('password'),
                'role' => Role::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $teacher = User::firstOrCreate(
            ['email' => 'teacher@example.test'],
            [
                'name' => 'أ. خالد عبد الله العتيبي',
                'phone' => '0551234567',
                'password' => Hash::make('password'),
                'role' => Role::Teacher,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $teacher2 = User::firstOrCreate(
            ['email' => 'teacher2@example.test'],
            [
                'name' => 'أ. نورة محمد القحطاني',
                'phone' => '0557654321',
                'password' => Hash::make('password'),
                'role' => Role::Teacher,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 2. Academic Year & Terms (1448هـ)
        $year = AcademicYear::firstOrCreate(
            ['name' => '1448هـ'],
            [
                'is_active' => true,
                'starts_on' => today()->subDays(15)->toDateString(),
                'ends_on' => today()->addDays(240)->toDateString(),
            ]
        );

        $term1 = Term::firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'الفصل الدراسي الأول'],
            [
                'is_active' => true,
                'starts_on' => today()->subDays(15)->toDateString(),
                'ends_on' => today()->addDays(110)->toDateString(),
            ]
        );

        $term2 = Term::firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'الفصل الدراسي الثاني'],
            [
                'is_active' => true,
                'starts_on' => today()->addDays(111)->toDateString(),
                'ends_on' => today()->addDays(240)->toDateString(),
            ]
        );

        // 3. Stages, Grades & the 9 Core Courses from Inventory
        $structure = [
            'المرحلة الابتدائية' => [
                ['grade' => 'الصف الرابع الابتدائي', 'course' => 'رابع ابتدائي', 'coding' => false],
                ['grade' => 'الصف الخامس الابتدائي', 'course' => 'خامس ابتدائي', 'coding' => false],
                ['grade' => 'الصف السادس الابتدائي', 'course' => 'سادس ابتدائي', 'coding' => false],
            ],
            'المرحلة المتوسطة' => [
                ['grade' => 'الصف الأول المتوسط', 'course' => 'أول متوسط', 'coding' => true],
                ['grade' => 'الصف الثاني المتوسط', 'course' => 'ثاني متوسط', 'coding' => true],
                ['grade' => 'الصف الثالث المتوسط', 'course' => 'ثالث متوسط', 'coding' => true],
            ],
            'المرحلة الثانوية' => [
                ['grade' => 'الصف الأول الثانوي', 'course' => 'تقنية رقمية 1', 'coding' => true],
                ['grade' => 'الصف الثاني الثانوي', 'course' => 'تقنية رقمية 2', 'coding' => true],
                ['grade' => 'الصف الثالث الثانوي', 'course' => 'تقنية رقمية 3', 'coding' => true],
            ],
        ];

        $baseCategories = [
            'الاختبار الفتري الأول',
            'الاختبار الفتري الثاني',
            'العروض التقديمية',
            'مذكرة أوراق العمل',
            'التحضير',
            'تقويم الوحدات',
            'توزيع المقرر',
            'بنك الأسئلة',
            'سجلات المتابعة',
            'المسابقات',
            'حلول كتاب الطالب',
            'كتاب الطالب',
            'دليل المعلم',
        ];

        // Minimal valid PDF binary so in-browser preview & download work 100%
        $samplePdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>endobj\n4 0 obj<< /Length 55 >>stream\nBT /F1 20 Tf 72 720 Td (Moallem Al-Hasib Sample PDF) Tj ET\nendstream endobj\n5 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj\nxref\n0 6\n0000000000 65535 f \n0000000010 00000 n \n0000000060 00000 n \n0000000117 00000 n \n0000000242 00000 n \n0000000347 00000 n \ntrailer<< /Size 6 /Root 1 0 R >>\nstartxref\n417\n%%EOF\n";

        $disk = Storage::disk('local');
        $offeringsByStage = [];
        $allTerm1Offerings = [];
        $coursesByName = [];
        $freeSampleIds = [];

        foreach ($structure as $stageName => $entries) {
            $stage = Stage::firstOrCreate(['name' => $stageName], ['is_active' => true]);
            $offeringsByStage[$stageName] = [];

            foreach ($entries as $entry) {
                $grade = Grade::firstOrCreate(
                    ['stage_id' => $stage->id, 'name' => $entry['grade']],
                    ['is_active' => true]
                );

                $course = Course::firstOrCreate(
                    ['grade_id' => $grade->id, 'name' => $entry['course']],
                    ['is_active' => true]
                );
                $coursesByName[$course->name] = $course;

                $offering1 = CourseOffering::firstOrCreate(
                    ['course_id' => $course->id, 'term_id' => $term1->id],
                    ['addon_amount' => 6600]
                );
                CourseOffering::firstOrCreate(
                    ['course_id' => $course->id, 'term_id' => $term2->id],
                    ['addon_amount' => 6600]
                );

                $offeringsByStage[$stageName][] = $offering1;
                $allTerm1Offerings[] = $offering1;

                // Categories
                $categoryNames = $entry['coding']
                    ? [...$baseCategories, 'الأكواد البرمجية']
                    : $baseCategories;

                $catModels = [];
                foreach ($categoryNames as $pos => $catName) {
                    $catModels[$catName] = ContentCategory::firstOrCreate(
                        ['course_id' => $course->id, 'name' => $catName],
                        ['position' => $pos + 1, 'is_active' => true]
                    );
                }

                // Units & Lessons
                $unitsSpec = [
                    'الوحدة الأولى: أساسيات الحاسب والنظام' => ['الدرس الأول: مكونات الحاسب', 'الدرس الثاني: الملفات والمجلدات'],
                    'الوحدة الثانية: المستندات والبيانات' => ['الدرس الأول: تنسيق المستندات', 'الدرس الثاني: الجداول والرسوم البيانية'],
                    'الوحدة الثالثة: البرمجة والتفكير الحاسوبي' => ['الدرس الأول: الخوارزميات واللبنات', 'الدرس الثاني: المشروع التطبيقي'],
                ];

                $unitModels = [];
                $lessonModels = [];
                $uPos = 1;
                foreach ($unitsSpec as $unitName => $lessonNames) {
                    $unit = CourseUnit::firstOrCreate(
                        ['course_id' => $course->id, 'name' => $unitName],
                        ['position' => $uPos++, 'is_active' => true]
                    );
                    $unitModels[] = $unit;

                    $lPos = 1;
                    foreach ($lessonNames as $lessonName) {
                        $lessonModels[] = Lesson::firstOrCreate(
                            ['course_id' => $course->id, 'course_unit_id' => $unit->id, 'name' => $lessonName],
                            ['position' => $lPos++, 'is_active' => true]
                        );
                    }
                }

                // Real Downloadable & Previewable Files for Each Course
                $filesSpec = [
                    [
                        'name' => $course->name.' | عرض الدرس الأول (PDF)',
                        'category' => 'العروض التقديمية',
                        'unit' => $unitModels[0],
                        'lesson' => $lessonModels[0],
                        'ext' => 'pdf',
                        'free' => true,
                        'body' => $samplePdf,
                    ],
                    [
                        'name' => $course->name.' | عرض الدرس الثاني (PPTX)',
                        'category' => 'العروض التقديمية',
                        'unit' => $unitModels[0],
                        'lesson' => $lessonModels[1],
                        'ext' => 'pptx',
                        'free' => false,
                        'body' => 'Demo PPTX content for '.$course->name,
                    ],
                    [
                        'name' => $course->name.' | الاختبار الفتري الأول - النموذج والإجابة',
                        'category' => 'الاختبار الفتري الأول',
                        'unit' => $unitModels[0],
                        'lesson' => null,
                        'ext' => 'pdf',
                        'free' => false,
                        'body' => $samplePdf,
                    ],
                    [
                        'name' => $course->name.' | الاختبار الفتري الثاني - 10 فقرات (DOCX)',
                        'category' => 'الاختبار الفتري الثاني',
                        'unit' => $unitModels[1],
                        'lesson' => null,
                        'ext' => 'docx',
                        'free' => false,
                        'body' => 'Demo DOCX exam for '.$course->name,
                    ],
                    [
                        'name' => $course->name.' | مذكرة أوراق العمل والأنشطة',
                        'category' => 'مذكرة أوراق العمل',
                        'unit' => $unitModels[1],
                        'lesson' => $lessonModels[2],
                        'ext' => 'pdf',
                        'free' => true,
                        'body' => $samplePdf,
                    ],
                    [
                        'name' => $course->name.' | التحضير الجاهز للمعلم',
                        'category' => 'التحضير',
                        'unit' => null,
                        'lesson' => null,
                        'ext' => 'pdf',
                        'free' => false,
                        'body' => $samplePdf,
                    ],
                    [
                        'name' => $course->name.' | توزيع المقرر للفصل الدراسي الأول',
                        'category' => 'توزيع المقرر',
                        'unit' => null,
                        'lesson' => null,
                        'ext' => 'pdf',
                        'free' => true,
                        'body' => $samplePdf,
                    ],
                    [
                        'name' => $course->name.' | بنك أسئلة الوحدة الثالثة',
                        'category' => 'بنك الأسئلة',
                        'unit' => $unitModels[2],
                        'lesson' => $lessonModels[4],
                        'ext' => 'pdf',
                        'free' => false,
                        'body' => $samplePdf,
                    ],
                ];

                foreach ($filesSpec as $fPos => $spec) {
                    $path = sprintf('seed/course-%d-file-%d.%s', $course->id, $fPos + 1, $spec['ext']);
                    if (! $disk->exists($path)) {
                        $disk->put($path, $spec['body']);
                    }

                    $file = CourseFile::firstOrCreate(
                        ['path' => $path],
                        [
                            'course_id' => $course->id,
                            'content_category_id' => $catModels[$spec['category']]->id,
                            'course_unit_id' => $spec['unit']?->id,
                            'lesson_id' => $spec['lesson']?->id,
                            'term_id' => $term1->id,
                            'name' => $spec['name'],
                            'original_name' => 'course-'.$course->id.'-item-'.($fPos + 1).'.'.$spec['ext'],
                            'size' => strlen($spec['body']),
                            'position' => $fPos + 1,
                            'is_active' => true,
                            'is_free' => $spec['free'],
                        ]
                    );

                    if ($spec['free'] && count($freeSampleIds) < 4) {
                        $freeSampleIds[] = $file->id;
                    }
                }
            }
        }

        // 4. Grant Demo Teacher Access to رابع ابتدائي + خامس ابتدائي (so both active & locked states are visible)
        foreach (['رابع ابتدائي', 'خامس ابتدائي'] as $grantedName) {
            if (isset($coursesByName[$grantedName])) {
                $offering = CourseOffering::where('course_id', $coursesByName[$grantedName]->id)
                    ->where('term_id', $term1->id)
                    ->first();
                if ($offering) {
                    $teacher->offerings()->syncWithoutDetaching([$offering->id]);
                }
            }
        }

        // 5. Subscription Plans
        $plansSpec = [
            [
                'name' => 'باقة المرحلة الابتدائية',
                'description' => 'وصول كامل لمقررات رابع وخامس وسادس ابتدائي مع التحضير والعروض وأوراق العمل والاختبارات.',
                'amount' => 6600,
                'days' => 120,
                'device_limit' => 3,
                'trial_days' => 3,
                'offerings' => $offeringsByStage['المرحلة الابتدائية'],
            ],
            [
                'name' => 'باقة المرحلة المتوسطة',
                'description' => 'وصول كامل لمقررات أول وثاني وثالث متوسط شاملًا الأكواد البرمجية والاختبارات العملية.',
                'amount' => 6600,
                'days' => 120,
                'device_limit' => 3,
                'trial_days' => 0,
                'offerings' => $offeringsByStage['المرحلة المتوسطة'],
            ],
            [
                'name' => 'باقة المرحلة الثانوية (تقنية رقمية)',
                'description' => 'تشمل تقنية رقمية 1 و 2 و 3 بجميع العروض التقديمية، الأكواد، وبنوك الأسئلة.',
                'amount' => 9900,
                'days' => 120,
                'device_limit' => 3,
                'trial_days' => 0,
                'offerings' => $offeringsByStage['المرحلة الثانوية'],
            ],
            [
                'name' => 'الباقة الشاملة لمعلم الحاسب',
                'description' => 'جميع المقررات التسعة للمراحل الابتدائية والمتوسطة والثانوية في اشتراك واحد شامل.',
                'amount' => 14900,
                'days' => 180,
                'device_limit' => 4,
                'trial_days' => 7,
                'offerings' => $allTerm1Offerings,
            ],
        ];

        foreach ($plansSpec as $p) {
            $plan = Plan::firstOrCreate(
                ['name' => $p['name']],
                [
                    'description' => $p['description'],
                    'amount' => $p['amount'],
                    'days' => $p['days'],
                    'is_active' => true,
                ]
            );
            DB::table('plans')->where('id', $plan->id)->update([
                'device_limit' => $p['device_limit'],
                'trial_days' => $p['trial_days'],
            ]);
            $plan->offerings()->syncWithoutDetaching(collect($p['offerings'])->pluck('id')->all());
        }

        // Promotional Discount Coupon
        DB::table('promotions')->insertOrIgnore([
            'name' => 'عرض بداية الفصل الدراسي',
            'code' => 'SAUDI20',
            'plan_id' => null,
            'type' => 'percent',
            'value' => 20,
            'starts_on' => today()->subDays(5)->toDateString(),
            'ends_on' => today()->addDays(60)->toDateString(),
            'usage_limit' => 200,
            'enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 6. Professional License Course Lessons (الرخصة المهنية)
        if (DB::table('license_lessons')->count() === 0) {
            $licenseLessons = [
                [
                    'title' => 'مقدمة في الشبكات ونموذج OSI',
                    'section' => 'الشبكات والاتصالات',
                    'content' => "تُعد طبقات نموذج OSI السبع الأساس لفهم انتقال البيانات عبر الشبكات.\nتبدأ من الطبقة الفيزيائية وحتى طبقة التطبيقات، ولكل طبقة بروتوكولاتها ومهامها المحددة.",
                    'question' => 'في أي طبقة من نموذج OSI يعمل بروتوكول التوجيه IP؟',
                    'choices' => json_encode(['طبقة الشبكة (Network)', 'طبقة ربط البيانات (Data Link)', 'طبقة النقل (Transport)', 'طبقة التطبيقات (Application)'], JSON_UNESCAPED_UNICODE),
                    'correct' => 0,
                    'explanation' => 'يعمل بروتوكول IP في الطبقة الثالثة (طبقة الشبكة) المسؤولة عن العنونة المنطقية وتوجيه الحزم.',
                    'position' => 1,
                    'published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'الخوارزميات وهياكل البيانات الأساسية',
                    'section' => 'البرمجة والخوارزميات',
                    'content' => "تساعد هياكل البيانات مثل المكدس (Stack) والطابور (Queue) في تنظيم معالجة البيانات بكفاءة.\nالمكدس يعتمد مبدأ LIFO بينما يعتمد الطابور مبدأ FIFO.",
                    'question' => 'أي بنية بيانات تعمل بمبدأ «آخر من يدخل أول من يخرج» (LIFO)؟',
                    'choices' => json_encode(['الطابور (Queue)', 'المكدس (Stack)', 'القائمة المتصلة', 'الشجرة الثنائية'], JSON_UNESCAPED_UNICODE),
                    'correct' => 1,
                    'explanation' => 'المكدس (Stack) يُخرج آخر عنصر أُضيف إليه أولًا (Last In, First Out).',
                    'position' => 2,
                    'published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'مبادئ الأمن السيبراني والتشفير',
                    'section' => 'أمن المعلومات',
                    'content' => "يرتكز أمن المعلومات على مثلث CIA: السرية (Confidentiality)، السلامة (Integrity)، والتوافر (Availability).\nيُستخدم التشفير المتماثل وغير المتماثل لحماية البيانات أثناء النقل والتخزين.",
                    'question' => 'ما المقصود بمبدأ «السلامة» (Integrity) في أمن المعلومات؟',
                    'choices' => json_encode(['إخفاء البيانات عن غير المصرح لهم', 'ضمان عدم تعديل البيانات أو العبث بها دون إذن', 'توفر الخدمة طوال الوقت', 'نسخ البيانات تلقائيًا'], JSON_UNESCAPED_UNICODE),
                    'correct' => 1,
                    'explanation' => 'السلامة تعني الحفاظ على دقة البيانات واكتمالها ومنع تعديلها غير المصرح به.',
                    'position' => 3,
                    'published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'استراتيجيات تدريس المهارات الرقمية',
                    'section' => 'طرق التدريس التخصصية',
                    'content' => "التعلم القائم على المشاريع (PBL) وحل المشكلات يُعدّان من أنجح الاستراتيجيات في معامل الحاسب.\nيتعلم الطالب عبر تطبيق عملي حقيقي يرسّخ الفهم البرمجي والتقني.",
                    'question' => 'ما أبرز ميزة للتعلم القائم على المشاريع في تدريس الحاسب؟',
                    'choices' => json_encode(['الاعتماد على الحفظ النظري فقط', 'تنمية مهارات الحل العملي والعمل التعاوني', 'تقليل وقت التطبيق العملي', 'إلغاء التقويم المستمر'], JSON_UNESCAPED_UNICODE),
                    'correct' => 1,
                    'explanation' => 'يربط التعلم القائم على المشاريع المعرفة النظرية بالتطبيق العملي ومهارات التعاون.',
                    'position' => 4,
                    'published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ];
            DB::table('license_lessons')->insert($licenseLessons);
        }

        // 7. Site News Categories & Posts (أخبار الموقع)
        $newsCatUpdates = NewsCategory::firstOrCreate(['slug' => 'curriculum-updates'], ['name' => 'تحديثات المقررات', 'position' => 1, 'is_active' => true]);
        $newsCatLicense = NewsCategory::firstOrCreate(['slug' => 'professional-license'], ['name' => 'أخبار الرخصة المهنية', 'position' => 2, 'is_active' => true]);
        $newsCatPlatform = NewsCategory::firstOrCreate(['slug' => 'platform-announcements'], ['name' => 'إعلانات المنصة', 'position' => 3, 'is_active' => true]);

        NewsPost::firstOrCreate(
            ['slug' => 'term-1-1448-curriculum-launch'],
            [
                'news_category_id' => $newsCatUpdates->id,
                'user_id' => $owner->id,
                'title' => 'إتاحة جميع مقررات الفصل الدراسي الأول 1448هـ',
                'excerpt' => 'تم رفع العروض التقديمية، التحضير، مذكرات أوراق العمل، والاختبارات الفترية للمراحل الابتدائية والمتوسطة والثانوية.',
                'body' => "يسرّ فريق منصة معلم الحاسب إعلان إتاحة محتوى الفصل الدراسي الأول 1448هـ لجميع المقررات التسعة من الصف الرابع الابتدائي وحتى تقنية رقمية 3.\n\nتضم المكتبة الآن العروض التقديمية، مذكرات أوراق العمل، نماذج الاختبارات الفترية، وبنوك الأسئلة مرتّبة حسب الوحدات والدروس مع إمكانية المعاينة المباشرة قبل التحميل.",
                'is_published' => true,
                'is_pinned' => true,
                'published_at' => now()->subDays(2),
            ]
        );

        NewsPost::firstOrCreate(
            ['slug' => 'professional-license-new-units'],
            [
                'news_category_id' => $newsCatLicense->id,
                'user_id' => $admin->id,
                'title' => 'إضافة دروس وتدريبات جديدة لدورة الرخصة المهنية',
                'excerpt' => 'شروحات مركّزة وأسئلة محاكية لاختبار الرخصة المهنية في الشبكات، الخوارزميات، والأمن السيبراني.',
                'body' => "أضفنا مجموعة جديدة من الدروس والاختبارات التفاعلية داخل دورة الرخصة المهنية لتخصص الحاسب الآلي، مع شرح فوري لكل إجابة وتتبع تلقائي لنسبة إنجازك في الدورة.",
                'is_published' => true,
                'is_pinned' => false,
                'published_at' => now()->subDay(),
            ]
        );

        NewsPost::firstOrCreate(
            ['slug' => 'teacher-tools-suite-update'],
            [
                'news_category_id' => $newsCatPlatform->id,
                'user_id' => $owner->id,
                'title' => 'تحديث أدوات المعلم: ملف الإنجاز والسيرة الذاتية والشهادات',
                'excerpt' => 'يمكنك الآن إنشاء ملف الإنجاز الإلكتروني والتقارير المدرسية وشهادات الشكر وتصديرها بصيغة PDF مباشرة.',
                'body' => "أصبحت كافة خدمات المعلم متاحة من مكان واحد داخل لوحة المعلم، وتشمل ملف الإنجاز الإلكتروني، السيرة الذاتية، التقارير المدرسية، شهادات الشكر والتقدير، سجلات المتابعة، وبنك الأسئلة الشخصي.",
                'is_published' => true,
                'is_pinned' => false,
                'published_at' => now()->subHours(6),
            ]
        );

        // 8. Customer Testimonials (آراء العملاء — 4 approved/featured + 1 pending review)
        $testimonialsSpec = [
            [
                'user_id' => $teacher->id,
                'author_name' => 'أ. خالد عبد الله العتيبي',
                'author_role' => 'معلم مهارات رقمية · المرحلة الابتدائية',
                'rating' => 5,
                'body' => 'منصة مرتّبة جدًا ووفّرت عليّ ساعات طويلة كل أسبوع في تجهيز العروض التقديمية وأوراق العمل والاختبارات الفترية.',
                'is_approved' => true,
                'is_featured' => true,
                'position' => 1,
            ],
            [
                'user_id' => $teacher2->id,
                'author_name' => 'أ. نورة محمد القحطاني',
                'author_role' => 'معلمة تقنية رقمية · المرحلة الثانوية',
                'rating' => 5,
                'body' => 'تنظيم المقررات حسب الفصول والمراحل سهل جدًا، وأجمل ميزة هي المعاينة المباشرة وبنك الأسئلة وملف الإنجاز في نفس الحساب.',
                'is_approved' => true,
                'is_featured' => true,
                'position' => 2,
            ],
            [
                'user_id' => null,
                'author_name' => 'أ. فهد سعد الدوسري',
                'author_role' => 'معلم حاسب · المرحلة المتوسطة',
                'rating' => 5,
                'body' => 'الأكواد البرمجية والاختبارات العملية منظّمة بدقة عالية وتوافق المنهج السعودي بالكامل. شكرًا لفريق المنصة.',
                'is_approved' => true,
                'is_featured' => true,
                'position' => 3,
            ],
            [
                'user_id' => null,
                'author_name' => 'أ. سارة علي الشهري',
                'author_role' => 'معلمة مهارات رقمية · جدة',
                'rating' => 4,
                'body' => 'واجهة سهلة وسريعة على الكمبيوتر والجوال، والدعم الفني متجاوب جدًا. أنصح كل معلم حاسب بالاشتراك.',
                'is_approved' => true,
                'is_featured' => false,
                'position' => 4,
            ],
            [
                'user_id' => null,
                'author_name' => 'أ. عبد الرحمن الغامدي',
                'author_role' => 'معلم تقنية رقمية · الرياض',
                'rating' => 5,
                'body' => 'تجربة ممتازة جدًا مع دورة الرخصة المهنية والملفات الجاهزة — بانتظار إضافة المزيد من الاختبارات العملية.',
                'is_approved' => false,
                'is_featured' => false,
                'position' => 5,
            ],
        ];

        foreach ($testimonialsSpec as $rev) {
            Testimonial::firstOrCreate(
                ['author_name' => $rev['author_name'], 'body' => $rev['body']],
                $rev
            );
        }

        // 9. Welcome Announcement + Sample Support Ticket + Visitor Message
        if (DB::table('announcements')->count() === 0) {
            $annId = DB::table('announcements')->insertGetId([
                'title' => 'مرحبًا بك في الفصل الدراسي الأول 1448هـ',
                'body' => 'تم تجهيز جميع مقررات الحاسب والمهارات الرقمية للفصل الدراسي الأول مع العروض وأوراق العمل والاختبارات. نتمنى لكم فصلًا دراسيًا موفقًا!',
                'author_id' => $owner->id,
                'created_at' => now(),
            ]);
            foreach ([$teacher->id, $teacher2->id] as $tid) {
                DB::table('announcement_recipients')->insertOrIgnore([
                    'announcement_id' => $annId,
                    'user_id' => $tid,
                ]);
            }
        }

        if (DB::table('support_tickets')->count() === 0) {
            $ticketId = DB::table('support_tickets')->insertGetId([
                'teacher_id' => $teacher->id,
                'subject' => 'استفسار حول ترقية الباقة إلى الباقة الشاملة',
                'category' => 'billing',
                'priority' => 'normal',
                'status' => 'open',
                'created_at' => now()->subHours(3),
                'updated_at' => now()->subHours(3),
            ]);
            $msgId = DB::table('support_messages')->insertGetId([
                'ticket_id' => $ticketId,
                'author_id' => $teacher->id,
                'from_staff' => false,
                'kind' => 'message',
                'body' => 'السلام عليكم، أرغب بمعرفة طريقة الترقية من باقة المرحلة الابتدائية إلى الباقة الشاملة وهل يشمل كود الخصم SAUDI20؟',
                'created_at' => now()->subHours(3),
            ]);
            DB::table('support_tickets')->where('id', $ticketId)->update(['last_message_id' => $msgId]);
        }

        if (DB::table('visitor_messages')->count() === 0) {
            DB::table('visitor_messages')->insert([
                'name' => 'أ. سلطان المالكي',
                'email' => 'sultan@example.com',
                'body' => 'السلام عليكم، هل تشمل الباقة الشاملة مقررات تقنية رقمية 1 و 2 و 3 للفصل الأول؟',
                'created_at' => now()->subHours(2),
            ]);
        }

        // 10. Save Sample Contact Info & Free Samples in SiteOptions
        SiteOptions::update([
            'name' => 'معلم الحاسب',
            'email' => 'support@moallem-hasib.sa',
            'phone' => '0550001448',
            'whatsapp' => '+966550001448',
            'samples' => $freeSampleIds,
        ]);
    }
}
