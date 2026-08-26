import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\V1\AnalyticsExportController::__invoke
* @see app/Http/Controllers/Api/V1/AnalyticsExportController.php:22
* @route '/api/v1/analytics/export'
*/
export const exportMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

exportMethod.definition = {
    methods: ["get","head"],
    url: '/api/v1/analytics/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\V1\AnalyticsExportController::__invoke
* @see app/Http/Controllers/Api/V1/AnalyticsExportController.php:22
* @route '/api/v1/analytics/export'
*/
exportMethod.url = (options?: RouteQueryOptions) => {
    return exportMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\V1\AnalyticsExportController::__invoke
* @see app/Http/Controllers/Api/V1/AnalyticsExportController.php:22
* @route '/api/v1/analytics/export'
*/
exportMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\V1\AnalyticsExportController::__invoke
* @see app/Http/Controllers/Api/V1/AnalyticsExportController.php:22
* @route '/api/v1/analytics/export'
*/
exportMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod.url(options),
    method: 'head',
})

const analytics = {
    export: Object.assign(exportMethod, exportMethod),
}

export default analytics