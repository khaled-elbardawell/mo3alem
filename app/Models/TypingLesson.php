<?php

namespace App\Models;

use Database\Factories\TypingLessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['public_key', 'language', 'title', 'subtitle', 'level', 'goal_wpm', 'sort_order', 'is_active'])]
class TypingLesson extends Model
{
    /** @use HasFactory<TypingLessonFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'sort_order' => 0,
        'is_active' => true,
    ];

    /** @return HasMany<TypingLessonPassage, $this> */
    public function passages(): HasMany
    {
        return $this->hasMany(TypingLessonPassage::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** @return array{id: string, title: string, subtitle: string, level: string, goalWpm: int, passages: array<int, array{id: string, title: string|null, text: string, version: int}>} */
    public function toToolConfig(): array
    {
        return [
            'id' => $this->public_key,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'level' => $this->level,
            'goalWpm' => $this->goal_wpm,
            'passages' => $this->passages->map->toToolConfig()->all(),
        ];
    }

    protected function casts(): array
    {
        return [
            'goal_wpm' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
