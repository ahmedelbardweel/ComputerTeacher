<?php

namespace App\Models;

use App\Role;
use App\Services\PaymentGateways;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Password;

#[Fillable(['name', 'email', 'phone', 'password', 'region', 'school', 'education_department'])]
#[Hidden(['password', 'remember_token', 'phone_code_hash'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->isDirty(['password', 'email'])) {
                Password::deleteToken($user);
            }
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
                $previous = new self(['email' => $user->getOriginal('email')]);
                Password::deleteToken($previous);
            }
            if ($user->isDirty(['phone', 'password'])) {
                $user->clearPhoneCode();
            }
            if ($user->isDirty('phone')) {
                $user->phone_verified_at = null;
            }
        });
    }

    public function clearPhoneCode(): void
    {
        $this->phone_code_hash = null;
        $this->phone_code_expires_at = null;
        $this->phone_code_attempts = 0;
    }

    public function accessMode(): string
    {
        return app()->isProduction() ? 'live' : app(PaymentGateways::class)->mode();
    }

    public function offerings(): BelongsToMany
    {
        return $this->belongsToMany(CourseOffering::class, 'teacher_course_access')->withTimestamps();
    }

    /** @return Collection<int, Collection<int, int>> Active term IDs by course. */
    public function activeCourseAccess(bool $manualOnly = false): Collection
    {
        $today = today()->toDateString();
        $mode = $manualOnly ? null : $this->accessMode();

        return CourseOffering::query()->where(function ($query) use ($manualOnly, $today, $mode) {
            $query->whereHas('teachers', fn ($users) => $users->whereKey($this->id));
            if (! $manualOnly) {
                $query->orWhereHas('invoices', fn ($bills) => $bills->where('user_id', $this->id)
                    ->where('status', 'paid')->where('mode', $mode)
                    ->where(fn ($bill) => $bill->whereHas('subscription', fn ($subscriptions) => $subscriptions->current())
                        ->orWhere(fn ($addon) => $addon->where('kind', 'addon')->where('valid_until', '>=', $today)
                            ->whereHas('parent', fn ($parent) => $parent->where('user_id', $this->id)->where('mode', $mode)->where('status', 'paid')->whereHas('subscription', fn ($s) => $s->current())))));
            }
        })->whereHas('term', fn ($query) => $query->visibleToTeachers()
            ->where('starts_on', '<=', $today)->where('ends_on', '>=', $today))
            ->get(['course_id', 'term_id'])->toBase()->mapToGroups(fn (CourseOffering $row) => [$row->course_id => $row->term_id]);
    }

    protected $attributes = [
        'role' => Role::Teacher->value,
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'staff_permissions' => 'array',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'phone_code_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
