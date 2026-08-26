import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\N8nWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/N8nWebhookController.php:19
* @route '/webhooks/n8n/{tenant}'
*/
const N8nWebhookController = (args: { tenant: string | number } | [tenant: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: N8nWebhookController.url(args, options),
    method: 'post',
})

N8nWebhookController.definition = {
    methods: ["post"],
    url: '/webhooks/n8n/{tenant}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\N8nWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/N8nWebhookController.php:19
* @route '/webhooks/n8n/{tenant}'
*/
N8nWebhookController.url = (args: { tenant: string | number } | [tenant: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return N8nWebhookController.definition.url
            .replace('{tenant}', parsedArgs.tenant.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\N8nWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/N8nWebhookController.php:19
* @route '/webhooks/n8n/{tenant}'
*/
N8nWebhookController.post = (args: { tenant: string | number } | [tenant: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: N8nWebhookController.url(args, options),
    method: 'post',
})

export default N8nWebhookController