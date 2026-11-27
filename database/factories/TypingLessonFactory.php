<?php

namespace Database\Factories;

use App\Models\TypingLesson;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TypingLesson>
 */
class TypingLessonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_key' => 'typing-lesson-'.Str::lower((string) Str::ulid()),
            'language' => fake()->randomElement(['ar', 'en']),
            'title' => fake()->words(3, true),
            'subtitle' => fake()->sentence(5),
            'level' => fake()->randomElement(['مبتدئ', 'متوسط', 'متقدم']),
            'goal_wpm' => fake()->numberBetween(8, 40),
            'sort_order' => fake()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }
}
