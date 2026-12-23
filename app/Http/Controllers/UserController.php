<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Role;
use App\Services\DeviceManager;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['q' => 'nullable|string|max:100', 'role' => ['nullable', Rule::enum(Role::class)], 'status' => 'nullable|in:active,inactive']);
        $query = User::query();
        if (! $request->user()->can('owner')) {
            $query->where('role', Role::Teacher);
        }
        if ($request->filled('q')) {
            $term = '%'.$request->input('q').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }
        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        return view('users.index', ['users' => $query->latest('id')->paginate(12)->withQueryString()]);
    }

    public function create(): View
    {
        return view('users.form', ['member' => new User]);
    }

    public function edit(Request $request, User $user): View
    {
        abort_if($user->role === Role::Owner || ($request->user()->role !== Role::Owner && $user->role !== Role::Teacher), 403);

        return view('users.form', ['member' => $user]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        return $this->save($request, new User);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        return $this->save($request, $user);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if(
            $user->role === Role::Owner
            || $user->is($request->user())
            || ($request->user()->role !== Role::Owner && $user->role !== Role::Teacher),
            403
        );

        try {
            DB::transaction(function () use ($user): void {
                app(DeviceManager::class)->revoke($user);
                DB::table('account_events')->where('user_id', $user->id)->delete();
                $user->delete();
            });
        } catch (QueryException $exception) {
            if (! in_array($exception->errorInfo[1] ?? null, [1451, 19, 1811, 787], true)) {
                throw $exception;
            }

            return back()->withErrors(['user' => 'تعذّر حذف الحساب لوجود فواتير أو تذاكر دعم مرتبطة به. يمكنك إيقاف الحساب بدلًا من حذفه.']);
        }

        return to_route('users.index')->with('success', 'تم حذف الحساب بنجاح.');
    }

    private function save(UserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($user, $request): void {
            $data = $request->validated();
            $new = ! $user->exists;
            $user->fill($request->safe()->only(['name', 'email', 'phone']));
            $user->role = Role::from($data['role']);
            $user->is_active = $request->boolean('is_active');
            if ($request->filled('password')) {
                $user->password = $data['password'];
            }
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $changes = [];
            foreach (['name' => 'الاسم', 'email' => 'البريد', 'phone' => 'رقم الهاتف', 'role' => 'الدور', 'is_active' => 'الحالة', 'password' => 'كلمة المرور'] as $key => $label) {
                if ($user->isDirty($key)) {
                    $changes[] = $label;
                }
            }
            if (! $changes) {
                return;
            }
            if (! $new && $user->isDirty(['is_active', 'password', 'role', 'email'])) {
                $user->setRememberToken(Str::random(60));
                app(DeviceManager::class)->revoke($user);
            }
            $user->save();
            DB::table('account_events')->insert(['actor_id' => $request->user()->id, 'user_id' => $user->id, 'action' => $new ? 'إنشاء حساب' : 'تعديل '.implode('، ', $changes)]);
        });

        return to_route('users.index')->with('success', 'تم حفظ الحساب بنجاح.');
    }
}
