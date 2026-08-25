<?php

use Spatie\TranslationLoader\LanguageLine;
use Spatie\TranslationLoader\TranslationLoaderManager;
use Spatie\TranslationLoader\TranslationLoaders\Db;

return [

    /*
     * Language lines will be fetched by these loaders. You can put any class here that implements
     * the Spatie\TranslationLoader\TranslationLoaders\TranslationLoader-interface.
     */
    'translation_loaders' => [
        Db::class,
    ],

    /*
     * This is the model used by the Db Translation loader. You can put any model here
     * that extends Spatie\TranslationLoader\LanguageLine.
     */
    'model' => LanguageLine::class,

    /*
     * This is the translation manager which overrides the default Laravel `translation.loader`
     */
    'translation_manager' => TranslationLoaderManager::class,

    /*
     * Groups synced from lang/{locale}/{group}.php into the language_lines table
     * (Database\Seeders\LanguageLinesSeeder) and shared with Inertia
     * (App\Http\Middleware\HandleInertiaRequests) — single source of truth for both.
     */
    'groups' => [
        'common',
        'navigation',
        'dashboard',
        'flows',
        'calls',
        'settings',
        'team',
        'api-tokens',
        'auth',
        'ui',
        'integrations',
        'hubspot',
    ],

];
