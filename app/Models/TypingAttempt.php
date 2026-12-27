<?php

namespace App\Models;

use App\Support\General\UtcDateTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['typing_participant_id', 'passage_index', 'status', 'position', 'keystrokes', 'elapsed_ms', 'starts_at', 'finished_at'])]
class TypingAttempt extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'active', 'position' => 0, 'keystrokes' => 0, 'passage_index' => 0];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    public function participant(): BelongsTo
    {
        return $this->belongsTo(TypingParticipant::class, 'typing_participant_id');
    }

    protected function casts(): array
    {
        return ['passage_index' => 'integer', 'position' => 'integer', 'keystrokes' => 'integer', 'elapsed_ms' => 'integer', 'starts_at' => UtcDateTime::class, 'finished_at' => UtcDateTime::class];
    }
}
