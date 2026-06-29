<?php

namespace App\Ai\Tools;

use App\Models\Invoice;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupInvoices implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Searches invoices by invoice number, customer email, or a free-form billing query.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $searchTerms = $this->searchTerms((string) $request['query']);

        $invoices = Invoice::query()
            ->where(function ($query) use ($searchTerms): void {
                foreach ($searchTerms as $searchTerm) {
                    $query
                        ->orWhere('number', 'like', "%{$searchTerm}%")
                        ->orWhere('customer_email', 'like', "%{$searchTerm}%")
                        ->orWhere('status', 'like', "%{$searchTerm}%");
                }
            })
            ->latest()
            ->limit(5)
            ->get();

        if ($invoices->isEmpty()) {
            return 'No matching invoices were found.';
        }

        return $this->formatInvoices($invoices);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('Invoice number, customer email, status, or billing search terms.')
                ->required(),
        ];
    }

    /**
     * @return list<string>
     */
    private function searchTerms(string $query): array
    {
        $query = mb_strtolower($query);

        if (preg_match('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $query, $matches) === 1) {
            return [$matches[0]];
        }

        if (preg_match('/inv-\d+/i', $query, $matches) === 1) {
            return [mb_strtolower($matches[0])];
        }

        return [$query];
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    private function formatInvoices(Collection $invoices): string
    {
        return $invoices
            ->map(fn (Invoice $invoice): array => [
                'number' => $invoice->number,
                'customer_email' => $invoice->customer_email,
                'status' => $invoice->status,
                'amount' => Number::currency($invoice->amount_cents / 100, $invoice->currency),
                'due_date' => $invoice->due_date?->toDateString(),
                'paid_at' => $invoice->paid_at?->toDateTimeString(),
            ])
            ->toJson(JSON_PRETTY_PRINT);
    }
}
