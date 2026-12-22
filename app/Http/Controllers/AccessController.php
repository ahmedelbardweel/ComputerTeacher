<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\PhoneNumber;
use App\Role;
use App\Services\DeviceManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccessController extends Controller
{
    public function __construct(private DeviceManager $devices) {}

    public function home(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return to_route($request->user()->can('admin') ? 'admin' : 'teacher');
        }

        $installed = User::where('role', Role::Owner)->exists();

        return view('access', [
            'mode' => 'login',
            'registrationOpen' => $installed,
            'setupAvailable' => ! $installed && (Storage::disk('local')->exists('owner-code.txt') || filled(config('app.owner_setup_code'))),
        ]);
    }

    public function registration(): View
    {
        abort_unless(User::where('role', Role::Owner)->exists(), 404);

        return view('access', ['mode' => 'register']);
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(User::where('role', Role::Owner)->exists(), 404);

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => PhoneNumber::normalize($request->input('phone'))]);
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => ['required', 'string', PhoneNumber::FORMAT],
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);

        $teacher = new User($data);
        $teacher->role = Role::Teacher;
        $teacher->is_active = true;
        try {
            $teacher->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('validation.unique')]);
        }

        Auth::login($teacher);

        return $this->authenticated($request)->with('success', 'تم إنشاء حسابك كمعلم وتسجيل دخولك بنجاح.');
    }

    public function setup(): View
    {
        abort_if(User::exists() || (! Storage::disk('local')->exists('owner-code.txt') && blank(config('app.owner_setup_code'))), 404);

        return view('access', ['mode' => 'setup']);
    }

    public function createOwner(Request $request): RedirectResponse
    {
        return Cache::lock('create-first-owner', 30)->block(5, function () use ($request): RedirectResponse {
            abort_if(User::exists(), 404);
            $disk = Storage::disk('local');
            $fileSecret = trim((string) $disk->get('owner-code.txt'));
            $envSecret = trim((string) config('app.owner_setup_code'));
            abort_unless($fileSecret !== '' || $envSecret !== '', 404);
            $input = trim((string) $request->string('current_password'));
            $matches = ($fileSecret !== '' && hash_equals($fileSecret, $input))
                || ($envSecret !== '' && hash_equals($envSecret, $input));
            if (! $matches) {
                return back()->withErrors(['current_password' => 'رمز الإعداد غير صحيح. تأكد من كتابته بشكل مطابق لـ OWNER_SETUP_CODE.']);
            }
            $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|string|email|max:255', 'password' => 'required|string|min:12|max:72|confirmed']);
            $user = new User($data);
            $user->email = Str::lower($data['email']);
            $user->role = Role::Owner;
            $user->is_active = true;
            $user->save();
            $disk->delete('owner-code.txt');
            Auth::login($user);

            return $this->authenticated($request);
        });
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|string|email|max:255', 'password' => 'required|string|max:255']);
        $data['email'] = Str::lower($data['email']);
        $key = 'login:'.hash('sha256', $data['email'].'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'محاولات كثيرة. أعد المحاولة بعد '.RateLimiter::availableIn($key).' ثانية.']);
        }
        if (! Auth::attempt([...$data, 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            if ($user = User::where('email', $data['email'])->first()) {
                $this->devices->record($request, $user, 'failed');
            }

            return back()->withInput($request->only('email'))->withErrors(['email' => 'تعذر الدخول. تحقق من بياناتك أو تواصل مع الإدارة.']);
        }
        RateLimiter::clear($key);

        return $this->authenticated($request);
    }

    private function authenticated(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();
        $this->devices->register($request, $request->routeIs('login.submit') && $request->boolean('remember'));
        $this->devices->record($request, $request->user(), 'success');
        $intended = $request->session()->get('url.intended');
        if (is_string($intended) && str_starts_with($intended, url('/email/verify').'/')) {
            return redirect()->intended();
        }

        return to_route($request->user()->can('admin') ? 'admin' : 'teacher');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|string|current_password', 'password' => 'required|string|min:12|max:72|confirmed|different:current_password']);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $this->devices->revoke($request->user(), $this->devices->current($request));
        $request->session()->regenerate();

        return back()->with('success', 'تم تغيير كلمة المرور.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->devices->forget($request);
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
