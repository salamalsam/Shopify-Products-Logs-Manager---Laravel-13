<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessShopifyWebhookJob;
use App\Models\Store;
use App\Models\WebhookLog;
use App\Models\WebhookReceipt;
use App\Services\Shopify\ShopifyWebhookVerifier;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ShopifyWebhookController extends Controller
{
    public function handle(Request $request, ShopifyWebhookVerifier $verifier): Response
    {
        $raw = $request->getContent();
        $hmac = (string) $request->header('X-Shopify-Hmac-Sha256', '');
        $shopDomain = (string) $request->header('X-Shopify-Shop-Domain', '');
        $topic = (string) $request->header('X-Shopify-Topic', '');
        $webhookId = $request->header('X-Shopify-Webhook-Id');

        $store = Store::query()->where('myshopify_domain', $shopDomain)->first();
        if (! $store) {
            return response('Unknown shop', 401);
        }

        if ($hmac === '' || ! $verifier->verify($raw, $hmac, $store->api_client_secret)) {
            return response('Invalid HMAC', 401);
        }

        if ($webhookId) {
            try {
                $created = DB::transaction(function () use ($store, $webhookId, $topic) {
                    $receipt = WebhookReceipt::query()->firstOrCreate(
                        [
                            'store_id' => $store->id,
                            'shopify_webhook_id' => $webhookId,
                        ],
                        ['topic' => $topic]
                    );

                    return $receipt->wasRecentlyCreated;
                });
            } catch (QueryException $e) {
                $driverErr = $e->errorInfo[1] ?? null;
                if (in_array($driverErr, [1062, 19], true)) {
                    return response('OK', 200);
                }
                throw $e;
            }

            if (! $created) {
                return response('OK', 200);
            }
        }

        $log = WebhookLog::query()->create([
            'store_id' => $store->id,
            'topic' => $topic,
            'shopify_webhook_id' => $webhookId,
            'payload' => $raw,
            'status' => 'queued',
        ]);

        ProcessShopifyWebhookJob::dispatch($log->id);

        return response('OK', 200);
    }
}
