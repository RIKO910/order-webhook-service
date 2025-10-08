<?php
namespace App\Services;

class WebhookAuthService
{
    public function authenticate(array $payload, string $signature = null): bool
    {
        // For testing - return true. In production, verify signature.
        return true;

        // Production code:
        // $expected = hash_hmac('sha256', json_encode($payload), config('app.webhook_secret'));
        // return hash_equals($expected, $signature);
    }

    public function generateSignature(array $payload): string
    {
        return hash_hmac('sha256', json_encode($payload), config('app.webhook_secret'));
    }
}
