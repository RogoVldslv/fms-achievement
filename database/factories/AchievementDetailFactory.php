<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AchievementKind;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementDetail>
 */
class AchievementDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'achievement_id' => Achievement::factory()->olympiad(),
            'achievement_kind' => AchievementKind::Olympiad,
            'result' => fake()->randomElement(['Победитель', 'Призёр', '1-е место', 'Финалист']),
        ];
    }

    public function forAchievement(Achievement $achievement): static
    {
        return $this->state(fn (array $attributes) => [
            'achievement_id' => $achievement->id,
            'achievement_kind' => $achievement->kind,
        ]);
    }
}
