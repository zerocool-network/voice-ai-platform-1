import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::index
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:89
* @route '/settings/agents'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/settings/agents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::index
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:89
* @route '/settings/agents'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::index
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:89
* @route '/settings/agents'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::index
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:89
* @route '/settings/agents'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::store
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:101
* @route '/settings/agents'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/settings/agents',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::store
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:101
* @route '/settings/agents'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::store
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:101
* @route '/settings/agents'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::update
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:135
* @route '/settings/agents/{agent}'
*/
export const update = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/settings/agents/{agent}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::update
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:135
* @route '/settings/agents/{agent}'
*/
update.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { agent: args }
    }

    if (Array.isArray(args)) {
        args = {
            agent: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
    }

    return update.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::update
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:135
* @route '/settings/agents/{agent}'
*/
update.patch = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::destroy
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:171
* @route '/settings/agents/{agent}'
*/
export const destroy = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/settings/agents/{agent}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::destroy
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:171
* @route '/settings/agents/{agent}'
*/
destroy.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { agent: args }
    }

    if (Array.isArray(args)) {
        args = {
            agent: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
    }

    return destroy.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::destroy
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:171
* @route '/settings/agents/{agent}'
*/
destroy.delete = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::syncFromApi
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:198
* @route '/settings/agents/sync'
*/
export const syncFromApi = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: syncFromApi.url(options),
    method: 'post',
})

syncFromApi.definition = {
    methods: ["post"],
    url: '/settings/agents/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::syncFromApi
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:198
* @route '/settings/agents/sync'
*/
syncFromApi.url = (options?: RouteQueryOptions) => {
    return syncFromApi.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::syncFromApi
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:198
* @route '/settings/agents/sync'
*/
syncFromApi.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: syncFromApi.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::signedUrl
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:239
* @route '/settings/agents/{agent}/signed-url'
*/
export const signedUrl = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signedUrl.url(args, options),
    method: 'post',
})

signedUrl.definition = {
    methods: ["post"],
    url: '/settings/agents/{agent}/signed-url',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::signedUrl
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:239
* @route '/settings/agents/{agent}/signed-url'
*/
signedUrl.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { agent: args }
    }

    if (Array.isArray(args)) {
        args = {
            agent: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
    }

    return signedUrl.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::signedUrl
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:239
* @route '/settings/agents/{agent}/signed-url'
*/
signedUrl.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signedUrl.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseIndex
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:265
* @route '/settings/agents/knowledge-base'
*/
export const knowledgeBaseIndex = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: knowledgeBaseIndex.url(options),
    method: 'get',
})

knowledgeBaseIndex.definition = {
    methods: ["get","head"],
    url: '/settings/agents/knowledge-base',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseIndex
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:265
* @route '/settings/agents/knowledge-base'
*/
knowledgeBaseIndex.url = (options?: RouteQueryOptions) => {
    return knowledgeBaseIndex.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseIndex
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:265
* @route '/settings/agents/knowledge-base'
*/
knowledgeBaseIndex.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: knowledgeBaseIndex.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseIndex
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:265
* @route '/settings/agents/knowledge-base'
*/
knowledgeBaseIndex.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: knowledgeBaseIndex.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreFile
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:282
* @route '/settings/agents/knowledge-base/file'
*/
export const knowledgeBaseStoreFile = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: knowledgeBaseStoreFile.url(options),
    method: 'post',
})

knowledgeBaseStoreFile.definition = {
    methods: ["post"],
    url: '/settings/agents/knowledge-base/file',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreFile
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:282
* @route '/settings/agents/knowledge-base/file'
*/
knowledgeBaseStoreFile.url = (options?: RouteQueryOptions) => {
    return knowledgeBaseStoreFile.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreFile
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:282
* @route '/settings/agents/knowledge-base/file'
*/
knowledgeBaseStoreFile.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: knowledgeBaseStoreFile.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreUrl
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:304
* @route '/settings/agents/knowledge-base/url'
*/
export const knowledgeBaseStoreUrl = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: knowledgeBaseStoreUrl.url(options),
    method: 'post',
})

knowledgeBaseStoreUrl.definition = {
    methods: ["post"],
    url: '/settings/agents/knowledge-base/url',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreUrl
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:304
* @route '/settings/agents/knowledge-base/url'
*/
knowledgeBaseStoreUrl.url = (options?: RouteQueryOptions) => {
    return knowledgeBaseStoreUrl.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreUrl
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:304
* @route '/settings/agents/knowledge-base/url'
*/
knowledgeBaseStoreUrl.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: knowledgeBaseStoreUrl.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreText
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:326
* @route '/settings/agents/knowledge-base/text'
*/
export const knowledgeBaseStoreText = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: knowledgeBaseStoreText.url(options),
    method: 'post',
})

knowledgeBaseStoreText.definition = {
    methods: ["post"],
    url: '/settings/agents/knowledge-base/text',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreText
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:326
* @route '/settings/agents/knowledge-base/text'
*/
knowledgeBaseStoreText.url = (options?: RouteQueryOptions) => {
    return knowledgeBaseStoreText.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::knowledgeBaseStoreText
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:326
* @route '/settings/agents/knowledge-base/text'
*/
knowledgeBaseStoreText.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: knowledgeBaseStoreText.url(options),
    method: 'post',
})

const ElevenLabsAgentController = { index, store, update, destroy, syncFromApi, signedUrl, knowledgeBaseIndex, knowledgeBaseStoreFile, knowledgeBaseStoreUrl, knowledgeBaseStoreText }

export default ElevenLabsAgentController