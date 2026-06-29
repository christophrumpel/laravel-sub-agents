<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\TechnicalIssue;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'jane@example.com'],
            [
                'name' => 'Jane Demo',
                'password' => 'password',
            ],
        );

        Invoice::query()->updateOrCreate(
            ['number' => 'INV-1001'],
            [
                'customer_email' => 'jane@example.com',
                'status' => 'open',
                'amount_cents' => 12900,
                'currency' => 'USD',
                'due_date' => now()->addWeek()->toDateString(),
            ],
        );

        Invoice::query()->updateOrCreate(
            ['number' => 'INV-1003'],
            [
                'customer_email' => 'jane@example.com',
                'status' => 'overdue',
                'amount_cents' => 24900,
                'currency' => 'USD',
                'due_date' => now()->subDays(10)->toDateString(),
            ],
        );

        Invoice::query()->updateOrCreate(
            ['number' => 'INV-1002'],
            [
                'customer_email' => 'chris@example.com',
                'status' => 'paid',
                'amount_cents' => 4900,
                'currency' => 'USD',
                'due_date' => now()->subDays(3)->toDateString(),
                'paid_at' => now()->subDays(4),
            ],
        );

        TechnicalIssue::query()->updateOrCreate(
            ['title' => 'Login returns a 500 error'],
            [
                'customer_email' => 'jane@example.com',
                'product_area' => 'login',
                'severity' => 'high',
                'status' => 'investigating',
                'summary' => 'Some customers see a server error after submitting valid credentials.',
                'resolution' => 'Engineering is reviewing session middleware and cache state.',
                'last_seen_at' => now(),
            ],
        );

        TechnicalIssue::query()->updateOrCreate(
            ['title' => 'Invoices page loads slowly'],
            [
                'customer_email' => 'jane@example.com',
                'product_area' => 'billing',
                'severity' => 'medium',
                'status' => 'open',
                'summary' => 'The invoices page can take several seconds to load for customers with multiple invoices.',
                'resolution' => null,
                'last_seen_at' => now()->subHours(2),
            ],
        );
    }
}
