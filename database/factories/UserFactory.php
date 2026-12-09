<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContactVisibility;
use App\Enums\MembershipType;
use App\Enums\ProfileVisibility;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => UserRole::Member,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'middle_name' => null,
            'avatar_path' => null,
            'bio' => fake()->optional()->sentence(),
            'membership_type' => fake()->randomElement(MembershipType::cases()),
            'school_graduation_year' => fake()->numberBetween(2023, 2028),
            'profile_visibility' => ProfileVisibility::Public,
            'contact_visibility' => ContactVisibility::Members,
            'score' => 0.0,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
            'membership_type' => null,
            'school_graduation_year' => null,
            'score' => null,
        ]);
    }

    public function pupil(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Member,
            'membership_type' => MembershipType::Pupil,
            'school_graduation_year' => fake()->numberBetween(2027, 2028),
        ]);
    }

    public function alumnus(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Member,
            'membership_type' => MembershipType::Alumnus,
            'school_graduation_year' => fake()->numberBetween(2023, 2026),
        ]);
    }

    public function withProfileVisibility(ProfileVisibility $visibility): static
    {
        return $this->state(fn (array $attributes) => [
            'profile_visibility' => $visibility,
        ]);
    }

    public function withContactVisibility(ContactVisibility $visibility): static
    {
        return $this->state(fn (array $attributes) => [
            'contact_visibility' => $visibility,
        ]);
    }
}
