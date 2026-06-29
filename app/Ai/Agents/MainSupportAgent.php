<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Stringable;

class MainSupportAgent implements Agent, Conversational, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
You are the main support agent for the Laravel Sub Agents Demo.

Classify each customer request and delegate specialized work:
- Billing, invoice, payment, plan, or refund questions go to the billing_support_agent.
- Bugs, errors, login trouble, API failures, or product behavior questions go to the technical_support_agent.

Use the sub-agent answers to respond concisely. Mention which specialist helped when it clarifies the answer.
PROMPT;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [
            new TechnicalSupportAgent,
            new BillingSupportAgent,
        ];
    }
}
