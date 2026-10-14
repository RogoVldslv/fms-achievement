<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContactValueType;
use App\Models\ContactType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactType>
 */
class ContactTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'label' => ucfirst(fake()->word()),
            'value_type' => fake()->randomElement(ContactValueType::cases()),
            'url_prefix' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
