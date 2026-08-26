import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:40
* @route '/settings/integrations/looker-studio/connect'
*/
export const connect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

connect.definition = {
    methods: ["post"],
    url: '/settings/integrations/looker-studio/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:40
* @route '/settings/integrations/looker-studio/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:40
* @route '/settings/integrations/looker-studio/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:77
* @route '/settings/integrations/looker-studio/disconnect'
*/
export const disconnect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: disconnect.url(options),
    method: 'post',
})

disconnect.definition = {
    methods: ["post"],
    url: '/settings/integrations/looker-studio/disconnect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:77
* @route '/settings/integrations/looker-studio/disconnect'
*/
disconnect.url = (options?: RouteQueryOptions) => {
    return disconnect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:77
* @route '/settings/integrations/looker-studio/disconnect'
*/
disconnect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: disconnect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::bigquery
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:95
* @route '/settings/integrations/looker-studio/bigquery'
*/
export const bigquery = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: bigquery.url(options),
    method: 'post',
})

bigquery.definition = {
    methods: ["post"],
    url: '/settings/integrations/looker-studio/bigquery',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::bigquery
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:95
* @route '/settings/integrations/looker-studio/bigquery'
*/
bigquery.url = (options?: RouteQueryOptions) => {
    return bigquery.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::bigquery
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:95
* @route '/settings/integrations/looker-studio/bigquery'
*/
bigquery.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: bigquery.url(options),
    method: 'post',
})

const lookerStudio = {
    connect: Object.assign(connect, connect),
    disconnect: Object.assign(disconnect, disconnect),
    bigquery: Object.assign(bigquery, bigquery),
}

export default lookerStudio