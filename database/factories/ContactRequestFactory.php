<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContactRequestStatus;
use App\Models\ContactRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactRequest>
 */
class ContactRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_user_id' => User::factory(),
            'to_user_id' => User::factory(),
            'status' => ContactRequestStatus::Pending,
            'responded_at' => null,
            'revoked_at' => null,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContactRequestStatus::Accepted,
            'responded_at' => now(),
            'revoked_at' => null,
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContactRequestStatus::Declined,
            'responded_at' => now(),
            'revoked_at' => null,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContactRequestStatus::Cancelled,
            'responded_at' => null,
            'revoked_at' => null,
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContactRequestStatus::Revoked,
            'responded_at' => now()->subDays(5),
            'revoked_at' => now(),
        ]);
    }
}
