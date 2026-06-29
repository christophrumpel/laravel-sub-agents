<?php

namespace App\Console\Commands;

use App\Ai\Agents\BillingSupportAgent;
use App\Ai\Agents\MainSupportAgent;
use App\Ai\Agents\TechnicalSupportAgent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Events\Dispatcher;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Tools\AgentTool;
use Laravel\Ai\Tools\ToolNameResolver;

use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

#[Signature('support:chat {message? : The first support message to send} {--agent= : The support agent to talk to: main, billing, or technical}')]
#[Description('Start a conversation with a support AI agent')]
class StartSupportConversation extends Command
{
    /**
     * The support agents available to chat with, keyed by their CLI name.
     *
     * Register a new agent by adding a single entry here.
     *
     * @var array<string, class-string<Agent>>
     */
    private array $agents = [
        'billing' => BillingSupportAgent::class,
        'technical' => TechnicalSupportAgent::class,
        'main' => MainSupportAgent::class,
    ];

    public function __construct(private readonly Dispatcher $events)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->events->listen(
            InvokingTool::class,
            fn (InvokingTool $event) => $this->line($this->formatActivityLine($event->tool))
        );

        $this->events->listen(
            ToolInvoked::class,
            fn (ToolInvoked $event) => $this->line($this->formatAgentActivityLine($event->agent))
        );

        $message = $this->argument('message');
        $agent = $this->resolveAgent();

        if (! $agent instanceof Agent) {
            return self::FAILURE;
        }

        if (is_string($message) && $message !== '') {
            $this->line($this->askAgent($agent, $message));

            return self::SUCCESS;
        }

        $this->info('Support chat started. Type "exit" to stop.');

        while (true) {
            $message = text('You');

            if (in_array(mb_strtolower($message), ['exit', 'quit'], true)) {
                return self::SUCCESS;
            }

            if ($message === '') {
                continue;
            }

            $this->line($this->askAgent($agent, $message));
        }
    }

    private function askAgent(Agent $agent, string $message): string
    {
        return $agent->prompt($message)->text;
    }

    private function resolveAgent(): ?Agent
    {
        $agent = $this->option('agent');

        if (is_string($agent) && $agent !== '') {
            return $this->makeAgent($agent);
        }

        $selected = select(
            label: 'Which support agent do you want to talk to?',
            options: $this->agentChoices(),
            default: 'main',
        );

        return is_string($selected) ? $this->makeAgent($selected) : null;
    }

    private function makeAgent(string $agent): ?Agent
    {
        if (! array_key_exists($agent, $this->agents)) {
            return $this->invalidAgent($agent);
        }

        $agentClass = $this->agents[$agent];

        return new $agentClass;
    }

    private function invalidAgent(string $agent): null
    {
        $this->error(sprintf(
            'Unknown support agent [%s]. Choose one of: %s.',
            $agent,
            implode(', ', $this->agentChoices()),
        ));

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function agentChoices(): array
    {
        return array_keys($this->agents);
    }

    private function formatActivityLine(Tool $tool): string
    {
        $type = $tool instanceof AgentTool ? 'Agent' : 'Tool';

        return sprintf('> %s: %s', $type, str(ToolNameResolver::resolve($tool))->replace('_', ' ')->headline());
    }

    private function formatAgentActivityLine(Agent $agent): string
    {
        return sprintf('> Agent: %s', str(class_basename($agent))->headline());
    }
}
