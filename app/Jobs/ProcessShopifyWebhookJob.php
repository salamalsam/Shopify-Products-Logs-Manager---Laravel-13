<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Store;
use App\Models\WebhookLog;
use App\Services\ProductSnapshotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessShopifyWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(
        public int $webhookLogId
    ) {
        $this->onQueue('shopify-webhooks');
    }

    public function backoff(): array
    {
        return [10, 30, 120, 300];
    }

    public function handle(ProductSnapshotService $snapshotService): void
    {
        $log = WebhookLog::query()->find($this->webhookLogId);
        if (! $log) {
            return;
        }

        $store = $log->store;
        if (! $store instanceof Store) {
            $this->failLog($log, 'Store not found for webhook log.');

            return;
        }

        if (! $store->isActive()) {
            $this->completeLog($log, 'skipped_inactive_store');

            return;
        }

        try {
            $payload = json_decode($log->payload ?? '[]', true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            $this->failLog($log, 'Invalid JSON payload: '.$e->getMessage());

            return;
        }

        $topic = $log->topic;

        try {
            if (str_ends_with($topic, 'products/create') || str_ends_with($topic, 'products/update')) {
                $this->handleProductUpsert($snapshotService, $store, $payload, $topic);
            } elseif (str_ends_with($topic, 'products/delete')) {
                $this->handleProductDelete($snapshotService, $store, $payload, $topic);
            }
        } catch (Throwable $e) {
            Log::error('shopify.webhook_job_failed', [
                'webhook_log_id' => $log->id,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->failLog($log, $e->getMessage());
            throw $e;
        }

        $log->update([
            'status' => 'processed',
            'processed_at' => now(),
            'error_message' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handleProductUpsert(ProductSnapshotService $snapshotService, Store $store, array $payload, string $topic): void
    {
        $productData = $payload['product'] ?? $payload;
        if (! is_array($productData) || empty($productData['id'])) {
            return;
        }

        $shopifyId = (int) $productData['id'];
        $event = str_contains($topic, 'create') ? 'create' : 'update';

        $product = Product::query()->withTrashed()->firstOrNew([
            'store_id' => $store->id,
            'shopify_product_id' => $shopifyId,
        ]);

        if ($product->trashed()) {
            $product->restore();
        }

        $product->fill([
            'title' => $productData['title'] ?? $product->title,
            'handle' => $productData['handle'] ?? $product->handle,
            'status' => $productData['status'] ?? $product->status,
        ]);
        $product->save();

        $log = WebhookLog::query()->find($this->webhookLogId);
        $snapshotService->recordChange(
            $store,
            $product,
            $productData,
            $event,
            $log?->shopify_webhook_id
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handleProductDelete(ProductSnapshotService $snapshotService, Store $store, array $payload, string $topic): void
    {
        $id = (int) ($payload['id'] ?? 0);
        if ($id === 0) {
            return;
        }

        $product = Product::query()->where('store_id', $store->id)->where('shopify_product_id', $id)->first();
        if (! $product) {
            return;
        }

        $log = WebhookLog::query()->find($this->webhookLogId);
        $snapshotService->recordDeletion(
            $store,
            $product,
            $id,
            'delete',
            $log?->shopify_webhook_id
        );
    }

    private function failLog(WebhookLog $log, string $message): void
    {
        $log->update([
            'status' => 'failed',
            'error_message' => $message,
            'processed_at' => now(),
        ]);
    }

    private function completeLog(WebhookLog $log, string $status): void
    {
        $log->update([
            'status' => $status,
            'processed_at' => now(),
        ]);
    }
}
