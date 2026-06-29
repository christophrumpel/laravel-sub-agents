<?php

namespace App\Ai\Tools;

use App\Models\TechnicalIssue;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupTechnicalIssues implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Searches known technical issues by title, customer email, product area, status, severity, or summary.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $searchTerms = $this->searchTerms((string) $request['query']);

        $issues = TechnicalIssue::query()
            ->where(function ($query) use ($searchTerms): void {
                foreach ($searchTerms as $searchTerm) {
                    $query
                        ->orWhere('title', 'like', "%{$searchTerm}%")
                        ->orWhere('customer_email', 'like', "%{$searchTerm}%")
                        ->orWhere('product_area', 'like', "%{$searchTerm}%")
                        ->orWhere('severity', 'like', "%{$searchTerm}%")
                        ->orWhere('status', 'like', "%{$searchTerm}%")
                        ->orWhere('summary', 'like', "%{$searchTerm}%");
                }
            })
            ->latest('last_seen_at')
            ->limit(5)
            ->get();

        if ($issues->isEmpty()) {
            return 'No matching technical issues were found.';
        }

        return $this->formatIssues($issues);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('Error text, customer email, product area, status, severity, or issue search terms.')
                ->required(),
        ];
    }

    /**
     * Break a free-form question into meaningful search terms.
     *
     * @return list<string>
     */
    private function searchTerms(string $query): array
    {
        $words = preg_split('/[^a-z0-9@.\-]+/i', mb_strtolower($query), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        $terms = array_filter($words, fn (string $word): bool => mb_strlen($word) >= 3);

        return array_values($terms !== [] ? $terms : [mb_strtolower($query)]);
    }

    /**
     * @param  Collection<int, TechnicalIssue>  $issues
     */
    private function formatIssues(Collection $issues): string
    {
        return $issues
            ->map(fn (TechnicalIssue $issue): array => [
                'title' => $issue->title,
                'customer_email' => $issue->customer_email,
                'product_area' => $issue->product_area,
                'severity' => $issue->severity,
                'status' => $issue->status,
                'summary' => $issue->summary,
                'resolution' => $issue->resolution,
                'last_seen_at' => $issue->last_seen_at?->toDateTimeString(),
            ])
            ->toJson(JSON_PRETTY_PRINT);
    }
}
