<?php

namespace App\Models;

use App\Support\General\UtcDateTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['teacher_id', 'classroom_id', 'title', 'classroom_name', 'public_code', 'access_mode', 'status', 'language', 'passages', 'opens_at', 'closes_at', 'closed_at'])]
class TypingChallenge extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'published', 'access_mode' => 'name'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class)->withTrashed();
    }

    public function participants(): HasMany
    {
        return $this->hasMany(TypingParticipant::class);
    }

    protected function casts(): array
    {
        return ['passages' => 'array', 'opens_at' => UtcDateTime::class, 'closes_at' => UtcDateTime::class, 'closed_at' => UtcDateTime::class];
    }
}
