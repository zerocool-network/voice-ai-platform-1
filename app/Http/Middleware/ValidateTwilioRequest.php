<?php

namespace App\Http\Middleware;

use App\Application\Flow\Services\TwilioPublicUrl;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use App\Services\TwilioRequestOwner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Twilio\Security\RequestValidator;

class ValidateTwilioRequest
{
    public function __construct(private readonly TwilioRequestOwner $owner) {}

    /**
     * Besides the platform account, each channel accepts the account of one tenant.
     *
     * @param  string|null  $channel  "sms": owner of the number. "flow": owner of the flow. "call": owner of the call.
     */
    public function handle(Request $request, Closure $next, ?string $channel = null): Response
    {
        $signature = $request->header('X-Twilio-Signature');

        if (! $signature) {
            abort(403, 'Missing Twilio signature');
        }

        // Twilio signs the public webhook URL. Behind Cloudflare/Herd the Host
        // header is rewritten (e.g. voice-ai-platform.test), so fullUrl() does
        // not match what Twilio signed — use TWILIO_WEBHOOK_BASE_URL instead.
        $url = TwilioPublicUrl::base().$request->getRequestUri();

        // POST body only — query string is already part of the signed URL.
        // $request->all() would re-include ?flow_id=… and break validation.
        foreach ($this->trustedTokens($request, $channel) as $token) {
            if ((new RequestValidator($token))->validate($signature, $url, $request->post())) {
                return $next($request);
            }
        }

        abort(403, 'Invalid Twilio signature');
    }

    /**
     * Only the owning tenant's token is trusted: accepting any tenant's would let one
     * tenant forge messages for another. Blank tokens are dropped because anyone can sign with them.
     *
     * @return list<string>
     */
    private function trustedTokens(Request $request, ?string $channel): array
    {
        $tenant = match ($channel) {
            'sms' => TenantModel::findByMessagingNumber((string) $request->post('From'), (string) $request->post('To')),
            'flow' => $this->owner->forFlow($request),
            'call' => $this->owner->forCall($request),
            default => null,
        };

        // "tenant_id" decides who the call is charged to: a tenant may only name itself.
        if ($tenant !== null && ! in_array($request->input('tenant_id'), [null, $tenant->id], true)) {
            $tenant = null;
        }

        $tokens = [config('twilio.auth_token'), $tenant?->twilio_auth_token];

        return array_values(array_filter($tokens, fn (mixed $token): bool => is_string($token) && $token !== ''));
    }
}
