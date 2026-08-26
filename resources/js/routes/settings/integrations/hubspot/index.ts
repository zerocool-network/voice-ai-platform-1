import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
import objects from './objects'
import modules from './modules'
import voiceSync5096f4 from './voice-sync'
/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::search
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:82
* @route '/settings/integrations/hubspot/search'
*/
export const search = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: search.url(options),
    method: 'get',
})

search.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot/search',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::search
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:82
* @route '/settings/integrations/hubspot/search'
*/
search.url = (options?: RouteQueryOptions) => {
    return search.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::search
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:82
* @route '/settings/integrations/hubspot/search'
*/
search.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: search.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::search
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:82
* @route '/settings/integrations/hubspot/search'
*/
search.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: search.url(options),
    method: 'head',
})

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
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::sync
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:115
* @route '/settings/integrations/hubspot/sync'
*/
export const sync = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::sync
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:115
* @route '/settings/integrations/hubspot/sync'
*/
sync.url = (options?: RouteQueryOptions) => {
    return sync.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpotIntegrationController::sync
* @see app/Http/Controllers/Web/Integrations/HubSpotIntegrationController.php:115
* @route '/settings/integrations/hubspot/sync'
*/
sync.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::voiceSync
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:30
* @route '/settings/integrations/hubspot/voice-sync'
*/
export const voiceSync = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: voiceSync.url(options),
    method: 'get',
})

voiceSync.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot/voice-sync',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::voiceSync
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:30
* @route '/settings/integrations/hubspot/voice-sync'
*/
voiceSync.url = (options?: RouteQueryOptions) => {
    return voiceSync.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::voiceSync
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:30
* @route '/settings/integrations/hubspot/voice-sync'
*/
voiceSync.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: voiceSync.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::voiceSync
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:30
* @route '/settings/integrations/hubspot/voice-sync'
*/
voiceSync.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: voiceSync.url(options),
    method: 'head',
})

const hubspot = {
    search: Object.assign(search, search),
    connect: Object.assign(connect, connect),
    callback: Object.assign(callback, callback),
    disconnect: Object.assign(disconnect, disconnect),
    sync: Object.assign(sync, sync),
    objects: Object.assign(objects, objects),
    modules: Object.assign(modules, modules),
    voiceSync: Object.assign(voiceSync, voiceSync5096f4),
}

export default hubspot