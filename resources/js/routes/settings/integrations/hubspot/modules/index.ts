import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotModulePageController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotModulePageController.php:28
* @route '/settings/integrations/hubspot/modules/{module}'
*/
export const show = (args: { module: string | number } | [module: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot/modules/{module}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotModulePageController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotModulePageController.php:28
* @route '/settings/integrations/hubspot/modules/{module}'
*/
show.url = (args: { module: string | number } | [module: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { module: args }
    }

    if (Array.isArray(args)) {
        args = {
            module: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        module: args.module,
    }

    return show.definition.url
            .replace('{module}', parsedArgs.module.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotModulePageController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotModulePageController.php:28
* @route '/settings/integrations/hubspot/modules/{module}'
*/
show.get = (args: { module: string | number } | [module: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotModulePageController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotModulePageController.php:28
* @route '/settings/integrations/hubspot/modules/{module}'
*/
show.head = (args: { module: string | number } | [module: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotModulePageController::mutate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotModulePageController.php:111
* @route '/settings/integrations/hubspot/modules/{module}'
*/
export const mutate = (args: { module: string | number } | [module: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: mutate.url(args, options),
    method: 'post',
})

mutate.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/modules/{module}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotModulePageController::mutate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotModulePageController.php:111
* @route '/settings/integrations/hubspot/modules/{module}'
*/
mutate.url = (args: { module: string | number } | [module: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { module: args }
    }

    if (Array.isArray(args)) {
        args = {
            module: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        module: args.module,
    }

    return mutate.definition.url
            .replace('{module}', parsedArgs.module.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotModulePageController::mutate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotModulePageController.php:111
* @route '/settings/integrations/hubspot/modules/{module}'
*/
mutate.post = (args: { module: string | number } | [module: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: mutate.url(args, options),
    method: 'post',
})

const modules = {
    show: Object.assign(show, show),
    mutate: Object.assign(mutate, mutate),
}

export default modules