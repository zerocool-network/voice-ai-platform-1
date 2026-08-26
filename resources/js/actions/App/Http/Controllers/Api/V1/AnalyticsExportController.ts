import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\V1\AnalyticsExportController::__invoke
* @see app/Http/Controllers/Api/V1/AnalyticsExportController.php:22
* @route '/api/v1/analytics/export'
*/
const AnalyticsExportController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AnalyticsExportController.url(options),
    method: 'get',
})

AnalyticsExportController.definition = {
    methods: ["get","head"],
    url: '/api/v1/analytics/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\V1\AnalyticsExportController::__invoke
* @see app/Http/Controllers/Api/V1/AnalyticsExportController.php:22
* @route '/api/v1/analytics/export'
*/
AnalyticsExportController.url = (options?: RouteQueryOptions) => {
    return AnalyticsExportController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\V1\AnalyticsExportController::__invoke
* @see app/Http/Controllers/Api/V1/AnalyticsExportController.php:22
* @route '/api/v1/analytics/export'
*/
AnalyticsExportController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AnalyticsExportController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\V1\AnalyticsExportController::__invoke
* @see app/Http/Controllers/Api/V1/AnalyticsExportController.php:22
* @route '/api/v1/analytics/export'
*/
AnalyticsExportController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AnalyticsExportController.url(options),
    method: 'head',
})

export default AnalyticsExportController