import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
import n8nCd1593 from './n8n'
import hubspot7cd047 from './hubspot'
import lookerStudio1246c6 from './looker-studio'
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

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::n8n
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:23
* @route '/settings/integrations/n8n'
*/
export const n8n = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: n8n.url(options),
    method: 'get',
})

n8n.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/n8n',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::n8n
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:23
* @route '/settings/integrations/n8n'
*/
n8n.url = (options?: RouteQueryOptions) => {
    return n8n.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::n8n
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:23
* @route '/settings/integrations/n8n'
*/
n8n.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: n8n.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::n8n
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:23
* @route '/settings/integrations/n8n'
*/
n8n.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: n8n.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::hubspot
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:25
* @route '/settings/integrations/hubspot'
*/
export const hubspot = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: hubspot.url(options),
    method: 'get',
})

hubspot.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::hubspot
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:25
* @route '/settings/integrations/hubspot'
*/
hubspot.url = (options?: RouteQueryOptions) => {
    return hubspot.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::hubspot
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:25
* @route '/settings/integrations/hubspot'
*/
hubspot.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: hubspot.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotConsoleController::hubspot
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotConsoleController.php:25
* @route '/settings/integrations/hubspot'
*/
hubspot.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: hubspot.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::lookerStudio
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:24
* @route '/settings/integrations/looker-studio'
*/
export const lookerStudio = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: lookerStudio.url(options),
    method: 'get',
})

lookerStudio.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/looker-studio',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::lookerStudio
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:24
* @route '/settings/integrations/looker-studio'
*/
lookerStudio.url = (options?: RouteQueryOptions) => {
    return lookerStudio.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::lookerStudio
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:24
* @route '/settings/integrations/looker-studio'
*/
lookerStudio.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: lookerStudio.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\LookerStudioIntegrationController::lookerStudio
* @see app/Http/Controllers/Web/Integrations/LookerStudioIntegrationController.php:24
* @route '/settings/integrations/looker-studio'
*/
lookerStudio.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: lookerStudio.url(options),
    method: 'head',
})

const integrations = {
    index: Object.assign(index, index),
    n8n: Object.assign(n8n, n8nCd1593),
    hubspot: Object.assign(hubspot, hubspot7cd047),
    lookerStudio: Object.assign(lookerStudio, lookerStudio1246c6),
}

export default integrations