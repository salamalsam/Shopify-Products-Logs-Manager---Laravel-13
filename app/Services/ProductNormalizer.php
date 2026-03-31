<?php

namespace App\Services;

/**
 * Normalizes Shopify product webhook/API payloads for stable diffing and storage.
 */
class ProductNormalizer
{
    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    public function normalize(array $product): array
    {
        $out = [];

        foreach ($this->scalarKeys() as $key) {
            if (array_key_exists($key, $product)) {
                $out[$key] = $product[$key];
            }
        }

        $out['tags_normalized'] = $this->normalizeTags($product['tags'] ?? null);
        $out['variants'] = $this->normalizeVariants($product['variants'] ?? []);
        $out['images'] = $this->normalizeImages($product['images'] ?? []);
        $out['options'] = $this->normalizeOptions($product['options'] ?? []);

        return $out;
    }

    /**
     * @return list<string>
     */
    private function scalarKeys(): array
    {
        return [
            'id', 'title', 'handle', 'body_html', 'vendor', 'product_type',
            'status', 'template_suffix', 'published_scope', 'created_at', 'updated_at',
            'published_at', 'admin_graphql_api_id',
        ];
    }

    public function normalizeTags(mixed $tags): string
    {
        if ($tags === null || $tags === '') {
            return '';
        }
        if (is_array($tags)) {
            $parts = array_map('trim', $tags);
        } else {
            $parts = array_map('trim', explode(',', (string) $tags));
        }
        $parts = array_filter($parts, fn ($t) => $t !== '');
        sort($parts, SORT_STRING);

        return implode(', ', $parts);
    }

    /**
     * @param  list<array<string, mixed>>  $variants
     * @return array<string, array<string, mixed>>
     */
    public function normalizeVariants(array $variants): array
    {
        $byId = [];
        foreach ($variants as $v) {
            if (! is_array($v) || ! isset($v['id'])) {
                continue;
            }
            $id = (string) $v['id'];
            ksort($v);
            $byId[$id] = $v;
        }
        ksort($byId, SORT_STRING);

        return $byId;
    }

    /**
     * @param  list<array<string, mixed>>  $images
     * @return array<string, array<string, mixed>>
     */
    public function normalizeImages(array $images): array
    {
        $byKey = [];
        foreach ($images as $img) {
            if (! is_array($img)) {
                continue;
            }
            $key = isset($img['id']) ? (string) $img['id'] : ($img['src'] ?? spl_object_hash((object) $img));
            ksort($img);
            $byKey[(string) $key] = $img;
        }
        ksort($byKey, SORT_STRING);

        return $byKey;
    }

    /**
     * @param  list<array<string, mixed>>  $options
     * @return array<int, array<string, mixed>>
     */
    public function normalizeOptions(array $options): array
    {
        $out = [];
        foreach (array_values($options) as $i => $opt) {
            if (! is_array($opt)) {
                continue;
            }
            ksort($opt);
            $out[$i] = $opt;
        }

        return $out;
    }
}
