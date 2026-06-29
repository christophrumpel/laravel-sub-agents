<?php

namespace App\Models;

use Database\Factories\TechnicalIssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $customer_email
 * @property string $product_area
 * @property string $severity
 * @property string $status
 * @property string $summary
 * @property string|null $resolution
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'customer_email', 'product_area', 'severity', 'status', 'summary', 'resolution', 'last_seen_at'])]
class TechnicalIssue extends Model
{
    /** @use HasFactory<TechnicalIssueFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }
}
