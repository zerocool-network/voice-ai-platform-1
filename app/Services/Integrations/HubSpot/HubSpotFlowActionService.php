<?php

namespace App\Services\Integrations\HubSpot;

use App\Enums\HubSpotFlowAction;
use App\Enums\HubSpotObjectType;
use App\Infrastructure\Persistence\Eloquent\Call\CallModel;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;

/** Creates in HubSpot the record a flow step asks for, linked to the caller's contact. */
class HubSpotFlowActionService
{
    public function __construct(
        private readonly HubSpotCrmService $crm,
        private readonly HubSpotRecordDirectory $directory,
    ) {}

    /**
     * @param  array<array-key, mixed>  $properties  Set in the flow; they win over the defaults.
     * @return string Id of the record.
     *
     * @throws \RuntimeException When HubSpot rejects the request.
     */
    public function run(TenantModel $tenant, CallModel $call, HubSpotFlowAction $action, array $properties): string
    {
        if ($action === HubSpotFlowAction::SyncCall || $action === HubSpotFlowAction::CreateContact) {
            return $this->saveContact($tenant, $call, $properties);
        }

        if ($action === HubSpotFlowAction::CreateCompany) {
            return $this->saveCompany($tenant, $call, $properties);
        }

        return $this->createLinked($tenant, $action, $this->saveContact($tenant, $call, []), [
            ...$this->defaults($action, $call),
            ...$properties,
        ]);
    }

    /** @param array<array-key, mixed> $properties */
    private function saveContact(TenantModel $tenant, CallModel $call, array $properties): string
    {
        ['id' => $id, 'created' => $created] = $this->directory->resolve(
            $tenant,
            HubSpotObjectType::Contacts,
            $call->from_number,
            fn (): ?string => $this->find($tenant, HubSpotObjectType::Contacts, 'phone', $call->from_number),
            fn (): string => $this->id($this->crm->create($tenant, HubSpotObjectType::Contacts, [
                'phone' => $call->from_number,
                'lastname' => 'Voice AI Caller',
                'hs_lead_status' => 'NEW',
                ...$properties,
            ])),
        );

        if (! $created && $properties !== []) {
            $this->id($this->crm->update($tenant, HubSpotObjectType::Contacts, (string) $id, $properties));
        }

        return (string) $id;
    }

    /** @param array<array-key, mixed> $properties */
    private function saveCompany(TenantModel $tenant, CallModel $call, array $properties): string
    {
        $key = collect(['domain', 'name'])->first(fn (string $name): bool => is_string($properties[$name] ?? null) && $properties[$name] !== '');

        if ($key === null) {
            throw new \RuntimeException('A company needs a "name" or a "domain" property.');
        }

        $contactId = $this->saveContact($tenant, $call, []);
        ['id' => $companyId, 'created' => $created] = $this->directory->resolve(
            $tenant,
            HubSpotObjectType::Companies,
            $key.':'.$properties[$key],
            fn (): ?string => $this->find($tenant, HubSpotObjectType::Companies, $key, $properties[$key]),
            fn (): string => $this->createLinked($tenant, HubSpotFlowAction::CreateCompany, $contactId, $properties),
        );
        $companyId = (string) $companyId;

        if ($created) {
            return $companyId;
        }

        $this->id($this->crm->update($tenant, HubSpotObjectType::Companies, $companyId, $properties));
        $this->ensureOk($this->crm->createAssociation(
            $tenant,
            HubSpotObjectType::Companies,
            $companyId,
            HubSpotObjectType::Contacts->apiPath(),
            $contactId,
            (int) HubSpotFlowAction::CreateCompany->contactAssociationId(),
        ));

        return $companyId;
    }

    /** @param array<array-key, mixed> $properties */
    private function createLinked(TenantModel $tenant, HubSpotFlowAction $action, string $contactId, array $properties): string
    {
        return $this->id($this->crm->create($tenant, $action->objectType(), $properties, [[
            'to' => ['id' => $contactId],
            'types' => [[
                'associationCategory' => 'HUBSPOT_DEFINED',
                'associationTypeId' => $action->contactAssociationId(),
            ]],
        ]]));
    }

    /** @return array<string, string> */
    private function defaults(HubSpotFlowAction $action, CallModel $call): array
    {
        $title = 'Voice call '.$call->from_number;
        $detail = "Voice AI call\nSID: {$call->call_sid}\nFrom: {$call->from_number}\nTo: {$call->to_number}";
        $now = (string) now()->getTimestampMs();

        return match ($action) {
            HubSpotFlowAction::CreateDeal => ['dealname' => $title, 'pipeline' => 'default', 'dealstage' => 'appointmentscheduled'],
            HubSpotFlowAction::CreateTicket => ['subject' => $title, 'content' => $detail, 'hs_pipeline' => '0', 'hs_pipeline_stage' => '1'],
            HubSpotFlowAction::CreateLead => ['hs_lead_name' => $title],
            HubSpotFlowAction::CreateNote => ['hs_note_body' => $detail, 'hs_timestamp' => $now],
            HubSpotFlowAction::CreateTask => ['hs_task_subject' => $title, 'hs_task_body' => $detail, 'hs_task_status' => 'NOT_STARTED', 'hs_timestamp' => $now],
            default => [],
        };
    }

    private function find(TenantModel $tenant, HubSpotObjectType $type, string $property, string $value): ?string
    {
        $result = $this->crm->search($tenant, $type, filters: [[
            'filters' => [['propertyName' => $property, 'operator' => 'EQ', 'value' => $value]],
        ]], limit: 1);
        $this->ensureOk($result);
        $id = data_get($result['data'], 'results.0.id');

        return $id === null ? null : (string) $id;
    }

    /** @param array{ok: bool, status: int, data: mixed, error: ?string, missing_scope: bool, rate_limited: bool} $result */
    private function id(array $result): string
    {
        $this->ensureOk($result);
        $id = data_get($result['data'], 'id');

        return $id === null ? throw new \RuntimeException('HubSpot returned no record id.') : (string) $id;
    }

    /** @param array{ok: bool, status: int, data: mixed, error: ?string, missing_scope: bool, rate_limited: bool} $result */
    private function ensureOk(array $result): void
    {
        if (! $result['ok']) {
            throw new \RuntimeException($result['error'] ?? 'HubSpot API error.');
        }
    }
}
