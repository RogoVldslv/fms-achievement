<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Achievement;
use App\Models\AchievementEvidence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementEvidence>
 */
class AchievementEvidenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'achievement_id' => Achievement::factory(),
            'url' => fake()->url(),
            'file_path' => null,
        ];
    }

    public function withUrl(?string $url = null): static
    {
        return $this->state(fn (array $attributes) => [
            'url' => $url ?? fake()->url(),
            'file_path' => null,
        ]);
    }

    public function withFile(?string $filePath = null): static
    {
        return $this->state(fn (array $attributes) => [
            'url' => null,
            'file_path' => $filePath ?? 'evidence/'.fake()->uuid().'.pdf',
        ]);
    }
}
