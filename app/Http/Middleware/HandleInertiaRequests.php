<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $locale = session('locale', 'en');
        App::setLocale($locale);
        $translations = $this->loadTranslations($locale);

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'message' => $request->session()->get('message'),
                'token' => $request->session()->get('token'),
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'locale' => $locale,
            'availableLocales' => config('locales'),
            'translations' => $translations,
            'isImpersonating' => session()->has('impersonator_id'),
            'impersonatedUser' => session()->has('impersonator_id') ? $request->user()?->name : null,
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private function loadTranslations(string $locale): array
    {
        $namespaces = config('translation-loader.groups', []);

        $translations = [];
        foreach ($namespaces as $ns) {
            $lines = trans($ns, [], $locale);
            if (is_array($lines)) {
                // Spatie LanguageLine stores dotted keys as nested arrays; Inertia/useTranslation expects flat keys.
                $translations[$ns] = $this->flattenTranslationGroup($lines);
            }
        }

        return $translations;
    }

    /**
     * @param  array<string, mixed>  $lines
     * @return array<string, string>
     */
    private function flattenTranslationGroup(array $lines): array
    {
        $flat = [];

        foreach ($lines as $key => $value) {
            if (is_string($value)) {
                $flat[(string) $key] = $value;
            }
        }

        foreach ($lines as $key => $value) {
            if (! is_array($value)) {
                continue;
            }

            foreach ($this->flattenTranslationGroup($value) as $childKey => $childValue) {
                $flat[$key.'.'.$childKey] = $childValue;
            }
        }

        return $flat;
    }
}
