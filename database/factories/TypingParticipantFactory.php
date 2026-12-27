<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\TypingChallenge;
use App\Models\TypingParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TypingParticipant> */
class TypingParticipantFactory extends Factory
{
    public function definition(): array
    {
        return ['typing_challenge_id' => TypingChallenge::factory(),
            'student_id' => fn (array $attributes) => Student::factory()->create(['teacher_id' => TypingChallenge::findOrFail($attributes['typing_challenge_id'])->teacher_id])->id,
            'name_snapshot' => fake()->name(), 'access_code' => 'AB1234'];
    }
}
