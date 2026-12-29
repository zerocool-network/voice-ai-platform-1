<?php

namespace App\Http\Controllers\Web;

use App\Domain\Tenant\Entities\Tenant;
use App\Domain\Tenant\Repositories\TenantRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\TenantSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TenantSettingsController extends Controller
{
    public function __construct(
        private readonly TenantRepositoryInterface $tenantRepository,
    ) {}

    private const MASK = '********';

    public function edit(Request $request): Response
    {
        Gate::authorize('manageSettings');
        $tenant = $this->tenantRepository->findById($request->user()->tenant_id);

        abort_if($tenant === null, 404);

        $settings = $tenant->settings();

        $state = Crypt::encryptString(json_encode([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'created_at' => now()->timestamp,
        ]));

        $connectUrl = config('twilio-oauth.authorize_url').'?'.http_build_query([
            'client_id' => config('twilio-oauth.client_id'),
            'response_type' => 'code',
            'scope' => implode(' ', config('twilio-oauth.scopes')),
            'redirect_uri' => config('twilio-oauth.redirect_url'),
            'state' => $state,
        ]);

        return Inertia::render('Settings/Tenant', [
            'tenant' => [
                'id' => $tenant->id(),
                'name' => $tenant->name(),
                'slug' => $tenant->slug(),
                'timezone' => $settings['timezone'] ?? null,
                'default_language' => $settings['default_language'] ?? null,
                'is_active' => $tenant->isActive(),
                'twilio_account_sid' => $settings['twilio_account_sid'] ?? config('twilio.account_sid', ''),
                'twilio_auth_token' => isset($settings['twilio_auth_token']) ? self::MASK : (config('twilio.auth_token') ? self::MASK : ''),
                'twilio_phone_number' => $settings['twilio_phone_number'] ?? '',
                'whatsapp_phone_number' => $settings['whatsapp_phone_number'] ?? '',
                'twilio_oauth_enabled' => $settings['twilio_oauth_enabled'] ?? false,
                'twilio_account_sid_oauth' => $settings['twilio_oauth']['account_sid'] ?? null,
                'twilio_connected_at' => $settings['twilio_oauth']['connected_at'] ?? null,
                'elevenlabs_api_key' => isset($settings['elevenlabs_api_key']) ? self::MASK : '',
                'elevenlabs_default_voice_id' => $settings['elevenlabs_default_voice_id'] ?? '',
                'elevenlabs_connected_at' => $settings['elevenlabs_connected_at'] ?? null,
                'elevenlabs_subscription_tier' => $settings['elevenlabs_subscription_tier'] ?? null,
                'elevenlabs_character_count' => $settings['elevenlabs_character_count'] ?? 0,
                'elevenlabs_character_limit' => $settings['elevenlabs_character_limit'] ?? 0,
                'connectUrl' => $connectUrl,
            ],
        ]);
    }

    public function update(TenantSettingsRequest $request): RedirectResponse
    {
        Gate::authorize('manageSettings');
        $existing = $this->tenantRepository->findById($request->user()->tenant_id);

        abort_if($existing === null, 404);

        $settings = $existing->settings();
        $settings['timezone'] = $request->timezone;
        $settings['default_language'] = $request->default_language;
        $settings['twilio_account_sid'] = $request->twilio_account_sid;
        $settings['twilio_phone_number'] = $request->twilio_phone_number;
        $settings['whatsapp_phone_number'] = $request->whatsapp_phone_number;
        $settings['elevenlabs_default_voice_id'] = $request->elevenlabs_default_voice_id;

        if ($request->twilio_auth_token === self::MASK
            && ! isset($settings['twilio_auth_token'])
            && $request->twilio_account_sid === config('twilio.account_sid')
            && filled(config('twilio.auth_token'))) {
            $settings['twilio_auth_token'] = Crypt::encryptString(config('twilio.auth_token'));
        }

        $settings = $this->withSecret($settings, $request, 'twilio_auth_token');
        $settings = $this->withSecret($settings, $request, 'elevenlabs_api_key');

        $updated = new Tenant(
            id: $existing->id(),
            name: $request->name,
            slug: $request->slug,
            settings: $settings,
            isActive: $request->has('is_active') ? $request->boolean('is_active') : $existing->isActive(),
        );

        $this->tenantRepository->save($updated);
        $this->recordChangedSettings($existing->settings(), $settings, $existing->id());

        return redirect()->route('settings.tenant')
            ->with('success', __('ui.flash_settings_saved'));
    }

    /**
     * An absent or masked field keeps the stored secret; a blank one removes it.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function withSecret(array $settings, Request $request, string $name): array
    {
        $value = $request->input($name);

        if (! $request->has($name) || $value === self::MASK) {
            return $settings;
        }

        if (filled($value)) {
            $settings[$name] = Crypt::encryptString($value);
        } else {
            unset($settings[$name]);
        }

        return $settings;
    }

    /**
     * Records setting names only: values may be credentials.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function recordChangedSettings(array $before, array $after, string $tenantId): void
    {
        $changed = array_values(array_filter(
            array_keys($before + $after),
            fn (string $name): bool => ($before[$name] ?? null) !== ($after[$name] ?? null),
        ));

        if ($changed === []) {
            return;
        }

        activity()
            ->event('settings_updated')
            ->withProperties(['tenant_id' => $tenantId, 'changed' => $changed])
            ->log('Workspace settings updated');
    }
}
