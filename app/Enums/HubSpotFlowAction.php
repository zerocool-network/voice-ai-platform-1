<?php

namespace App\Enums;

/** What a HubSpot step of a flow does. The editor offers exactly these values. */
enum HubSpotFlowAction: string
{
    case SyncCall = 'sync_call';
    case CreateContact = 'create_contact';
    case CreateCompany = 'create_company';
    case CreateDeal = 'create_deal';
    case CreateTicket = 'create_ticket';
    case CreateLead = 'create_lead';
    case CreateNote = 'create_note';
    case CreateTask = 'create_task';

    public function objectType(): HubSpotObjectType
    {
        return match ($this) {
            self::SyncCall, self::CreateContact => HubSpotObjectType::Contacts,
            self::CreateCompany => HubSpotObjectType::Companies,
            self::CreateDeal => HubSpotObjectType::Deals,
            self::CreateTicket => HubSpotObjectType::Tickets,
            self::CreateLead => HubSpotObjectType::Leads,
            self::CreateNote => HubSpotObjectType::Notes,
            self::CreateTask => HubSpotObjectType::Tasks,
        };
    }

    /**
     * HubSpot's own id for the link from the new record to the caller's contact.
     *
     * @see https://developers.hubspot.com/docs/api-reference/crm-associations-v4/guide
     */
    public function contactAssociationId(): ?int
    {
        return match ($this) {
            self::SyncCall, self::CreateContact => null,
            self::CreateCompany => 280,
            self::CreateDeal => 3,
            self::CreateTicket => 16,
            self::CreateLead => 578,
            self::CreateNote => 202,
            self::CreateTask => 204,
        };
    }
}
