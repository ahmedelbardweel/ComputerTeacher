<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SiteOptions
{
    public const POLICIES = ['privacy' => 'سياسة الخصوصية', 'terms' => 'الشروط والأحكام', 'refund' => 'سياسة الاسترجاع'];

    public const LANDING_DEFAULTS = [
        'hero_title' => 'إدارة محتوى المعلمين',
        'hero_subtitle' => 'جميع مقررات الحاسب والمهارات الرقمية، العروض التقديمية، أوراق العمل، الاختبارات، وأدوات المعلم اليومية مرتّبة حسب المراحل والفصول الدراسية في مكان واحد.',
        'hero_cta' => 'إنشاء حساب معلم',
        'hero_show_stats' => true,

        'show_plans' => true,
        'plans_title' => 'الاشتراكات والباقات',
        'plans_subtitle' => 'اختر الباقة المناسبة لمقرراتك وخدماتك — دفعة واحدة وتفعيل فوري بعد الدفع.',

        'show_services' => true,
        'services_title' => 'الخدمات',
        'services_subtitle' => 'مجموعة متكاملة من الأدوات والخدمات المصممة خصيصًا لمعلمي الحاسب وتقنية المعلومات.',

        'show_about' => true,
        'about_title' => 'من نحن',
        'about_p1' => 'منصة تعليمية سعودية متخصصة تهدف إلى تمكين معلمي ومعلمات الحاسب والمهارات الرقمية من الوصول السريع إلى محتوى تعليمي منظّم، محدّث، وجاهز للتطبيق داخل الصف، بالإضافة إلى مجموعة من الأدوات الذكية التي تختصر وقت التحضير والتوثيق اليومي.',
        'about_p2' => 'نحرص على ترتيب كل مقرر حسب المرحلة الدراسية والفصل الدراسي والوحدات والدروس مع تحديثات مستمرة، ودعم فني مباشر يرافق المعلم طوال العام الدراسي.',
        'about_vision_title' => 'رؤيتنا',
        'about_vision_body' => 'أن نكون المرجع الأول والأكثر موثوقية لمعلمي الحاسب وتقنية المعلومات في المملكة.',
        'about_mission_title' => 'رسالتنا',
        'about_mission_body' => 'تقديم محتوى رقمي منظّم وأدوات عملية ترفع جودة التدريس وتوفّر وقت المعلم.',
        'about_quality_title' => 'الجودة والتنظيم',
        'about_quality_body' => 'ملفات مراجَعة ومصنّفة حسب الفصول والمراحل الدراسية بسهولة وصول ومعاينة فورية.',
        'about_support_title' => 'دعم متواصل',
        'about_support_body' => 'تواصل مباشر وتحديثات دورية تواكب مستجدات المناهج واحتياجات المعلمين.',

        'show_news' => true,
        'news_title' => 'أخبار الموقع والتحديثات',
        'news_subtitle' => 'تابع أحدث الإضافات التعليمية وتحديثات المقررات وإعلانات المنصة.',

        'show_reviews' => true,
        'reviews_title' => 'آراء العملاء',
        'reviews_subtitle' => 'تجارب حقيقية ومثبّتة من معلمي الحاسب وتقنية المعلومات المستخدمين للمنصة.',

        'show_faq' => true,
        'faq_title' => 'الأسئلة الشائعة',
        'faq_subtitle' => 'إجابات مباشرة حول الحسابات وإدارة المحتوى وآلية الاشتراك.',
        'faq_items' => [
            ['q' => 'كيف أبدأ استخدام المنصة؟', 'a' => 'أنشئ حساب معلم جديد أو سجّل الدخول للوصول مباشرة إلى لوحة التحكم والمقررات المتاحة لحسابك.'],
            ['q' => 'ما نوع المحتوى المتاح داخل المقررات؟', 'a' => 'تضم المقررات أقسامًا منظّمة تشمل التحضير، العروض التقديمية، أوراق العمل، الاختبارات، الصور، ومقاطع الفيديو التعليمية.'],
            ['q' => 'متى يبدأ الوصول إلى المقررات؟', 'a' => 'يبدأ فور تفعيل الاشتراك بعد تأكيد الدفع مباشرة، ويظهر تاريخ الانتهاء بوضوح في تفاصيل الفاتورة داخل حسابك.'],
            ['q' => 'هل يوجد تجديد تلقائي أو خصم غير متوقع؟', 'a' => 'لا، جميع الباقات تُدفع لمرة واحدة فقط دون تجديد تلقائي، ويمكنك التجديد يدويًا متى أردت من صفحة اشتراكاتي.'],
            ['q' => 'كيف أتواصل مع الدعم الفني؟', 'a' => 'سجّل الدخول وافتح تذكرة دعم فني لإرفاق الملفات ومتابعة الردود، أو استخدم نموذج التواصل المباشر أدناه.'],
        ],

        'show_contact' => true,
        'contact_title' => 'تواصل معنا',
        'contact_subtitle' => 'أرسل استفسارك وسيرد عليك فريق المنصة عبر البريد الإلكتروني أو واتساب.',

        'footer_description' => 'منصة سعودية متكاملة لإدارة مقررات الحاسب والمهارات الرقمية، العروض التقديمية، الاختبارات، وأدوات المعلم اليومية بتنظيم احترافي في مكان واحد.',
        'footer_tagline' => 'منصة معلمي الحاسب وتقنية المعلومات',
    ];

    public const DEFAULTS = ['name' => 'معلم الحاسب', 'accent' => '#006c35', 'deep' => '#004622', 'email' => null, 'phone' => null,
        'whatsapp' => null, 'greeting' => 'مرحبًا، أود الاستفسار عن خدمات المنصة.', 'maintenance' => false,
        'message' => 'نعمل على تحديث المنصة. نرحب بعودتك قريبًا.', 'samples' => [], 'logo' => null, 'drafts' => [], 'published' => [],
        'banner_enabled' => false, 'banner_text' => '', 'banner_url' => '',
        'popup_enabled' => false, 'popup_title' => '', 'popup_body' => '',
        'landing' => []];

    public static function get(): array
    {
        return request()->attributes->get('siteOptions') ?? self::read();
    }

    public static function landing(?array $site = null): array
    {
        $site ??= self::get();
        $saved = is_array($site['landing'] ?? null) ? $site['landing'] : [];

        return array_replace(self::LANDING_DEFAULTS, $saved);
    }

    public static function read(): array
    {
        $load = static function (): array {
            $options = json_decode(DB::table('site_options')->where('id', 1)->value('settings') ?? '{}', true);

            return $options + self::DEFAULTS;
        };

        if (app()->runningUnitTests()) {
            return $load();
        }

        return Cache::store('file')->remember('site_options.v1', 600, $load);
    }

    public static function flushHomepageCache(): void
    {
        if (! app()->runningUnitTests()) {
            Cache::store('file')->forget('visitor.home.v1');
        }
    }

    public static function update(array $values): void
    {
        DB::transaction(function () use ($values): void {
            DB::table('site_options')->where('id', 1)->lockForUpdate()->first();
            $current = json_decode(DB::table('site_options')->where('id', 1)->value('settings') ?? '{}', true) + self::DEFAULTS;
            $data = $values + $current;
            DB::table('site_options')->updateOrInsert(['id' => 1], ['settings' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            request()->attributes->set('siteOptions', $data);
        });

        if (! app()->runningUnitTests()) {
            Cache::store('file')->forget('site_options.v1');
            Cache::store('file')->forget('visitor.home.v1');
        }
    }

    public static function whatsapp(array $site): ?string
    {
        return $site['whatsapp'] ? 'https://wa.me/'.ltrim($site['whatsapp'], '+').'?text='.rawurlencode((string) $site['greeting']) : null;
    }
}
