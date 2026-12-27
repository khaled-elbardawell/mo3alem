<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['typing_challenge_id', 'student_id', 'name_snapshot', 'access_code', 'session_hash'])]
#[Hidden(['access_code', 'session_hash'])]
class TypingParticipant extends Model
{
    use HasFactory;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(TypingChallenge::class, 'typing_challenge_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TypingAttempt::class);
    }

    protected function casts(): array
    {
        return ['access_code' => 'encrypted'];
    }
}
