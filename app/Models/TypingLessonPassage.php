<?php

namespace App\Models;

use Database\Factories\TypingLessonPassageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['typing_lesson_id', 'public_key', 'title', 'content', 'sort_order', 'content_version', 'is_active'])]
class TypingLessonPassage extends Model
{
    /** @use HasFactory<TypingLessonPassageFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'sort_order' => 0,
        'content_version' => 1,
        'is_active' => true,
    ];

    /** @return BelongsTo<TypingLesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(TypingLesson::class, 'typing_lesson_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** @return array{id: string, title: string|null, text: string, version: int} */
    public function toToolConfig(): array
    {
        return [
            'id' => $this->public_key,
            'title' => $this->title,
            'text' => $this->content,
            'version' => $this->content_version,
        ];
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'content_version' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
