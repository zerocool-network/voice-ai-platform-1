import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::show
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:24
* @route '/settings/integrations/looker-studio'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/looker-studio',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::show
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:24
* @route '/settings/integrations/looker-studio'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::show
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:24
* @route '/settings/integrations/looker-studio'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::show
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:24
* @route '/settings/integrations/looker-studio'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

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
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::updateBigQuery
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:95
* @route '/settings/integrations/looker-studio/bigquery'
*/
export const updateBigQuery = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: updateBigQuery.url(options),
    method: 'post',
})

updateBigQuery.definition = {
    methods: ["post"],
    url: '/settings/integrations/looker-studio/bigquery',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::updateBigQuery
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:95
* @route '/settings/integrations/looker-studio/bigquery'
*/
updateBigQuery.url = (options?: RouteQueryOptions) => {
    return updateBigQuery.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::updateBigQuery
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:95
* @route '/settings/integrations/looker-studio/bigquery'
*/
updateBigQuery.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: updateBigQuery.url(options),
    method: 'post',
})

const LookerStudioIntegrationController = { show, connect, disconnect, updateBigQuery }

export default LookerStudioIntegrationController