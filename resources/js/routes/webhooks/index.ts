import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\N8nWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/N8nWebhookController.php:19
* @route '/webhooks/n8n/{tenant}'
*/
export const n8n = (args: { tenant: string | number } | [tenant: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: n8n.url(args, options),
    method: 'post',
})

n8n.definition = {
    methods: ["post"],
    url: '/webhooks/n8n/{tenant}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\N8nWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/N8nWebhookController.php:19
* @route '/webhooks/n8n/{tenant}'
*/
n8n.url = (args: { tenant: string | number } | [tenant: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tenant: args }
    }

    if (Array.isArray(args)) {
        args = {
            tenant: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tenant: args.tenant,
    }

    return n8n.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\N8nWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/N8nWebhookController.php:19
* @route '/webhooks/n8n/{tenant}'
*/
n8n.post = (args: { tenant: string | number } | [tenant: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: n8n.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\HubSpotWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/HubSpotWebhookController.php:22
* @route '/webhooks/hubspot'
*/
export const hubspot = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: hubspot.url(options),
    method: 'post',
})

hubspot.definition = {
    methods: ["post"],
    url: '/webhooks/hubspot',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\HubSpotWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/HubSpotWebhookController.php:22
* @route '/webhooks/hubspot'
*/
hubspot.url = (options?: RouteQueryOptions) => {
    return hubspot.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\HubSpotWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/HubSpotWebhookController.php:22
* @route '/webhooks/hubspot'
*/
hubspot.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: hubspot.url(options),
    method: 'post',
})

const webhooks = {
    n8n: Object.assign(n8n, n8n),
    hubspot: Object.assign(hubspot, hubspot),
}

export default webhooks