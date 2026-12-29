<?php

namespace App\Http\Middleware;

use App\Application\Flow\Services\TwilioPublicUrl;
use App\Infrastructure\Persistence\Eloquent\Tenant\TenantModel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Twilio\Security\RequestValidator;

class ValidateTwilioRequest
{
    /**
     * @param  string|null  $channel  "sms" also accepts the Twilio account of the tenant that owns the number.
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
     * Only the receiving tenant's token is trusted: accepting any tenant's would let one
     * tenant forge messages for another. Blank tokens are dropped because anyone can sign with them.
     *
     * @return list<string>
     */
    private function trustedTokens(Request $request, ?string $channel): array
    {
        $tokens = [config('twilio.auth_token')];

        if ($channel === 'sms') {
            $tokens[] = TenantModel::findByMessagingNumber(
                (string) $request->post('From'),
                (string) $request->post('To'),
            )?->twilio_auth_token;
        }

        return array_values(array_filter($tokens, fn (mixed $token): bool => is_string($token) && $token !== ''));
    }
}
