<?php

namespace App\Models;

use Database\Factories\ContentCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'position', 'is_active'])]
class ContentCategory extends Model
{
    /** @use HasFactory<ContentCategoryFactory> */
    use HasFactory;

    #[Scope]
    protected function orderedFor(Builder $query, User $user, bool $includeHidden = false): void
    {
        $query->select('content_categories.*', 'pref.pinned', 'pref.hidden')
            ->leftJoin('teacher_category_preferences as pref', fn ($join) => $join->on('pref.content_category_id', '=', 'content_categories.id')->where('pref.user_id', $user->id))
            ->unless($includeHidden, fn ($categories) => $categories->where(fn ($q) => $q->whereNull('pref.hidden')->orWhere('pref.hidden', false)))
            ->orderByRaw('COALESCE(pref.pinned, 0) DESC')
            ->orderByRaw('CASE WHEN pref.position IS NULL THEN 1 ELSE 0 END')
            ->orderBy('pref.position')->orderBy('content_categories.position')->orderBy('content_categories.id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(CourseFile::class);
    }
}
