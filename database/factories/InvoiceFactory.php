<?php

namespace Database\Factories;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->bothify('INV-####'),
            'customer_email' => fake()->safeEmail(),
            'status' => fake()->randomElement(['draft', 'open', 'paid', 'overdue', 'void']),
            'amount_cents' => fake()->numberBetween(1900, 49900),
            'currency' => 'USD',
            'due_date' => fake()->dateTimeBetween('-2 weeks', '+6 weeks'),
            'paid_at' => null,
        ];
    }
}
