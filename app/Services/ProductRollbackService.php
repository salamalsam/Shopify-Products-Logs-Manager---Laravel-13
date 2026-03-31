<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductActivityLog;
use App\Models\ProductSnapshot;
use App\Models\Store;
use App\Models\User;
use App\Services\Shopify\ShopifyAdminClient;
use App\Services\InternalAuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Restores a product in Shopify from a stored snapshot.
 *
 * Guardrails: Only fields commonly accepted by the Admin REST Product update endpoint
 * are sent. Metafields, publications, and inventory levels may not be present in the
 * webhook payload snapshot and are not restored. Inventory item IDs can change; variant
 * updates use variant id + updatable scalar fields only.
 */
class ProductRollbackService
{
    private const PRODUCT_PUT_KEYS = [
        'title', 'body_html', 'vendor', 'product_type', 'tags', 'status',
        'handle', 'template_suffix', 'published_scope', 'variants', 'options', 'images',
    ];

    private const VARIANT_PUT_KEYS = [
        'id', 'title', 'price', 'sku', 'position', 'compare_at_price', 'fulfillment_service',
        'inventory_management', 'option1', 'option2', 'option3', 'taxable', 'barcode',
        'grams', 'weight', 'weight_unit', 'inventory_policy', 'requires_shipping',
    ];

    public function __construct(
        private ShopifyAdminClient $admin,
        private ProductSnapshotService $snapshotService,
        private InternalAuditService $audit
    ) {}

    public function rollback(ProductSnapshot $snapshot, User $actor): ProductSnapshot
    {
        if (! $actor->canExecuteRollback()) {
            throw new RuntimeException('Unauthorized rollback.');
        }

        $store = $snapshot->store;
        if (! $store->isActive()) {
            throw new RuntimeException('Store is not active.');
        }

        $data = json_decode($snapshot->full_json, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($data) || ($data['deleted'] ?? false) === true) {
            throw new RuntimeException('Cannot rollback from a deletion tombstone snapshot.');
        }

        $payload = $this->buildProductPayload($data);

        $response = $this->admin->putProduct($store, (int) $data['id'], $payload);

        if (! $response->successful()) {
            Log::warning('shopify.rollback_failed', [
                'store_id' => $store->id,
                'snapshot_id' => $snapshot->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new RuntimeException('Shopify API rejected rollback: HTTP '.$response->status());
        }

        $body = $response->json('product');
        if (! is_array($body)) {
            throw new RuntimeException('Unexpected Shopify response.');
        }

        return DB::transaction(function () use ($store, $body, $snapshot, $actor) {
            $product = Product::query()->withTrashed()->firstOrCreate(
                [
                    'store_id' => $store->id,
                    'shopify_product_id' => (int) $body['id'],
                ],
                [
                    'title' => $body['title'] ?? null,
                    'handle' => $body['handle'] ?? null,
                    'status' => $body['status'] ?? null,
                ]
            );

            if ($product->trashed()) {
                $product->restore();
            }

            $result = $this->snapshotService->recordChange(
                $store,
                $product,
                $body,
                'rollback',
                null,
                Carbon::now()
            );

            ProductActivityLog::query()->create([
                'store_id' => $store->id,
                'product_id' => $product->id,
                'snapshot_id' => $result['snapshot']->id,
                'field_path' => '_rollback.executed',
                'old_value' => (string) $snapshot->id,
                'new_value' => json_encode(['by_user_id' => $actor->id], JSON_THROW_ON_ERROR),
                'change_type' => 'updated',
                'changed_at' => now(),
                'is_rollback' => true,
                'rollback_by_user_id' => $actor->id,
            ]);

            $this->audit->log($actor, 'product.rollback', $product, [
                'from_snapshot_id' => $snapshot->id,
                'new_snapshot_id' => $result['snapshot']->id,
            ]);

            return $result['snapshot'];
        });
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private function buildProductPayload(array $product): array
    {
        $out = [];
        foreach (self::PRODUCT_PUT_KEYS as $key) {
            if (! array_key_exists($key, $product)) {
                continue;
            }
            if ($key === 'variants' && is_array($product['variants'])) {
                $out['variants'] = array_map(
                    fn ($v) => $this->filterVariant(is_array($v) ? $v : []),
                    $product['variants']
                );

                continue;
            }
            $out[$key] = $product[$key];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $variant
     * @return array<string, mixed>
     */
    private function filterVariant(array $variant): array
    {
        $row = [];
        foreach (self::VARIANT_PUT_KEYS as $key) {
            if (array_key_exists($key, $variant)) {
                $row[$key] = $variant[$key];
            }
        }

        return $row;
    }
}
