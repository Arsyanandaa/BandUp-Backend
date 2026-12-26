<?php

namespace Database\Factories;

use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(2),
            'skill' => fake()->randomElement(['reading', 'listening']),
            'level' => fake()->numberBetween(1, 3),
        ];
    }
}
