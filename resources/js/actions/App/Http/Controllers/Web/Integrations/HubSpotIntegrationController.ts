import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:28
* @route '/settings/integrations/hubspot/connect'
*/
export const connect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

connect.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:28
* @route '/settings/integrations/hubspot/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:28
* @route '/settings/integrations/hubspot/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::callback
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:50
* @route '/settings/integrations/hubspot/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::callback
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:50
* @route '/settings/integrations/hubspot/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::callback
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:50
* @route '/settings/integrations/hubspot/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::callback
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:50
* @route '/settings/integrations/hubspot/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:97
* @route '/settings/integrations/hubspot/disconnect'
*/
export const disconnect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: disconnect.url(options),
    method: 'post',
})

disconnect.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/disconnect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:97
* @route '/settings/integrations/hubspot/disconnect'
*/
disconnect.url = (options?: RouteQueryOptions) => {
    return disconnect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:97
* @route '/settings/integrations/hubspot/disconnect'
*/
disconnect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: disconnect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::updateSync
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:115
* @route '/settings/integrations/hubspot/sync'
*/
export const updateSync = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: updateSync.url(options),
    method: 'post',
})

updateSync.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::updateSync
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:115
* @route '/settings/integrations/hubspot/sync'
*/
updateSync.url = (options?: RouteQueryOptions) => {
    return updateSync.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::updateSync
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:115
* @route '/settings/integrations/hubspot/sync'
*/
updateSync.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: updateSync.url(options),
    method: 'post',
})

const HubSpotIntegrationController = { connect, callback, disconnect, updateSync }

export default HubSpotIntegrationController