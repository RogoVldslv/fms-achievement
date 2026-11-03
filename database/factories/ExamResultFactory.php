<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ExamResult;
use App\Models\ExamSubject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamResult>
 */
class ExamResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'exam_subject_id' => ExamSubject::factory(),
            'score' => fake()->numberBetween(60, 100),
        ];
    }
}
