<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use App\Models\Education;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Education>
 */
class EducationFactory extends Factory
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
            'kind' => fake()->randomElement(EducationKind::cases()),
            'organization_name' => fake()->company(),
            'program_name' => fake()->words(3, true),
            'status' => EducationStatus::InProgress,
            'start_date' => now()->subYears(2)->toDateString(),
            'end_date' => null,
            'description' => fake()->optional()->sentence(),
        ];
    }

    public function university(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => EducationKind::University,
        ]);
    }

    public function course(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => EducationKind::Course,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EducationStatus::InProgress,
            'end_date' => null,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EducationStatus::Completed,
            'start_date' => now()->subYears(4)->toDateString(),
            'end_date' => now()->subMonths(6)->toDateString(),
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EducationStatus::Withdrawn,
            'start_date' => now()->subYears(2)->toDateString(),
            'end_date' => now()->subMonths(3)->toDateString(),
        ]);
    }
}
