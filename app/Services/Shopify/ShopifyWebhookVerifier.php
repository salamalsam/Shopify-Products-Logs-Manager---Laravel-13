<?php

namespace App\Services\Shopify;

class ShopifyWebhookVerifier
{
    public function verify(string $rawBody, string $hmacHeader, string $apiClientSecret): bool
    {
        $calculated = base64_encode(hash_hmac('sha256', $rawBody, $apiClientSecret, true));

        return hash_equals($calculated, $hmacHeader);
    }
}
