import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\IntegrationsController::index
* @see app/Http/Controllers/Web/Integrations/IntegrationsController.php:19
* @route '/settings/integrations'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/settings/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\IntegrationsController::index
* @see app/Http/Controllers/Web/Integrations/IntegrationsController.php:19
* @route '/settings/integrations'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\IntegrationsController::index
* @see app/Http/Controllers/Web/Integrations/IntegrationsController.php:19
* @route '/settings/integrations'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\IntegrationsController::index
* @see app/Http/Controllers/Web/Integrations/IntegrationsController.php:19
* @route '/settings/integrations'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

const IntegrationsController = { index }

export default IntegrationsController