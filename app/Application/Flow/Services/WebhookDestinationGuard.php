<?php

namespace App\Application\Flow\Services;

class WebhookDestinationGuard
{
    public function allows(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return false;
        }

        if (($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($host === '') {
            return false;
        }

        if (! $this->hostIsAllowlisted($host)) {
            return false;
        }

        if ($this->isBlockedHost($host)) {
            return false;
        }

        return true;
    }

    private function hostIsAllowlisted(string $host): bool
    {
        $allowedHosts = config('twilio.webhook_allowed_hosts', []);

        if (! is_array($allowedHosts) || $allowedHosts === []) {
            return false;
        }

        foreach ($allowedHosts as $allowedHost) {
            if (strtolower(trim((string) $allowedHost)) === $host) {
                return true;
            }
        }

        return false;
    }

    private function isBlockedHost(string $host): bool
    {
        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        return filter_var(
            $host,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false;
    }
}
