<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Achievement;
use App\Models\AchievementExamResult;
use App\Models\ExamSubject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementExamResult>
 */
class AchievementExamResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'achievement_id' => Achievement::factory()->examResult(),
            'exam_subject_id' => ExamSubject::factory(),
            'score' => fake()->numberBetween(60, 100),
        ];
    }
}
