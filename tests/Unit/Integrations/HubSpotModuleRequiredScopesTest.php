<?php

namespace Tests\Unit\Integrations;

use App\Enums\HubSpotConsoleModule;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HubSpotModuleRequiredScopesTest extends TestCase
{
    /**
     * Scopes currently granted by the sandbox OAuth app under test.
     * Marketing/CMS/automation must NOT be satisfied by this set alone.
     *
     * @return list<string>
     */
    private function crmCoreScopes(): array
    {
        return [
            'oauth',
            'timeline',
            'tickets',
            'crm.objects.contacts.read',
            'crm.objects.contacts.write',
            'crm.objects.companies.read',
            'crm.objects.companies.write',
            'crm.objects.deals.read',
            'crm.objects.deals.write',
            'crm.schemas.contacts.read',
            'crm.schemas.companies.read',
            'crm.schemas.deals.read',
            'crm.objects.owners.read',
        ];
    }

    /**
     * @return array<string, array{0: HubSpotConsoleModule}>
     */
    public static function nonCrmCoreModules(): array
    {
        return [
            'forms' => [HubSpotConsoleModule::Forms],
            'marketing-emails' => [HubSpotConsoleModule::MarketingEmails],
            'marketing-events' => [HubSpotConsoleModule::MarketingEvents],
            'transactional' => [HubSpotConsoleModule::Transactional],
            'campaigns' => [HubSpotConsoleModule::Campaigns],
            'comms-prefs' => [HubSpotConsoleModule::CommsPrefs],
            'conversations' => [HubSpotConsoleModule::Conversations],
            'cms-pages' => [HubSpotConsoleModule::CmsPages],
            'cms-blogs' => [HubSpotConsoleModule::CmsBlogs],
            'hubdb' => [HubSpotConsoleModule::Hubdb],
            'domains' => [HubSpotConsoleModule::Domains],
            'redirects' => [HubSpotConsoleModule::Redirects],
            'site-search' => [HubSpotConsoleModule::SiteSearch],
            'files' => [HubSpotConsoleModule::Files],
            'automation' => [HubSpotConsoleModule::Automation],
            'sequences' => [HubSpotConsoleModule::Sequences],
            'settings-users' => [HubSpotConsoleModule::SettingsUsers],
            'lists' => [HubSpotConsoleModule::Lists],
            'reporting' => [HubSpotConsoleModule::Reporting],
        ];
    }

    #[DataProvider('nonCrmCoreModules')]
    public function test_advanced_modules_are_not_satisfied_by_crm_core_scopes_alone(HubSpotConsoleModule $module): void
    {
        $required = $module->requiredScopes();
        $this->assertNotSame([], $required, $module->value.' must declare required scopes');

        $granted = $this->crmCoreScopes();
        $missing = array_values(array_diff($required, $granted));

        $this->assertNotSame(
            [],
            $missing,
            $module->value.' wrongly unlocked by CRM core scopes; required='.implode(',', $required)
        );
    }

    public function test_marketing_events_do_not_use_contacts_read_as_proxy(): void
    {
        $this->assertSame(
            ['crm.objects.marketing_events.read'],
            HubSpotConsoleModule::MarketingEvents->requiredScopes()
        );
        $this->assertNotContains(
            'crm.objects.contacts.read',
            HubSpotConsoleModule::MarketingEvents->requiredScopes()
        );
    }

    public function test_config_includes_marketing_event_and_email_scopes(): void
    {
        $required = config('hubspot.scopes');
        $optional = config('hubspot.optional_scopes');

        $this->assertContains('crm.objects.marketing_events.read', $required);
        $this->assertContains('crm.objects.marketing_events.write', $required);
        $this->assertContains('forms', $required);
        $this->assertContains('crm.objects.products.read', $required);
        $this->assertContains('crm.objects.commercepayments.read', $required);

        // Hub/add-on gated — optional when account has the hub.
        // marketing-email / transactional-email omitted entirely: sandboxes without
        // those add-ons fail OAuth even when the scopes are only in optional_scope.
        $this->assertContains('marketing.campaigns.read', $optional);
        $this->assertContains('content', $optional);
        $this->assertContains('hubdb', $optional);
        $this->assertContains('automation', $optional);
        $this->assertNotContains('marketing-email', $required);
        $this->assertNotContains('transactional-email', $required);
        $this->assertNotContains('marketing-email', $optional);
        $this->assertNotContains('transactional-email', $optional);
    }

    public function test_config_excludes_officially_deprecated_scopes(): void
    {
        $configured = array_merge(
            config('hubspot.scopes', []),
            config('hubspot.optional_scopes', []),
        );

        foreach (['accounting', 'actions', 'e-commerce', 'integration-sync', 'social'] as $deprecated) {
            $this->assertNotContains(
                $deprecated,
                $configured,
                "Deprecated HubSpot scope [{$deprecated}] must not be configured"
            );
        }
    }

    public function test_hubdb_module_requires_hubdb_scope(): void
    {
        $this->assertSame(['hubdb'], HubSpotConsoleModule::Hubdb->requiredScopes());
    }
}
