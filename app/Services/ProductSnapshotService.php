<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductActivityLog;
use App\Models\ProductSnapshot;
use App\Models\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProductSnapshotService
{
    public function __construct(
        private ProductNormalizer $normalizer
    ) {}

    /**
     * @param  array<string, mixed>  $rawProduct
     * @return array{snapshot: ProductSnapshot, diff_rows: int}
     */
    public function recordChange(
        Store $store,
        Product $product,
        array $rawProduct,
        string $sourceEvent,
        ?string $shopifyWebhookId,
        ?Carbon $changedAt = null
    ): array {
        $changedAt ??= now();

        $fullJson = json_encode($rawProduct, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $normalizedNew = $this->normalizer->normalize($rawProduct);

        $previousNormalized = null;
        if (is_array($product->current_payload) && $product->current_payload !== []) {
            $previousNormalized = $this->normalizer->normalize($product->current_payload);
        }

        return DB::transaction(function () use (
            $store,
            $product,
            $rawProduct,
            $fullJson,
            $normalizedNew,
            $previousNormalized,
            $sourceEvent,
            $shopifyWebhookId,
            $changedAt
        ) {
            $snapshot = ProductSnapshot::query()->create([
                'store_id' => $store->id,
                'product_id' => $product->id,
                'shopify_product_id' => (int) ($rawProduct['id'] ?? $product->shopify_product_id),
                'title' => $rawProduct['title'] ?? null,
                'handle' => $rawProduct['handle'] ?? null,
                'status' => $rawProduct['status'] ?? null,
                'vendor' => $rawProduct['vendor'] ?? null,
                'product_type' => $rawProduct['product_type'] ?? null,
                'tags' => is_string($rawProduct['tags'] ?? null) ? $rawProduct['tags'] : null,
                'body_html' => $rawProduct['body_html'] ?? null,
                'variants_json' => $rawProduct['variants'] ?? [],
                'images_json' => $rawProduct['images'] ?? [],
                'full_json' => $fullJson,
                'source_event' => $sourceEvent,
                'shopify_webhook_id' => $shopifyWebhookId,
            ]);

            $diffService = app(ProductDiffService::class);
            $rows = $diffService->diff($previousNormalized, $normalizedNew);

            $count = 0;
            foreach ($rows as $row) {
                ProductActivityLog::query()->create([
                    'store_id' => $store->id,
                    'product_id' => $product->id,
                    'snapshot_id' => $snapshot->id,
                    'field_path' => $row['field_path'],
                    'old_value' => $row['old_value'],
                    'new_value' => $row['new_value'],
                    'change_type' => $row['change_type'],
                    'changed_at' => $changedAt,
                    'is_rollback' => false,
                ]);
                $count++;
            }

            $product->update([
                'title' => $rawProduct['title'] ?? $product->title,
                'handle' => $rawProduct['handle'] ?? $product->handle,
                'status' => $rawProduct['status'] ?? $product->status,
                'current_payload' => $rawProduct,
                'synced_at' => $changedAt,
            ]);

            return ['snapshot' => $snapshot, 'diff_rows' => $count];
        });
    }

    /**
     * @return array{snapshot: ProductSnapshot, diff_rows: int}
     */
    public function recordDeletion(
        Store $store,
        Product $product,
        int $shopifyProductId,
        string $sourceEvent,
        ?string $shopifyWebhookId,
        ?Carbon $changedAt = null
    ): array {
        $changedAt ??= now();
        $rawProduct = is_array($product->current_payload) ? $product->current_payload : [];
        $rawProduct['id'] = $shopifyProductId;
        $tombstone = ['id' => $shopifyProductId, 'deleted' => true, 'previous' => $rawProduct];

        $fullJson = json_encode($tombstone, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $previousNormalized = is_array($product->current_payload) && $product->current_payload !== []
            ? $this->normalizer->normalize($product->current_payload)
            : null;
        $emptyCurrent = $this->normalizer->normalize(['id' => $shopifyProductId, 'variants' => [], 'images' => [], 'tags' => '']);

        return DB::transaction(function () use (
            $store,
            $product,
            $tombstone,
            $fullJson,
            $shopifyProductId,
            $previousNormalized,
            $emptyCurrent,
            $sourceEvent,
            $shopifyWebhookId,
            $changedAt
        ) {
            $snapshot = ProductSnapshot::query()->create([
                'store_id' => $store->id,
                'product_id' => $product->id,
                'shopify_product_id' => $shopifyProductId,
                'title' => $product->title,
                'handle' => $product->handle,
                'status' => 'deleted',
                'vendor' => null,
                'product_type' => null,
                'tags' => null,
                'body_html' => null,
                'variants_json' => [],
                'images_json' => [],
                'full_json' => $fullJson,
                'source_event' => $sourceEvent,
                'shopify_webhook_id' => $shopifyWebhookId,
            ]);

            $diffService = app(ProductDiffService::class);
            $rows = $diffService->diff($previousNormalized, $emptyCurrent);
            if ($rows === []) {
                $rows[] = [
                    'field_path' => 'product',
                    'old_value' => $product->title,
                    'new_value' => null,
                    'change_type' => 'removed',
                ];
            }

            $count = 0;
            foreach ($rows as $row) {
                ProductActivityLog::query()->create([
                    'store_id' => $store->id,
                    'product_id' => $product->id,
                    'snapshot_id' => $snapshot->id,
                    'field_path' => $row['field_path'],
                    'old_value' => $row['old_value'],
                    'new_value' => $row['new_value'],
                    'change_type' => $row['change_type'],
                    'changed_at' => $changedAt,
                    'is_rollback' => false,
                ]);
                $count++;
            }

            $product->delete();

            return ['snapshot' => $snapshot, 'diff_rows' => $count];
        });
    }
}
