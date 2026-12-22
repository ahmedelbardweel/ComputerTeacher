<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    use HasFactory;

    public const STATUSES = ['pending' => 'بانتظار الدفع', 'paid' => 'مدفوعة', 'expired' => 'انتهت مهلة الدفع', 'canceled' => 'ملغاة', 'refunded' => 'مستردة'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'pay_before' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function offerings(): BelongsToMany
    {
        return $this->belongsToMany(CourseOffering::class, 'invoice_offerings')->withPivot('label');
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function price(): string
    {
        return number_format($this->amount / 100, 2);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status];
    }
}
