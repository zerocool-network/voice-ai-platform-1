import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::index
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:265
* @route '/settings/agents/knowledge-base'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/settings/agents/knowledge-base',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::index
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:265
* @route '/settings/agents/knowledge-base'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::index
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:265
* @route '/settings/agents/knowledge-base'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::index
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:265
* @route '/settings/agents/knowledge-base'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::file
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:282
* @route '/settings/agents/knowledge-base/file'
*/
export const file = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: file.url(options),
    method: 'post',
})

file.definition = {
    methods: ["post"],
    url: '/settings/agents/knowledge-base/file',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::file
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:282
* @route '/settings/agents/knowledge-base/file'
*/
file.url = (options?: RouteQueryOptions) => {
    return file.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::file
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:282
* @route '/settings/agents/knowledge-base/file'
*/
file.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: file.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::url
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:304
* @route '/settings/agents/knowledge-base/url'
*/
export const url = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: url.url(options),
    method: 'post',
})

url.definition = {
    methods: ["post"],
    url: '/settings/agents/knowledge-base/url',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::url
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:304
* @route '/settings/agents/knowledge-base/url'
*/
url.url = (options?: RouteQueryOptions) => {
    return url.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::url
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:304
* @route '/settings/agents/knowledge-base/url'
*/
url.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: url.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::text
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:326
* @route '/settings/agents/knowledge-base/text'
*/
export const text = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: text.url(options),
    method: 'post',
})

text.definition = {
    methods: ["post"],
    url: '/settings/agents/knowledge-base/text',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::text
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:326
* @route '/settings/agents/knowledge-base/text'
*/
text.url = (options?: RouteQueryOptions) => {
    return text.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\ElevenLabsAgentController::text
* @see app/Http/Controllers/Web/ElevenLabsAgentController.php:326
* @route '/settings/agents/knowledge-base/text'
*/
text.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: text.url(options),
    method: 'post',
})

const knowledgeBase = {
    index: Object.assign(index, index),
    file: Object.assign(file, file),
    url: Object.assign(url, url),
    text: Object.assign(text, text),
}

export default knowledgeBase