<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContactVisibility;
use App\Enums\MembershipType;
use App\Enums\ProfileStatus;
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
            'profile_status' => fake()->randomElement(ProfileStatus::cases()),
            'membership_type' => fake()->randomElement(MembershipType::cases()),
            'school_graduation_year' => fake()->numberBetween(2016, 2029),
            'profile_visibility' => ProfileVisibility::Public,
            'contact_visibility' => ContactVisibility::Members,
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
            'profile_status' => null,
            'membership_type' => null,
            'school_graduation_year' => null,
        ]);
    }

    public function pupil(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Member,
            'membership_type' => MembershipType::Pupil,
            'profile_status' => ProfileStatus::Pupil,
            'school_graduation_year' => fake()->numberBetween(2027, 2030),
        ]);
    }

    public function alumnus(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Member,
            'membership_type' => MembershipType::Alumnus,
            'profile_status' => fake()->randomElement([ProfileStatus::Student, ProfileStatus::Working]),
            'school_graduation_year' => fake()->numberBetween(2015, 2026),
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
