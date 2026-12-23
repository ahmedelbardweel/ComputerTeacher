<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentTemplates
{
    public const KINDS = ['cv', 'certificate', 'report', 'portfolio'];

    public const LAYOUTS = DocumentCatalog::TEMPLATES + ['framed' => 'إطار ملوّن'];

    public const FONTS = ['Tahoma' => 'تاهوما', 'Arial' => 'أريال', 'Times New Roman' => 'تايمز'];

    public const AUDIENCES = ['everyone' => 'كل من لديه الخدمة', 'subscribers' => 'المشتركون فقط', 'plans' => 'باقات محددة'];

    public const DESIGN_FIELDS = ['code', 'name', 'layout', 'accent', 'decoration', 'font', 'heading', 'footer'];

    public static function original(string $layout): array
    {
        return ['code' => $layout, 'name' => DocumentCatalog::TEMPLATES[$layout], 'layout' => $layout,
            'accent' => ['modern' => '#006C35', 'classic' => '#23466a', 'simple' => '#25302e'][$layout],
            'decoration' => '#ae8539', 'font' => 'Tahoma', 'heading' => null, 'footer' => null];
    }

    public static function design(object $row): array
    {
        return Arr::only((array) $row, self::DESIGN_FIELDS);
    }

    public function catalog(?string $kind = null, bool $publishedOnly = false): Collection
    {
        $templates = DB::table('document_templates')->when($kind, fn ($q) => $q->where('kind', $kind))
            ->when($publishedOnly, fn ($q) => $q->where('enabled', true))->orderBy('id')->get();
        $links = DB::table('document_template_plans')->whereIn('template_id', $templates->pluck('id'))->get()->groupBy('template_id');
        foreach ($templates as $item) {
            $item->plans = $links->get($item->id, collect())->pluck('plan_id')->all();
        }

        return $templates;
    }

    public static function eligible(object $row, array $planIds): bool
    {
        return match ($row->audience) {
            'everyone' => true,
            'subscribers' => count($planIds) > 0,
            'plans' => count(array_intersect($row->plans, $planIds)) > 0,
            default => false,
        };
    }

    public function choices(string $kind, User $user, ?object $doc = null): Collection
    {
        if (! in_array($kind, self::KINDS, true)) {
            return collect(DocumentCatalog::TEMPLATES)->map(fn (string $name, string $key): array => self::original($key));
        }
        $templates = $this->catalog($kind, true);
        $planIds = $templates->contains(fn (object $row): bool => $row->audience !== 'everyone')
            ? TeacherServices::activePlans($user)->all() : [];
        $choices = $templates->filter(fn (object $row): bool => self::eligible($row, $planIds))->mapWithKeys(fn (object $row): array => [$row->code => self::design($row)]);

        if ($doc) {
            $original = $doc->data['design'] ?? self::original($doc->template);
            $current = $choices->get($original['code']);
            if ($current && $current != $original) {
                $choices->prepend($original, 'saved');
            }
        }

        return $choices;
    }

    public function resolve(string $kind, User $user, string $code, ?object $doc): array
    {
        $design = $this->choices($kind, $user, $doc)->get($code);
        if (! $design) {
            throw ValidationException::withMessages(['template' => 'القالب غير متاح لهذا المستند أو الاشتراك. اختر قالبًا متاحًا.']);
        }

        return $design;
    }

    public function sample(string $kind, array $design): string
    {
        $values = [
            'teacher' => 'نورة عبدالله', 'job' => 'معلمة الحاسب الآلي', 'school' => 'مدرسة الأفق',
            'city' => 'الرياض', 'email' => 'teacher@example.com', 'date' => today()->toDateString(),
            'specialty' => 'علوم الحاسب', 'year' => '١٤٤٨ هـ', 'intro' => 'معلمة تهتم بتنمية التفكير الإبداعي وتوظيف التقنية في التعليم.',
            'education' => 'بكالوريوس علوم الحاسب', 'experience' => 'تدريس مهارات البرمجة والتصميم الرقمي.',
            'skills' => 'التعلم التعاوني وإدارة المشاريع', 'work' => 'تنظيم معرض المشاريع الرقمية وإشراف الطالبات على أركانه.',
            'goals' => 'تعزيز التعاون ومهارات التفكير المنطقي.', 'execution' => 'نفّذت الطالبات نشاطًا عمليًا ضمن فرق صغيرة.',
            'results' => 'قدّمت كل مجموعة مشروعها أمام الصف.', 'place' => 'معمل الحاسب', 'count' => 24,
            'reason' => 'تقديرًا لإبداعك ومشاركتك المتميزة في معرض المشاريع الرقمية.',
            'position' => 'مديرة المدرسة', 'signer' => 'سارة محمد',
        ];

        return view('tools.paper', [
            'doc' => (object) ['title' => $kind === 'report' ? 'معرض المشاريع الرقمية' : DocumentCatalog::TYPES[$kind][3], 'template' => $design['layout']],
            'data' => ['names' => ['ريم أحمد'], 'design' => $design], 'values' => $values, 'accent' => $design['accent'],
            'fields' => DocumentCatalog::fields($kind), 'kind' => $kind, 'evidence' => collect(), 'answerKey' => false,
        ])->render();
    }
}
