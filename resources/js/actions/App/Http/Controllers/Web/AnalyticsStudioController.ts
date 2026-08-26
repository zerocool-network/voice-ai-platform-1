import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\AnalyticsStudioController::__invoke
* @see app/Http/Controllers/Web/AnalyticsStudioController.php:21
* @route '/analytics/studio'
*/
const AnalyticsStudioController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AnalyticsStudioController.url(options),
    method: 'get',
})

AnalyticsStudioController.definition = {
    methods: ["get","head"],
    url: '/analytics/studio',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\AnalyticsStudioController::__invoke
* @see app/Http/Controllers/Web/AnalyticsStudioController.php:21
* @route '/analytics/studio'
*/
AnalyticsStudioController.url = (options?: RouteQueryOptions) => {
    return AnalyticsStudioController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\AnalyticsStudioController::__invoke
* @see app/Http/Controllers/Web/AnalyticsStudioController.php:21
* @route '/analytics/studio'
*/
AnalyticsStudioController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AnalyticsStudioController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\AnalyticsStudioController::__invoke
* @see app/Http/Controllers/Web/AnalyticsStudioController.php:21
* @route '/analytics/studio'
*/
AnalyticsStudioController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AnalyticsStudioController.url(options),
    method: 'head',
})

export default AnalyticsStudioController