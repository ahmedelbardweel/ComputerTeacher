<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['suspended_at' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereNull('suspended_at')->where('starts_on', '<=', today()->toDateString())->where('ends_on', '>=', today()->toDateString());
    }

    public function state(): string
    {
        if ($this->ends_on < today()->toDateString()) {
            return 'منتهٍ';
        }

        return $this->suspended_at ? 'موقوف' : ($this->starts_on > today()->toDateString() ? 'مجدول' : 'نشط');
    }
}
