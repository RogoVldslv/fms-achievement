<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Achievement>
 */
class AchievementFactory extends Factory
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
            'kind' => fake()->randomElement(AchievementKind::cases()),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'year' => fake()->numberBetween(2020, 2026),
            'moderation_status' => AchievementModerationStatus::Pending,
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by_admin_id' => null,
            'rejected_at' => null,
            'rejected_by_admin_id' => null,
        ];
    }

    public function examResult(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => AchievementKind::ExamResult,
        ]);
    }

    public function olympiad(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => AchievementKind::Olympiad,
        ]);
    }

    public function certificate(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => AchievementKind::Certificate,
        ]);
    }

    public function project(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => AchievementKind::Project,
        ]);
    }

    public function verified(?User $admin = null): static
    {
        return $this->state(fn (array $attributes) => [
            'moderation_status' => AchievementModerationStatus::Approved,
            'rejection_reason' => null,
            'verified_at' => now(),
            'verified_by_admin_id' => $admin?->id ?? User::factory()->admin(),
            'rejected_at' => null,
            'rejected_by_admin_id' => null,
        ]);
    }

    public function rejected(?User $admin = null, string $reason = 'Недостаточно подтверждающих данных'): static
    {
        return $this->state(fn (array $attributes) => [
            'moderation_status' => AchievementModerationStatus::Rejected,
            'rejection_reason' => $reason,
            'verified_at' => null,
            'verified_by_admin_id' => null,
            'rejected_at' => now(),
            'rejected_by_admin_id' => $admin?->id ?? User::factory()->admin(),
        ]);
    }
}
