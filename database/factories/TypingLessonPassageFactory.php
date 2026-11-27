<?php

namespace Database\Factories;

use App\Models\TypingLesson;
use App\Models\TypingLessonPassage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TypingLessonPassage>
 */
class TypingLessonPassageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'typing_lesson_id' => TypingLesson::factory(),
            'public_key' => 'typing-passage-'.Str::lower((string) Str::ulid()),
            'title' => fake()->words(2, true),
            'content' => fake()->sentence(12),
            'sort_order' => fake()->numberBetween(1, 100),
            'content_version' => 1,
            'is_active' => true,
        ];
    }
}
