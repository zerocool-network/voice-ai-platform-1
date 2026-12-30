<?php

namespace Tests\Feature\Integrations;

use App\Enums\HubSpotFlowAction;
use App\Enums\IntegrationProvider;
use App\Http\Middleware\ValidateTwilioRequest;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Jobs\Integrations\RunHubSpotFlowActionJob;
use App\Jobs\Integrations\SyncCallToHubSpotJob;
use App\Services\Integrations\HubSpot\HubSpotFlowActionService;
use App\Services\Integrations\HubSpot\HubSpotOAuthService;
use App\Services\Integrations\IntegrationConnectionService;
use Database\Factories\FlowModelFactory;
use Database\Factories\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HubSpotFlowActionTest extends TestCase
{
    use RefreshDatabase;

    private const NUMBER = '+14155552001';

    private const CALLER = '+14155550123';

    private TenantModel $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateTwilioRequest::class);
        Http::preventStrayRequests();
        $this->tenant = TenantFactory::new()->create(['settings' => ['integrations' => ['hubspot' => [
            'status' => 'connected',
            'oauth' => [
                'access_token' => Crypt::encryptString('hs-token'),
                'expires_at' => now()->addHour()->timestamp,
            ],
        ]]]]);
    }

    /** @return array<string, array{string, string, int, string}> */
    public static function linkedRecords(): array
    {
        return [
            'deal' => ['create_deal', 'deals', 3, 'dealname'],
            'ticket' => ['create_ticket', 'tickets', 16, 'subject'],
            'lead' => ['create_lead', 'leads', 578, 'hs_lead_name'],
            'note' => ['create_note', 'notes', 202, 'hs_note_body'],
            'task' => ['create_task', 'tasks', 204, 'hs_task_subject'],
        ];
    }

    #[DataProvider('linkedRecords')]
    public function test_the_step_creates_the_chosen_record_linked_to_the_caller(string $action, string $path, int $associationId, string $required): void
    {
        $this->fakeHubSpot(contactId: '501');

        $this->callFlow(['action' => $action]);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/crm/v3/objects/'.$path)
            && $request['properties'][$required] !== ''
            && $request['associations'][0]['to']['id'] === '501'
            && $request['associations'][0]['types'][0]['associationTypeId'] === $associationId);
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/objects/contacts'));
    }

    public function test_properties_take_call_variables_and_win_over_the_defaults(): void
    {
        $this->fakeHubSpot(contactId: '501');

        $this->callFlow(['action' => 'create_ticket', 'properties_json' => '{"subject": "Call from {{from_number}}", "hs_pipeline_stage": "7"}']);

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/objects/tickets')
            && $request['properties']['subject'] === 'Call from '.self::CALLER
            && $request['properties']['hs_pipeline_stage'] === '7');
    }

    public function test_an_unknown_caller_is_created(): void
    {
        $this->fakeHubSpot(contactId: null);
        $this->callFlow(['action' => 'create_contact', 'properties_json' => '{"firstname": "Ana"}']);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/objects/contacts')
            && $request['properties']['phone'] === self::CALLER && $request['properties']['firstname'] === 'Ana');
    }

    public function test_a_known_caller_is_updated(): void
    {
        $this->fakeHubSpot(contactId: '501');
        $this->callFlow(['action' => 'create_contact', 'properties_json' => '{"firstname": "Ana"}']);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
            && str_ends_with($request->url(), '/objects/contacts/501')
            && $request['properties'] === ['firstname' => 'Ana']);
    }

    public function test_an_existing_company_is_updated_and_linked(): void
    {
        $this->fakeHubSpot(contactId: '501', companyId: '900');
        $this->callFlow(['action' => 'create_company', 'properties_json' => '{"domain": "acme.test"}']);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH' && str_ends_with($request->url(), '/objects/companies/900'));
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/objects/companies/900/associations/contacts/501')
            && $request[0]['associationTypeId'] === 280);
    }

    public function test_a_company_without_name_or_domain_is_not_created(): void
    {
        $this->fakeHubSpot(contactId: '501');
        $this->callFlow(['action' => 'create_company']);

        Http::assertNothingSent();
        $this->assertStringContainsString('company needs', $this->lastError());
    }

    public function test_a_rejection_reaches_the_integration_page_and_not_the_caller(): void
    {
        Http::fake(['*/contacts/search' => Http::response(['message' => 'Missing scope'], 403)]);

        $this->callFlow(['action' => 'create_lead']);

        $this->assertSame('Missing scope', $this->lastError());
        $this->assertDatabaseHas('activity_log', ['event' => 'hubspot_sync_failed']);
    }

    public function test_the_same_step_of_a_call_creates_one_record(): void
    {
        $this->fakeHubSpot(contactId: '501');
        $this->callFlow(['action' => 'create_ticket']);
        RunHubSpotFlowActionJob::dispatch($this->tenant->id, CallModel::sole()->id, 'crm', HubSpotFlowAction::CreateTicket);

        $this->assertCount(1, Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/objects/tickets')));
    }

    public function test_a_call_of_another_tenant_is_ignored(): void
    {
        $this->fakeHubSpot(contactId: '501');
        $this->callFlow(['action' => 'create_ticket']);
        $sent = count(Http::recorded());

        RunHubSpotFlowActionJob::dispatch(TenantFactory::new()->create()->id, CallModel::sole()->id, 'other', HubSpotFlowAction::CreateTicket);

        $this->assertCount($sent, Http::recorded());
    }

    public function test_a_transferred_call_creates_a_ticket_when_enabled(): void
    {
        $callSid = 'CA'.str_repeat('6', 32);
        app(IntegrationConnectionService::class)->put(
            $this->tenant,
            IntegrationProvider::HubSpot,
            ['sync' => ['create_ticket_on_transfer' => true]],
        );
        FlowModelFactory::new()->withPhone(self::NUMBER)->create([
            'tenant_id' => $this->tenant->id,
            'language' => 'en-US',
            'config' => ['start_step' => 'handoff', 'steps' => [
                'handoff' => ['id' => 'handoff', 'type' => 'transfer', 'config' => ['destination' => 'number', 'value' => '+15551234567']],
            ]],
        ]);

        $this->post('/twilio/inbound', ['CallSid' => $callSid, 'From' => self::CALLER, 'To' => self::NUMBER])
            ->assertOk()->assertSee('<Dial>+15551234567</Dial>', false);

        $hubspot = \Mockery::mock();
        $hubspot->shouldReceive('crm->contacts->searchApi->doSearch->getResults')->andReturn([new class
        {
            public function getId(): string
            {
                return '501';
            }
        }]);
        $hubspot->shouldReceive('crm->objects->notes->basicApi->create')->once();
        $hubspot->shouldReceive('crm->tickets->basicApi->create')->once()
            ->with(\Mockery::on(fn ($input): bool => str_contains($input->getProperties()['subject'], $callSid)));
        $this->mock(HubSpotOAuthService::class)
            ->shouldReceive('clientFor')->andReturn($hubspot);

        SyncCallToHubSpotJob::dispatchSync($this->tenant->id, CallModel::sole()->id);
        SyncCallToHubSpotJob::dispatchSync($this->tenant->id, CallModel::sole()->id);

        $this->assertSame(['note', 'ticket'], array_keys(CallModel::sole()->hubspot_records));
    }

    public function test_a_new_caller_is_not_duplicated_while_hubspot_search_catches_up(): void
    {
        $this->fakeHubSpot(contactId: null);
        $this->callFlow(['action' => 'create_ticket']);
        $actions = app(HubSpotFlowActionService::class);
        $company = ['name' => 'Acme'];

        $actions->run($this->tenant, CallModel::sole(), HubSpotFlowAction::CreateCompany, $company);
        $actions->run($this->tenant, CallModel::sole(), HubSpotFlowAction::CreateCompany, $company);

        foreach (['contacts', 'companies'] as $path) {
            $this->assertCount(1, Http::recorded(fn (Request $request): bool => $request->method() === 'POST' && str_ends_with($request->url(), '/objects/'.$path)), $path);
        }
    }

    public function test_invalid_properties_create_nothing(): void
    {
        Queue::fake();
        $this->callFlow(['action' => 'create_ticket', 'properties_json' => '{"subject": ']);

        Queue::assertNotPushed(RunHubSpotFlowActionJob::class);
    }

    public function test_removed_actions_keep_syncing_the_contact(): void
    {
        Queue::fake();
        $this->callFlow(['action' => 'timeline_event']);

        Queue::assertPushed(SyncCallToHubSpotJob::class, fn (SyncCallToHubSpotJob $job): bool => $job->contactOnly);
        Queue::assertNotPushed(RunHubSpotFlowActionJob::class);
    }

    public function test_the_editor_offers_exactly_the_actions_that_run(): void
    {
        $panel = (string) file_get_contents(resource_path('js/Components/FlowBuilder/PropertiesPanel.jsx'));
        preg_match_all("/value: '(\w+)', labelKey: 'ui\.hubspot_action_/", $panel, $matches);

        $this->assertSame(array_column(HubSpotFlowAction::cases(), 'value'), $matches[1]);
    }

    private function lastError(): string
    {
        return (string) $this->tenant->fresh()->settings['integrations']['hubspot']['last_error'];
    }

    private function fakeHubSpot(?string $contactId, ?string $companyId = null): void
    {
        $found = fn (?string $id) => Http::response(['results' => $id === null ? [] : [['id' => $id]]]);

        Http::fake([
            '*/contacts/search' => $found($contactId),
            '*/companies/search' => $found($companyId),
            'https://api.hubapi.com/crm/*' => Http::response(['id' => '777'], 201),
        ]);
    }

    /** @param array<string, mixed> $config */
    private function callFlow(array $config): void
    {
        FlowModelFactory::new()->withPhone(self::NUMBER)->create([
            'tenant_id' => $this->tenant->id,
            'language' => 'en-US',
            'config' => ['start_step' => 'crm', 'steps' => [
                'crm' => ['id' => 'crm', 'type' => 'hubspot', 'config' => $config, 'next' => 'end'],
                'end' => ['id' => 'end', 'type' => 'hangup'],
            ]],
        ]);

        $this->post('/twilio/inbound', ['CallSid' => 'CA'.str_repeat('5', 32), 'From' => self::CALLER, 'To' => self::NUMBER])
            ->assertOk()->assertSee('<Redirect', false);
    }
}
