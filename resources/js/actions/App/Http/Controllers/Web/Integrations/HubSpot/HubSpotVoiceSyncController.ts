import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:30
* @route '/settings/integrations/hubspot/voice-sync'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot/voice-sync',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:30
* @route '/settings/integrations/hubspot/voice-sync'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:30
* @route '/settings/integrations/hubspot/voice-sync'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:30
* @route '/settings/integrations/hubspot/voice-sync'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::update
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:58
* @route '/settings/integrations/hubspot/voice-sync'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/voice-sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::update
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:58
* @route '/settings/integrations/hubspot/voice-sync'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::update
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:58
* @route '/settings/integrations/hubspot/voice-sync'
*/
update.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::syncCall
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:70
* @route '/settings/integrations/hubspot/voice-sync/calls/{callId}'
*/
export const syncCall = (args: { callId: string | number } | [callId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: syncCall.url(args, options),
    method: 'post',
})

syncCall.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/voice-sync/calls/{callId}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::syncCall
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:70
* @route '/settings/integrations/hubspot/voice-sync/calls/{callId}'
*/
syncCall.url = (args: { callId: string | number } | [callId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { callId: args }
    }

    if (Array.isArray(args)) {
        args = {
            callId: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        callId: args.callId,
    }

    return syncCall.definition.url
            .replace('{callId}', parsedArgs.callId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotVoiceSyncController::syncCall
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotVoiceSyncController.php:70
* @route '/settings/integrations/hubspot/voice-sync/calls/{callId}'
*/
syncCall.post = (args: { callId: string | number } | [callId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: syncCall.url(args, options),
    method: 'post',
})

const HubSpotVoiceSyncController = { show, update, syncCall }

export default HubSpotVoiceSyncController