<?php

namespace App\Http\Controllers;

use App\Models\CourseFile;
use App\Models\User;
use App\Role;
use App\Services\SiteOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlatformController extends Controller
{
    public function settings(): View
    {
        $site = SiteOptions::get();

        return view('admin-settings', [
            'site' => $site,
            'landing' => SiteOptions::landing($site),
            'files' => CourseFile::visibleToTeachers()->where('is_free', true)->with('course')->orderBy('name')->get(),
        ]);
    }

    public function landing(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero_title' => ['required', 'string', 'max:120'],
            'hero_subtitle' => ['required', 'string', 'max:500'],
            'hero_cta' => ['required', 'string', 'max:60'],
            'hero_show_stats' => ['nullable', 'boolean'],

            'show_plans' => ['nullable', 'boolean'],
            'plans_title' => ['required', 'string', 'max:120'],
            'plans_subtitle' => ['nullable', 'string', 'max:300'],

            'show_services' => ['nullable', 'boolean'],
            'services_title' => ['required', 'string', 'max:120'],
            'services_subtitle' => ['nullable', 'string', 'max:300'],

            'show_about' => ['nullable', 'boolean'],
            'about_title' => ['required', 'string', 'max:120'],
            'about_p1' => ['nullable', 'string', 'max:1200'],
            'about_p2' => ['nullable', 'string', 'max:1200'],
            'about_vision_title' => ['nullable', 'string', 'max:80'],
            'about_vision_body' => ['nullable', 'string', 'max:300'],
            'about_mission_title' => ['nullable', 'string', 'max:80'],
            'about_mission_body' => ['nullable', 'string', 'max:300'],
            'about_quality_title' => ['nullable', 'string', 'max:80'],
            'about_quality_body' => ['nullable', 'string', 'max:300'],
            'about_support_title' => ['nullable', 'string', 'max:80'],
            'about_support_body' => ['nullable', 'string', 'max:300'],

            'show_news' => ['nullable', 'boolean'],
            'news_title' => ['required', 'string', 'max:120'],
            'news_subtitle' => ['nullable', 'string', 'max:300'],

            'show_reviews' => ['nullable', 'boolean'],
            'reviews_title' => ['required', 'string', 'max:120'],
            'reviews_subtitle' => ['nullable', 'string', 'max:300'],

            'show_faq' => ['nullable', 'boolean'],
            'faq_title' => ['required', 'string', 'max:120'],
            'faq_subtitle' => ['nullable', 'string', 'max:300'],
            'faq_q' => ['nullable', 'array', 'max:15'],
            'faq_q.*' => ['nullable', 'string', 'max:250'],
            'faq_a' => ['nullable', 'array', 'max:15'],
            'faq_a.*' => ['nullable', 'string', 'max:1200'],

            'show_contact' => ['nullable', 'boolean'],
            'contact_title' => ['required', 'string', 'max:120'],
            'contact_subtitle' => ['nullable', 'string', 'max:300'],

            'footer_description' => ['nullable', 'string', 'max:400'],
            'footer_tagline' => ['nullable', 'string', 'max:120'],
        ]);

        $faqItems = [];
        $questions = $data['faq_q'] ?? [];
        $answers = $data['faq_a'] ?? [];
        foreach ($questions as $index => $q) {
            $qText = trim((string) $q);
            $aText = trim((string) ($answers[$index] ?? ''));
            if ($qText !== '' && $aText !== '') {
                $faqItems[] = ['q' => $qText, 'a' => $aText];
            }
        }

        $landing = [
            'hero_title' => trim($data['hero_title']),
            'hero_subtitle' => trim($data['hero_subtitle']),
            'hero_cta' => trim($data['hero_cta']),
            'hero_show_stats' => $request->boolean('hero_show_stats'),

            'show_plans' => $request->boolean('show_plans'),
            'plans_title' => trim($data['plans_title']),
            'plans_subtitle' => trim((string) ($data['plans_subtitle'] ?? '')),

            'show_services' => $request->boolean('show_services'),
            'services_title' => trim($data['services_title']),
            'services_subtitle' => trim((string) ($data['services_subtitle'] ?? '')),

            'show_about' => $request->boolean('show_about'),
            'about_title' => trim($data['about_title']),
            'about_p1' => trim((string) ($data['about_p1'] ?? '')),
            'about_p2' => trim((string) ($data['about_p2'] ?? '')),
            'about_vision_title' => trim((string) ($data['about_vision_title'] ?? '')),
            'about_vision_body' => trim((string) ($data['about_vision_body'] ?? '')),
            'about_mission_title' => trim((string) ($data['about_mission_title'] ?? '')),
            'about_mission_body' => trim((string) ($data['about_mission_body'] ?? '')),
            'about_quality_title' => trim((string) ($data['about_quality_title'] ?? '')),
            'about_quality_body' => trim((string) ($data['about_quality_body'] ?? '')),
            'about_support_title' => trim((string) ($data['about_support_title'] ?? '')),
            'about_support_body' => trim((string) ($data['about_support_body'] ?? '')),

            'show_news' => $request->boolean('show_news'),
            'news_title' => trim($data['news_title']),
            'news_subtitle' => trim((string) ($data['news_subtitle'] ?? '')),

            'show_reviews' => $request->boolean('show_reviews'),
            'reviews_title' => trim($data['reviews_title']),
            'reviews_subtitle' => trim((string) ($data['reviews_subtitle'] ?? '')),

            'show_faq' => $request->boolean('show_faq'),
            'faq_title' => trim($data['faq_title']),
            'faq_subtitle' => trim((string) ($data['faq_subtitle'] ?? '')),
            'faq_items' => $faqItems,

            'show_contact' => $request->boolean('show_contact'),
            'contact_title' => trim($data['contact_title']),
            'contact_subtitle' => trim((string) ($data['contact_subtitle'] ?? '')),

            'footer_description' => trim((string) ($data['footer_description'] ?? '')),
            'footer_tagline' => trim((string) ($data['footer_tagline'] ?? '')),
        ];

        SiteOptions::update(['landing' => $landing]);

        return back()->with('success', 'تم حفظ إعدادات أقسام ونصوص الصفحة الرئيسية بنجاح.');
    }

    public function save(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'name' => 'required|string|max:60', 'email' => 'nullable|email|max:180', 'phone' => 'nullable|string|max:30',
            'whatsapp' => ['nullable', 'string', 'regex:/^\+?[1-9][0-9]{7,14}$/D'], 'greeting' => 'nullable|string|max:300',
            'accent' => ['required', 'regex:/^#[a-f0-9]{6}$/iD'], 'deep' => ['required', 'regex:/^#[a-f0-9]{6}$/iD'],
            'logo' => 'nullable|image|mimes:jpg,png,webp|max:2048|dimensions:max_width=2400,max_height=2400',
            'samples' => 'sometimes|array|list|max:40', 'samples.*' => 'integer|distinct',
        ], ['whatsapp.regex' => 'اكتب رقم واتساب الدولي مع رمز الدولة دون مسافات.', 'logo.*' => 'اختر صورة PNG أو JPG أو WEBP حتى 2 ميجابايت.']);
        $ids = array_map('intval', $values['samples'] ?? []);
        if (CourseFile::visibleToTeachers()->where('is_free', true)->whereKey($ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['samples' => 'اختر عينات مجانية منشورة فقط.']);
        }
        $values['samples'] = $ids;
        $old = SiteOptions::get()['logo'];
        unset($values['logo']);
        if ($request->hasFile('logo')) {
            $values['logo'] = $request->file('logo')->store('branding', 'local');
            abort_unless($values['logo'], 500);
        } elseif ($request->boolean('remove_logo')) {
            $values['logo'] = null;
        }
        SiteOptions::update($values);
        if ($old && array_key_exists('logo', $values) && $old !== $values['logo']) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('success', 'تم حفظ إعدادات الموقع والعينات.');
    }

    public function logo(): StreamedResponse
    {
        $path = SiteOptions::get()['logo'];
        abort_unless($path && str_starts_with($path, 'branding/') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-cache']);
    }

    public function policy(Request $request, string $page): RedirectResponse
    {
        $data = $request->validate(['text' => 'nullable|string|max:30000', 'action' => 'required|in:draft,publish,withdraw']);
        $site = SiteOptions::get();
        $drafts = $site['drafts'];
        $published = $site['published'];
        $drafts[$page] = $data['text'] ?? '';
        if ($data['action'] === 'publish') {
            $request->validate(['text' => 'required|string']);
            $published[$page] = $drafts[$page];
        } elseif ($data['action'] === 'withdraw') {
            unset($published[$page]);
        }
        SiteOptions::update(compact('drafts', 'published'));

        return back()->with('success', match ($data['action']) {
            'publish' => 'تم اعتماد النص ونشره.','withdraw' => 'تم سحب النص من واجهة الزوار.',default => 'حُفظت المسودة دون تغيير النسخة المنشورة.'
        });
    }

    public function maintenance(Request $request): RedirectResponse
    {
        $request->validate(['maintenance' => 'required|boolean', 'message' => 'required|string|max:300']);
        SiteOptions::update(['maintenance' => $request->boolean('maintenance'), 'message' => $request->input('message')]);

        return back()->with('success', $request->boolean('maintenance') ? 'تم تشغيل وضع الصيانة.' : 'الموقع متاح الآن.');
    }

    public function roles(Request $request): View
    {
        $admins = $request->user()->can('owner') ? User::where('role', Role::Admin)->orderBy('name')->get() : collect();

        return view('roles', compact('admins'));
    }

    public function permissions(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === Role::Admin, 403);
        $data = $request->validate(['permissions' => 'sometimes|array|list', 'permissions.*' => ['string', 'distinct', Rule::in(array_keys(Role::CUSTOM))]]);
        DB::transaction(function () use ($user, $data, $request): void {
            $user->staff_permissions = $data['permissions'] ?? [];
            $user->save();
            DB::table('account_events')->insert(['actor_id' => $request->user()->id, 'user_id' => $user->id, 'action' => 'تحديث صلاحيات الأدمن']);
        });

        return back()->with('success', 'حُفظت صلاحيات '.$user->name.'.');
    }

    public function announcements(Request $request): View
    {
        $teachers = User::where('role', Role::Teacher)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);
        $history = DB::table('announcements as a')->select('a.*')->selectSub(DB::table('announcement_recipients')->selectRaw('count(*)')->whereColumn('announcement_id', 'a.id'), 'recipients')->latest('a.id')->paginate(12);
        $site = SiteOptions::get();
        $selectedTeacher = $request->integer('teacher') ?: null;

        return view('announcements', compact('teachers', 'history', 'site', 'selectedTeacher'));
    }

    public function notice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'banner_enabled' => 'nullable|boolean',
            'banner_text' => 'nullable|string|max:240',
            'banner_url' => 'nullable|url|max:300',
            'popup_enabled' => 'nullable|boolean',
            'popup_title' => 'nullable|string|max:120',
            'popup_body' => 'nullable|string|max:1200',
        ]);

        SiteOptions::update([
            'banner_enabled' => $request->boolean('banner_enabled'),
            'banner_text' => trim((string) ($data['banner_text'] ?? '')),
            'banner_url' => trim((string) ($data['banner_url'] ?? '')),
            'popup_enabled' => $request->boolean('popup_enabled'),
            'popup_title' => trim((string) ($data['popup_title'] ?? '')),
            'popup_body' => trim((string) ($data['popup_body'] ?? '')),
        ]);

        return to_route('announcements.index')->with('success', 'تم حفظ إعدادات شريط الإعلان والرسالة المنبثقة.');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => 'required|string|max:120', 'body' => 'required|string|max:2500', 'audience' => 'required|in:all,selected',
            'teachers' => 'exclude_unless:audience,selected|required|array|list|max:500', 'teachers.*' => 'integer|distinct'], ['teachers.required' => 'اختر معلمًا واحدًا على الأقل.']);
        $recipients = DB::table('users')->where('role', Role::Teacher->value)->where('is_active', true);
        if ($data['audience'] === 'selected') {
            $recipients->whereIn('id', $data['teachers']);
        }
        $count = $recipients->count();
        if (! $count || ($data['audience'] === 'selected' && count($data['teachers']) !== $count)) {
            throw ValidationException::withMessages(['teachers' => 'تحقق من اختيار حسابات معلمين نشطة.']);
        }
        DB::transaction(function () use ($request, $data, $recipients): void {
            $id = DB::table('announcements')->insertGetId(['title' => $data['title'], 'body' => $data['body'], 'author_id' => $request->user()->id, 'created_at' => now()]);
            DB::table('announcement_recipients')->insertUsing(['announcement_id', 'user_id'], $recipients->selectRaw('? as announcement_id, id', [$id]));
        });

        return to_route('announcements.index')->with('success', 'تم إرسال الإشعار داخل المنصة إلى '.$count.' من المعلمين.');
    }

    public function inbox(): View
    {
        return view('announcements', ['messages' => DB::table('visitor_messages')->orderByRaw('CASE WHEN handled_at IS NULL THEN 0 ELSE 1 END')->latest('id')->paginate(12)]);
    }

    public function handled(int $message): RedirectResponse
    {
        DB::table('visitor_messages')->where('id',$message)->update(['handled_at' => now()]);

        return back()->with('success','تم وضع علامة تمت المعالجة.');
    }
}
