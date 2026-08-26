import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::overview
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:25
* @route '/settings/integrations/hubspot'
*/
export const overview = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: overview.url(options),
    method: 'get',
})

overview.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::overview
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:25
* @route '/settings/integrations/hubspot'
*/
overview.url = (options?: RouteQueryOptions) => {
    return overview.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::overview
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:25
* @route '/settings/integrations/hubspot'
*/
overview.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: overview.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::overview
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:25
* @route '/settings/integrations/hubspot'
*/
overview.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: overview.url(options),
    method: 'head',
})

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

const HubSpotConsoleController = { overview, search }

export default HubSpotConsoleController