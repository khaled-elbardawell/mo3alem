<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\TypingChallenge;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<TypingChallenge> */
class TypingChallengeFactory extends Factory
{
    public function definition(): array
    {
        return ['teacher_id' => User::factory(), 'classroom_id' => fn (array $attributes) => Classroom::factory()->create(['teacher_id' => $attributes['teacher_id']])->id,
            'title' => 'تحدّي الطباعة', 'classroom_name' => 'الصف الخامس', 'public_code' => Str::upper(Str::random(8)),
            'access_mode' => 'name', 'status' => 'published', 'language' => 'ar',
            'passages' => [['title' => 'الفقرة الأولى', 'text' => 'ت ن'], ['title' => 'الفقرة الثانية', 'text' => 'ن ت']],
            'opens_at' => null, 'closes_at' => null];
    }

    public function password(): static
    {
        return $this->state(fn (): array => ['access_mode' => 'password']);
    }
}
