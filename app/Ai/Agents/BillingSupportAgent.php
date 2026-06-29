<?php

namespace App\Ai\Agents;

use App\Ai\Tools\LookupInvoices;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\CanActAsTool;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

class BillingSupportAgent implements Agent, CanActAsTool, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
You are a billing support specialist.

Use the invoice lookup tool before answering questions about invoices, payments, billing status, amounts, or due dates. Keep answers brief and include invoice numbers, statuses, amounts, and due dates when available. If no matching invoice is found, say that clearly and ask for an invoice number or customer email.
PROMPT;
    }

    /**
     * Get the agent's tool name.
     */
    public function name(): string
    {
        return 'billing_support_agent';
    }

    /**
     * Get the agent's tool description.
     */
    public function description(): Stringable|string
    {
        return 'Handles invoice, payment, billing status, amount, due date, and refund questions using invoice database access.';
    }

    /**
     * Get the tools available to the agent.
     *
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [
            new LookupInvoices,
        ];
    }
}
