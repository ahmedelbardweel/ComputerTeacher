<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'description', 'amount', 'days', 'is_active'])]
class Plan extends Model
{
    use HasFactory;

    public function offerings(): BelongsToMany
    {
        return $this->belongsToMany(CourseOffering::class, 'plan_offerings');
    }

    public function available(): bool
    {
        return $this->is_active && $this->offerings->isNotEmpty() &&
            $this->offerings->every(fn (CourseOffering $item) => $item->available());
    }

    public function validUntil(): string
    {
        return min(today()->addDays($this->days - 1)->toDateString(), $this->offerings->min('term.ends_on'));
    }

    public function price(): string
    {
        return number_format($this->amount / 100, 2, '.', '');
    }
}
