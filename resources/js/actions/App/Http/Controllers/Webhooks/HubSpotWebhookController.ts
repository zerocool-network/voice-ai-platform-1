import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\HubSpotWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/HubSpotWebhookController.php:22
* @route '/webhooks/hubspot'
*/
const HubSpotWebhookController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: HubSpotWebhookController.url(options),
    method: 'post',
})

HubSpotWebhookController.definition = {
    methods: ["post"],
    url: '/webhooks/hubspot',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\HubSpotWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/HubSpotWebhookController.php:22
* @route '/webhooks/hubspot'
*/
HubSpotWebhookController.url = (options?: RouteQueryOptions) => {
    return HubSpotWebhookController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\HubSpotWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/HubSpotWebhookController.php:22
* @route '/webhooks/hubspot'
*/
HubSpotWebhookController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: HubSpotWebhookController.url(options),
    method: 'post',
})

export default HubSpotWebhookController