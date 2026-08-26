import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::index
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:32
* @route '/settings/integrations/hubspot/objects/{objectType}'
*/
export const index = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(args, options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot/objects/{objectType}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::index
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:32
* @route '/settings/integrations/hubspot/objects/{objectType}'
*/
index.url = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { objectType: args }
    }

    if (Array.isArray(args)) {
        args = {
            objectType: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        objectType: args.objectType,
    }

    return index.definition.url
            .replace('{objectType}', parsedArgs.objectType.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::index
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:32
* @route '/settings/integrations/hubspot/objects/{objectType}'
*/
index.get = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::index
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:32
* @route '/settings/integrations/hubspot/objects/{objectType}'
*/
index.head = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::store
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:137
* @route '/settings/integrations/hubspot/objects/{objectType}'
*/
export const store = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/objects/{objectType}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::store
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:137
* @route '/settings/integrations/hubspot/objects/{objectType}'
*/
store.url = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { objectType: args }
    }

    if (Array.isArray(args)) {
        args = {
            objectType: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        objectType: args.objectType,
    }

    return store.definition.url
            .replace('{objectType}', parsedArgs.objectType.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::store
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:137
* @route '/settings/integrations/hubspot/objects/{objectType}'
*/
store.post = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::batch
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:202
* @route '/settings/integrations/hubspot/objects/{objectType}/batch'
*/
export const batch = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: batch.url(args, options),
    method: 'post',
})

batch.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/objects/{objectType}/batch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::batch
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:202
* @route '/settings/integrations/hubspot/objects/{objectType}/batch'
*/
batch.url = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { objectType: args }
    }

    if (Array.isArray(args)) {
        args = {
            objectType: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        objectType: args.objectType,
    }

    return batch.definition.url
            .replace('{objectType}', parsedArgs.objectType.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::batch
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:202
* @route '/settings/integrations/hubspot/objects/{objectType}/batch'
*/
batch.post = (args: { objectType: string | number } | [objectType: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: batch.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:90
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
export const show = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/integrations/hubspot/objects/{objectType}/{id}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:90
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
show.url = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            objectType: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        objectType: args.objectType,
        id: args.id,
    }

    return show.definition.url
            .replace('{objectType}', parsedArgs.objectType.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:90
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
show.get = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::show
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:90
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
show.head = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::update
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:163
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
export const update = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/settings/integrations/hubspot/objects/{objectType}/{id}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::update
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:163
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
update.url = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            objectType: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        objectType: args.objectType,
        id: args.id,
    }

    return update.definition.url
            .replace('{objectType}', parsedArgs.objectType.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::update
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:163
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
update.patch = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::destroy
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:182
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
export const destroy = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/settings/integrations/hubspot/objects/{objectType}/{id}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::destroy
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:182
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
destroy.url = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            objectType: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        objectType: args.objectType,
        id: args.id,
    }

    return destroy.definition.url
            .replace('{objectType}', parsedArgs.objectType.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::destroy
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:182
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}'
*/
destroy.delete = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::associate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:228
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}/associate'
*/
export const associate = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: associate.url(args, options),
    method: 'post',
})

associate.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/objects/{objectType}/{id}/associate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::associate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:228
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}/associate'
*/
associate.url = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            objectType: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        objectType: args.objectType,
        id: args.id,
    }

    return associate.definition.url
            .replace('{objectType}', parsedArgs.objectType.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::associate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:228
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}/associate'
*/
associate.post = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: associate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::dissociate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:260
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}/dissociate'
*/
export const dissociate = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: dissociate.url(args, options),
    method: 'post',
})

dissociate.definition = {
    methods: ["post"],
    url: '/settings/integrations/hubspot/objects/{objectType}/{id}/dissociate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::dissociate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:260
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}/dissociate'
*/
dissociate.url = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            objectType: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        objectType: args.objectType,
        id: args.id,
    }

    return dissociate.definition.url
            .replace('{objectType}', parsedArgs.objectType.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\Integrations\HubSpot\HubSpotCrmObjectController::dissociate
* @see app/Http/Controllers/Web/Integrations/HubSpot/HubSpotCrmObjectController.php:260
* @route '/settings/integrations/hubspot/objects/{objectType}/{id}/dissociate'
*/
dissociate.post = (args: { objectType: string | number, id: string | number } | [objectType: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: dissociate.url(args, options),
    method: 'post',
})

const objects = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    batch: Object.assign(batch, batch),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
    associate: Object.assign(associate, associate),
    dissociate: Object.assign(dissociate, dissociate),
}

export default objects