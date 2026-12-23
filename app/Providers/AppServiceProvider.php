<?php

namespace App\Providers;

use App\Models\Invoice;
use App\Models\Term;
use App\Models\User;
use App\Role;
use App\Services\BrevoMailer;
use App\Services\SupportTickets;
use App\Services\TeacherNotifications;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        View::composer('components.platform', function (\Illuminate\View\View $view): void {
            $user = auth()->user();
            $useCache = ! app()->runningUnitTests();
            if ($user?->can('teacher')) {
                $onlyActivated = request()->routeIs('teacher.courses') && request()->boolean('activated');
                $buildSidebar = function () use ($user, $onlyActivated): array {
                    $activatedIds = $onlyActivated ? $user->activeCourseAccess()->keys()->all() : null;

                    return Term::visibleToTeachers()
                        ->with([
                            'academicYear',
                            'courses' => function ($query) use ($user, $onlyActivated, $activatedIds): void {
                                $query->visibleToTeachers()
                                    ->personalized($user)
                                    ->when($onlyActivated, fn ($q) => $q->whereKey($activatedIds))
                                    ->orderBy('courses.name')
                                    ->orderBy('courses.id');
                            },
                        ])
                        ->orderByDesc('starts_on')
                        ->orderByDesc('id')
                        ->get()
                        ->filter(fn (Term $term) => $term->courses->isNotEmpty())
                        ->map(fn (Term $term): array => [
                            'id' => (int) $term->id,
                            'name' => (string) $term->name,
                            'year' => (string) ($term->academicYear?->name ?? ''),
                            'courses' => $term->courses->map(fn ($c): array => [
                                'id' => (int) $c->id,
                                'name' => (string) $c->name,
                            ])->values()->all(),
                        ])
                        ->values()
                        ->all();
                };

                $sidebarKey = "nav.sidebar.v1.{$user->id}.".($onlyActivated ? '1' : '0');
                $sidebarTerms = $useCache
                    ? Cache::store('file')->remember($sidebarKey, now()->addSeconds(60), $buildSidebar)
                    : $buildSidebar();

                $unreadKey = "nav.unread.v1.{$user->id}";
                $unreadNotices = $useCache
                    ? (int) Cache::store('file')->remember($unreadKey, now()->addSeconds(30), fn (): int => app(TeacherNotifications::class)->unread($user))
                    : app(TeacherNotifications::class)->unread($user);

                $view->with([
                    'unreadNotices' => $unreadNotices,
                    'sidebarTerms' => $sidebarTerms,
                ]);
            } elseif ($user?->can('support')) {
                $unreadKey = "nav.support.unread.v1.{$user->id}";
                $unreadNotices = $useCache
                    ? (int) Cache::store('file')->remember($unreadKey, now()->addSeconds(30), fn (): int => app(SupportTickets::class)->unread($user)->distinct()->count('m.ticket_id'))
                    : app(SupportTickets::class)->unread($user)->distinct()->count('m.ticket_id');
                $view->with('unreadNotices', $unreadNotices);
            }
        });
        Mail::extend('brevo', fn () => app(BrevoMailer::class)->transport());
        ResetPassword::toMailUsing(function (User $user, string $token): MailMessage {
            $url = rtrim(config('app.url'), '/').route('password.reset', ['token' => $token, 'email' => $user->email], false);
            $title = 'إعادة تعيين كلمة المرور';

            return app(BrevoMailer::class)->accountMessage()->subject($title)->view('mail.account', [
                'title' => $title, 'name' => $user->name, 'url' => $url, 'text' => 'اختر كلمة مرور جديدة خلال '.config('auth.passwords.users.expire').' دقيقة.',
            ]);
        });
        VerifyEmail::createUrlUsing(fn (User $user) => rtrim(config('app.url'), '/').URL::temporarySignedRoute(
            'verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())], absolute: false));
        VerifyEmail::toMailUsing(function (User $user, string $url): MailMessage {
            $title = 'تأكيد البريد الإلكتروني';

            return app(BrevoMailer::class)->accountMessage()->subject($title)->view('mail.account', [
                'title' => $title, 'name' => $user->name, 'url' => $url, 'text' => 'أكّد بريدك الإلكتروني من الرابط التالي خلال 60 دقيقة.',
            ]);
        });
        Gate::define('view-invoice', fn (User $user, Invoice $invoice): bool => $user->can('view-finance') || ($user->can('teacher') && $invoice->user_id === $user->id));
        foreach (Role::ABILITIES as $ability) {
            Gate::define($ability, fn (User $user): bool => $user->is_active && $user->role->allows($ability)
                && ($user->role !== Role::Admin || ! isset(Role::CUSTOM[$ability]) || $user->staff_permissions === null || in_array($ability, $user->staff_permissions, true)));
        }
    }
}
