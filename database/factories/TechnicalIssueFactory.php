<?php

namespace Database\Factories;

use App\Models\TechnicalIssue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TechnicalIssue>
 */
class TechnicalIssueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'customer_email' => fake()->safeEmail(),
            'product_area' => fake()->randomElement(['login', 'billing', 'api', 'dashboard', 'notifications']),
            'severity' => fake()->randomElement(['low', 'medium', 'high', 'critical']),
            'status' => fake()->randomElement(['open', 'investigating', 'resolved']),
            'summary' => fake()->paragraph(),
            'resolution' => null,
            'last_seen_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ];
    }
}
