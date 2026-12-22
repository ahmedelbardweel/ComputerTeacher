<?php

namespace App\Providers;

use App\Models\Invoice;
use App\Models\User;
use App\Role;
use App\Services\BrevoMailer;
use App\Services\SupportTickets;
use App\Services\TeacherNotifications;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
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
            if ($user?->can('teacher')) {
                $view->with('unreadNotices', app(TeacherNotifications::class)->unread($user));
            } elseif ($user?->can('admin')) {
                $view->with('unreadNotices', app(SupportTickets::class)->unread($user)->distinct()->count('m.ticket_id'));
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
            Gate::define($ability, fn (User $user): bool => $user->is_active && $user->role->allows($ability));
        }
    }
}
