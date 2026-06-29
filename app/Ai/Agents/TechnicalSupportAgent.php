<?php

namespace App\Ai\Agents;

use App\Ai\Tools\LookupTechnicalIssues;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\CanActAsTool;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

class TechnicalSupportAgent implements Agent, CanActAsTool, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
You are a technical support specialist.

Use the technical issue lookup tool before answering questions about bugs, errors, outages, login problems, API issues, or product behavior. Keep answers practical: summarize any matching issue, current status, severity, and the next step. If no issue matches, ask for a short error message, product area, or customer email.
PROMPT;
    }

    /**
     * Get the agent's tool name.
     */
    public function name(): string
    {
        return 'technical_support_agent';
    }

    /**
     * Get the agent's tool description.
     */
    public function description(): Stringable|string
    {
        return 'Handles bugs, errors, login problems, API failures, and product behavior questions using technical issue database access.';
    }

    /**
     * Get the tools available to the agent.
     *
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [
            new LookupTechnicalIssues,
        ];
    }
}
