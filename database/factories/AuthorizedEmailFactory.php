<?php

declare(strict_types=1);

namespace PrismCms\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use PrismCms\Enums\UserRole;
use PrismCms\Models\AuthorizedEmail;

/**
 * @extends Factory<AuthorizedEmail>
 */
class AuthorizedEmailFactory extends Factory
{
    protected $model = AuthorizedEmail::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::Editor,
            'is_active' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => UserRole::Admin]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
