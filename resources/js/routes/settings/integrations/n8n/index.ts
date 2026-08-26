import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:59
* @route '/settings/integrations/n8n/connect'
*/
export const connect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

connect.definition = {
    methods: ["post"],
    url: '/settings/integrations/n8n/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:59
* @route '/settings/integrations/n8n/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::connect
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:59
* @route '/settings/integrations/n8n/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:117
* @route '/settings/integrations/n8n/disconnect'
*/
export const disconnect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: disconnect.url(options),
    method: 'post',
})

disconnect.definition = {
    methods: ["post"],
    url: '/settings/integrations/n8n/disconnect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:117
* @route '/settings/integrations/n8n/disconnect'
*/
disconnect.url = (options?: RouteQueryOptions) => {
    return disconnect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::disconnect
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:117
* @route '/settings/integrations/n8n/disconnect'
*/
disconnect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: disconnect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::test
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:135
* @route '/settings/integrations/n8n/test'
*/
export const test = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: test.url(options),
    method: 'post',
})

test.definition = {
    methods: ["post"],
    url: '/settings/integrations/n8n/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::test
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:135
* @route '/settings/integrations/n8n/test'
*/
test.url = (options?: RouteQueryOptions) => {
    return test.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::test
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:135
* @route '/settings/integrations/n8n/test'
*/
test.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: test.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::activate
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:158
* @route '/settings/integrations/n8n/workflows/{workflowId}/activate'
*/
export const activate = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: activate.url(args, options),
    method: 'post',
})

activate.definition = {
    methods: ["post"],
    url: '/settings/integrations/n8n/workflows/{workflowId}/activate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::activate
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:158
* @route '/settings/integrations/n8n/workflows/{workflowId}/activate'
*/
activate.url = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workflowId: args }
    }

    if (Array.isArray(args)) {
        args = {
            workflowId: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workflowId: args.workflowId,
    }

    return activate.definition.url
            .replace('{workflowId}', parsedArgs.workflowId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::activate
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:158
* @route '/settings/integrations/n8n/workflows/{workflowId}/activate'
*/
activate.post = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: activate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::deactivate
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:163
* @route '/settings/integrations/n8n/workflows/{workflowId}/deactivate'
*/
export const deactivate = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deactivate.url(args, options),
    method: 'post',
})

deactivate.definition = {
    methods: ["post"],
    url: '/settings/integrations/n8n/workflows/{workflowId}/deactivate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::deactivate
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:163
* @route '/settings/integrations/n8n/workflows/{workflowId}/deactivate'
*/
deactivate.url = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workflowId: args }
    }

    if (Array.isArray(args)) {
        args = {
            workflowId: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workflowId: args.workflowId,
    }

    return deactivate.definition.url
            .replace('{workflowId}', parsedArgs.workflowId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::deactivate
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:163
* @route '/settings/integrations/n8n/workflows/{workflowId}/deactivate'
*/
deactivate.post = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deactivate.url(args, options),
    method: 'post',
})

const n8n = {
    connect: Object.assign(connect, connect),
    disconnect: Object.assign(disconnect, disconnect),
    test: Object.assign(test, test),
    activate: Object.assign(activate, activate),
    deactivate: Object.assign(deactivate, deactivate),
}

export default n8n