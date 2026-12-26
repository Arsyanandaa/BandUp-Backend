<?php

namespace Database\Factories;

use App\Models\Attempt;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attempt>
 */
class AttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'lesson_id' => Lesson::factory(),
            'score' => fake()->numberBetween(0, 100),
            'duration_seconds' => fake()->numberBetween(30, 900),
        ];
    }
}
