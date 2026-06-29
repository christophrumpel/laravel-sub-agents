<?php

use App\Ai\Agents\BillingSupportAgent;
use App\Ai\Agents\MainSupportAgent;
use App\Ai\Agents\TechnicalSupportAgent;
use App\Ai\Tools\LookupInvoices;
use App\Ai\Tools\LookupTechnicalIssues;
use App\Models\Invoice;
use App\Models\TechnicalIssue;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Tools\AgentTool;
use Laravel\Ai\Tools\Request;

test('it starts a support conversation with the main support agent', function () {
    MainSupportAgent::fake(['The billing specialist found invoice INV-1001.']);

    $this->artisan('support:chat', [
        'message' => 'Can you check invoice INV-1001?',
        '--agent' => 'main',
    ])
        ->expectsOutputToContain('The billing specialist found invoice INV-1001.')
        ->assertSuccessful();

    MainSupportAgent::assertPrompted('Can you check invoice INV-1001?');
});

test('it asks which support agent to use when no agent option is provided', function () {
    TechnicalSupportAgent::fake(['The technical agent found the login issue.']);

    $this->artisan('support:chat', ['message' => 'Why is login failing?'])
        ->expectsQuestion('Which support agent do you want to talk to?', 'technical')
        ->expectsOutputToContain('The technical agent found the login issue.')
        ->assertSuccessful();

    TechnicalSupportAgent::assertPrompted('Why is login failing?');
});

test('it can start a support conversation with the billing support agent', function () {
    BillingSupportAgent::fake(['The billing agent found invoice INV-1001.']);

    $this->artisan('support:chat', [
        'message' => 'Can you check invoice INV-1001?',
        '--agent' => 'billing',
    ])
        ->expectsOutputToContain('The billing agent found invoice INV-1001.')
        ->assertSuccessful();

    BillingSupportAgent::assertPrompted('Can you check invoice INV-1001?');
    MainSupportAgent::assertNeverPrompted();
    TechnicalSupportAgent::assertNeverPrompted();
});

test('it can start a support conversation with the technical support agent', function () {
    TechnicalSupportAgent::fake(['The technical agent found the login issue.']);

    $this->artisan('support:chat', [
        'message' => 'Why is login failing?',
        '--agent' => 'technical',
    ])
        ->expectsOutputToContain('The technical agent found the login issue.')
        ->assertSuccessful();

    TechnicalSupportAgent::assertPrompted('Why is login failing?');
    MainSupportAgent::assertNeverPrompted();
    BillingSupportAgent::assertNeverPrompted();
});

test('it fails clearly when an unknown support agent is selected', function () {
    MainSupportAgent::fake();
    BillingSupportAgent::fake();
    TechnicalSupportAgent::fake();

    $this->artisan('support:chat', [
        'message' => 'Can you help?',
        '--agent' => 'sales',
    ])
        ->expectsOutput('Unknown support agent [sales]. Choose one of: billing, technical, main.')
        ->assertFailed();

    MainSupportAgent::assertNeverPrompted();
    BillingSupportAgent::assertNeverPrompted();
    TechnicalSupportAgent::assertNeverPrompted();
});

test('it shows agent and tool activity while chatting', function () {
    MainSupportAgent::fake(function () {
        event(new InvokingTool(
            'agent-invocation',
            'billing-agent-invocation',
            new MainSupportAgent,
            new AgentTool(new BillingSupportAgent),
            ['task' => 'Check invoice INV-1001.'],
        ));

        event(new InvokingTool(
            'billing-agent-invocation',
            'invoice-tool-invocation',
            new BillingSupportAgent,
            new LookupInvoices,
            ['query' => 'INV-1001'],
        ));

        event(new ToolInvoked(
            'billing-agent-invocation',
            'invoice-tool-invocation',
            new BillingSupportAgent,
            new LookupInvoices,
            ['query' => 'INV-1001'],
            'Invoice lookup result.',
        ));

        event(new ToolInvoked(
            'agent-invocation',
            'billing-agent-invocation',
            new MainSupportAgent,
            new AgentTool(new BillingSupportAgent),
            ['task' => 'Check invoice INV-1001.'],
            'The billing specialist found invoice INV-1001.',
        ));

        return 'The billing specialist found invoice INV-1001.';
    });

    $this->artisan('support:chat', [
        'message' => 'Can you check invoice INV-1001?',
        '--agent' => 'main',
    ])
        ->expectsOutput('> Agent: Billing Support Agent')
        ->expectsOutput('> Tool: Lookup Invoices')
        ->expectsOutput('> Agent: Billing Support Agent')
        ->expectsOutput('> Agent: Main Support Agent')
        ->expectsOutput('The billing specialist found invoice INV-1001.')
        ->assertSuccessful();
});

test('invoice lookup returns matching billing context', function () {
    Invoice::factory()->create([
        'number' => 'INV-1001',
        'customer_email' => 'jane@example.com',
        'status' => 'open',
        'amount_cents' => 12900,
        'currency' => 'USD',
        'due_date' => '2026-07-01',
    ]);

    $result = (new LookupInvoices)->handle(new Request([
        'query' => 'INV-1001',
    ]));

    expect((string) $result)
        ->toContain('INV-1001')
        ->toContain('jane@example.com')
        ->toContain('open')
        ->toContain('$129.00');
});

test('invoice lookup extracts an email address from a natural language billing question', function () {
    Invoice::factory()->create([
        'number' => 'INV-1001',
        'customer_email' => 'jane@example.com',
        'status' => 'open',
        'amount_cents' => 12900,
        'currency' => 'USD',
        'due_date' => '2026-07-01',
    ]);

    $result = (new LookupInvoices)->handle(new Request([
        'query' => 'my latest invoice with the email jane@example.com',
    ]));

    expect((string) $result)
        ->toContain('INV-1001')
        ->toContain('jane@example.com')
        ->toContain('$129.00');
});

test('database seeder creates demo invoice data for the chat', function () {
    $this->seed();

    $result = (new LookupInvoices)->handle(new Request([
        'query' => 'jane@example.com',
    ]));

    expect((string) $result)
        ->toContain('INV-1001')
        ->toContain('INV-1003')
        ->toContain('jane@example.com')
        ->toContain('overdue');
});

test('technical issue lookup returns matching support context', function () {
    TechnicalIssue::factory()->create([
        'title' => 'Login returns a 500 error',
        'customer_email' => 'jane@example.com',
        'product_area' => 'login',
        'severity' => 'high',
        'status' => 'investigating',
        'summary' => 'Customers see a server error after submitting valid credentials.',
        'resolution' => 'Engineering is reviewing session middleware.',
    ]);

    $result = (new LookupTechnicalIssues)->handle(new Request([
        'query' => 'login',
    ]));

    expect((string) $result)
        ->toContain('Login returns a 500 error')
        ->toContain('jane@example.com')
        ->toContain('investigating')
        ->toContain('Engineering is reviewing session middleware.');
});

test('technical issue lookup matches a natural language question by keyword', function () {
    TechnicalIssue::factory()->create([
        'title' => 'Login returns a 500 error',
        'product_area' => 'login',
        'severity' => 'high',
        'status' => 'investigating',
        'summary' => 'Customers see a server error after submitting valid credentials.',
    ]);

    $result = (new LookupTechnicalIssues)->handle(new Request([
        'query' => 'I get a 500 error when I log in, what could that be?',
    ]));

    expect((string) $result)->toContain('Login returns a 500 error');
});
