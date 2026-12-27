<?php

namespace Database\Factories;

use App\Models\TypingAttempt;
use App\Models\TypingParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TypingAttempt> */
class TypingAttemptFactory extends Factory
{
    public function definition(): array
    {
        return ['typing_participant_id' => TypingParticipant::factory(), 'passage_index' => 0, 'starts_at' => now()];
    }
}
