<?php

/**
 * HubSpot OAuth scopes — aligned to official developer-platform list:
 * https://developers.hubspot.com/docs/apps/developer-platform/build-apps/authentication/scopes
 *
 * required (`scope`): available on typical CRM accounts (incl. sandboxes).
 * optional (`optional_scope`): Hub/add-on gated — dropped when account lacks access
 * (official OAuth behavior; required would fail install).
 *
 * Deprecated (do not use): accounting, actions, e-commerce, integration-sync, social.
 */
return [
    'client_id' => env('HUBSPOT_CLIENT_ID'),
    'client_secret' => env('HUBSPOT_CLIENT_SECRET'),
    'redirect_uri' => env('HUBSPOT_REDIRECT_URI', env('APP_URL').'/settings/integrations/hubspot/callback'),
    'authorize_url' => 'https://app.hubspot.com/oauth/authorize',
    'token_url' => 'https://api.hubapi.com/oauth/v1/token',
    'api_base' => env('HUBSPOT_API_BASE', 'https://api.hubapi.com'),
    'scopes' => [
        'oauth',
        'crm.objects.contacts.read',
        'crm.objects.contacts.write',
        'crm.objects.companies.read',
        'crm.objects.companies.write',
        'crm.objects.deals.read',
        'crm.objects.deals.write',
        'crm.objects.owners.read',
        'crm.objects.quotes.read',
        'crm.objects.quotes.write',
        'crm.objects.line_items.read',
        'crm.objects.line_items.write',
        'crm.objects.products.read',
        'crm.objects.products.write',
        'crm.objects.orders.read',
        'crm.objects.invoices.read',
        'crm.objects.subscriptions.read',
        'crm.objects.commercepayments.read',
        'crm.objects.marketing_events.read',
        'crm.objects.marketing_events.write',
        'crm.schemas.contacts.read',
        'crm.schemas.companies.read',
        'crm.schemas.deals.read',
        'crm.lists.read',
        'crm.lists.write',
        'crm.import',
        'crm.export',
        'tickets',
        'timeline',
        'tax_rates.read',
        'forms',
        'forms-uploaded-files',
        'files',
        'files.ui_hidden.read',
        'cms.domains.read',
        'cms.domains.write',
        'communication_preferences.read',
        'communication_preferences.write',
        'communication_preferences.read_write',
        'conversations.read',
        'conversations.write',
        'sales-email-read',
        'settings.users.read',
        'settings.users.write',
        'account-info.security.read',
    ],
    'optional_scopes' => [
        // Sales Hub Professional / Enterprise
        'crm.objects.leads.read',
        'crm.objects.leads.write',
        // Enterprise custom objects
        'crm.objects.custom.read',
        'crm.objects.custom.write',
        'crm.schemas.custom.read',
        'crm.schemas.custom.write',
        // Marketing / Content Hub Professional+
        // NOTE: do NOT put marketing-email / transactional-email here — sandbox
        // accounts without those add-ons fail OAuth even when listed as optional
        // (HubSpot error: "account does not have access to required scopes").
        'content',
        'hubdb',
        'marketing.campaigns.read',
        'marketing.campaigns.write',
        'collector.graphql_query.execute',
        'collector.graphql_schema.read',
        // Automation (Professional / Enterprise)
        'automation',
        // Legacy reporting API — available, not deprecated
        'business-intelligence',
    ],
];
