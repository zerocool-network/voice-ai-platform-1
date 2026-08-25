<?php

namespace App\Enums;

enum HubSpotConsoleModule: string
{
    case Overview = 'overview';
    case Search = 'search';
    case Properties = 'properties';
    case Schemas = 'schemas';
    case Pipelines = 'pipelines';
    case Lists = 'lists';
    case Imports = 'imports';
    case Exports = 'exports';
    case Owners = 'owners';
    case Associations = 'associations';
    case Forms = 'forms';
    case MarketingEmails = 'marketing-emails';
    case MarketingEvents = 'marketing-events';
    case Transactional = 'transactional';
    case Campaigns = 'campaigns';
    case CommsPrefs = 'comms-prefs';
    case Conversations = 'conversations';
    case Timeline = 'timeline';
    case CmsPages = 'cms-pages';
    case CmsBlogs = 'cms-blogs';
    case Hubdb = 'hubdb';
    case Domains = 'domains';
    case Redirects = 'redirects';
    case SiteSearch = 'site-search';
    case Files = 'files';
    case Automation = 'automation';
    case Sequences = 'sequences';
    case SettingsUsers = 'settings-users';
    case BusinessUnits = 'business-units';
    case Account = 'account';
    case Webhooks = 'webhooks';
    case Reporting = 'reporting';
    case Privacy = 'privacy';
    case VoiceSync = 'voice-sync';
    case Extensions = 'extensions';
    case Developer = 'developer';

    public function labelKey(): string
    {
        return 'hubspot.modules.'.$this->value;
    }

    public function group(): string
    {
        return match ($this) {
            self::Overview, self::Search, self::Reporting => 'overview',
            self::Properties, self::Schemas, self::Pipelines, self::Lists,
            self::Imports, self::Exports, self::Owners, self::Associations => 'crm_infra',
            self::Forms, self::MarketingEmails, self::MarketingEvents,
            self::Transactional, self::Campaigns, self::CommsPrefs => 'marketing',
            self::Conversations, self::Timeline => 'conversations',
            self::CmsPages, self::CmsBlogs, self::Hubdb, self::Domains,
            self::Redirects, self::SiteSearch => 'cms',
            self::Files => 'files',
            self::Automation, self::Sequences => 'automation',
            self::SettingsUsers, self::BusinessUnits, self::Account => 'settings',
            self::Webhooks, self::Extensions, self::Developer => 'developer',
            self::Privacy => 'privacy',
            self::VoiceSync => 'voice',
        };
    }

    /**
     * Minimum OAuth scopes required to surface this module in the console nav.
     *
     * @return list<string>
     */
    public function requiredScopes(): array
    {
        return match ($this) {
            self::Overview, self::Account, self::Webhooks, self::VoiceSync,
            self::Extensions, self::Developer => [],
            self::Search, self::Associations, self::Privacy => ['crm.objects.contacts.read'],
            self::Properties, self::Schemas => ['crm.schemas.contacts.read'],
            self::Pipelines => ['crm.objects.deals.read'],
            self::Lists => ['crm.lists.read'],
            self::Imports => ['crm.import'],
            self::Exports => ['crm.export'],
            self::Owners => ['crm.objects.owners.read'],
            self::Forms => ['forms'],
            self::MarketingEmails => ['content'],
            self::MarketingEvents => ['crm.objects.marketing_events.read'],
            self::Transactional => ['transactional-email'],
            self::Campaigns => ['marketing.campaigns.read'],
            self::CommsPrefs => ['communication_preferences.read'],
            self::Conversations => ['conversations.read'],
            self::Timeline => ['timeline'],
            self::CmsPages, self::CmsBlogs, self::SiteSearch => ['content'],
            self::Hubdb => ['hubdb'],
            self::Domains, self::Redirects => ['cms.domains.read'],
            self::Files => ['files'],
            self::Automation, self::Sequences => ['automation'],
            self::SettingsUsers => ['settings.users.read'],
            self::BusinessUnits => ['account-info.security.read'],
            self::Reporting => ['business-intelligence'],
        };
    }

    /** @return list<self> */
    public static function navigable(): array
    {
        return self::cases();
    }
}
