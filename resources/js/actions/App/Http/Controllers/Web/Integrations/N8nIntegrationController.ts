import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::show
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:23
* @route '/settings/integrations/n8n'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/n8n',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::show
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:23
* @route '/settings/integrations/n8n'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::show
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:23
* @route '/settings/integrations/n8n'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::show
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:23
* @route '/settings/integrations/n8n'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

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
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::activateWorkflow
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:158
* @route '/settings/integrations/n8n/workflows/{workflowId}/activate'
*/
export const activateWorkflow = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: activateWorkflow.url(args, options),
    method: 'post',
})

activateWorkflow.definition = {
    methods: ["post"],
    url: '/settings/integrations/n8n/workflows/{workflowId}/activate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::activateWorkflow
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:158
* @route '/settings/integrations/n8n/workflows/{workflowId}/activate'
*/
activateWorkflow.url = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return activateWorkflow.definition.url
            .replace('{workflowId}', parsedArgs.workflowId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::activateWorkflow
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:158
* @route '/settings/integrations/n8n/workflows/{workflowId}/activate'
*/
activateWorkflow.post = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: activateWorkflow.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::deactivateWorkflow
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:163
* @route '/settings/integrations/n8n/workflows/{workflowId}/deactivate'
*/
export const deactivateWorkflow = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deactivateWorkflow.url(args, options),
    method: 'post',
})

deactivateWorkflow.definition = {
    methods: ["post"],
    url: '/settings/integrations/n8n/workflows/{workflowId}/deactivate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::deactivateWorkflow
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:163
* @route '/settings/integrations/n8n/workflows/{workflowId}/deactivate'
*/
deactivateWorkflow.url = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return deactivateWorkflow.definition.url
            .replace('{workflowId}', parsedArgs.workflowId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\N8nIntegrationController::deactivateWorkflow
* @see app/Http/Controllers/Web/Integrations/N8nIntegrationController.php:163
* @route '/settings/integrations/n8n/workflows/{workflowId}/deactivate'
*/
deactivateWorkflow.post = (args: { workflowId: string | number } | [workflowId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deactivateWorkflow.url(args, options),
    method: 'post',
})

const N8nIntegrationController = { show, connect, disconnect, test, activateWorkflow, deactivateWorkflow }

export default N8nIntegrationController