<?php

namespace App\Services\Shopify;

use App\Models\Store;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ShopifyAdminClient
{
    public function baseUrl(Store $store): string
    {
        $domain = $store->myshopify_domain;
        $version = config('shopify.api_version');

        return "https://{$domain}/admin/api/{$version}";
    }

    public function putProduct(Store $store, int|string $shopifyProductId, array $productPayload): Response
    {
        $token = $store->access_token;

        return Http::withHeaders([
            'X-Shopify-Access-Token' => $token,
            'Content-Type' => 'application/json',
        ])->put(
            $this->baseUrl($store).'/products/'.$shopifyProductId.'.json',
            ['product' => $productPayload]
        );
    }
}
