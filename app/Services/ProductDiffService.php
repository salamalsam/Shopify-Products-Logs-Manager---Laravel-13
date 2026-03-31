<?php

namespace App\Services;

/**
 * Field-level diff between two normalized product structures.
 *
 * @phpstan-type DiffRow array{field_path: string, old_value: ?string, new_value: ?string, change_type: string}
 */
class ProductDiffService
{
    /**
     * @param  array<string, mixed>|null  $previousNormalized
     * @param  array<string, mixed>  $currentNormalized
     * @return list<DiffRow>
     */
    public function diff(?array $previousNormalized, array $currentNormalized): array
    {
        if ($previousNormalized === null) {
            return $this->diffAsAllAdded($currentNormalized);
        }

        $rows = [];

        foreach ($this->scalarPaths() as $path => $_) {
            $old = $this->getByPath($previousNormalized, $path);
            $new = $this->getByPath($currentNormalized, $path);
            if ($this->serializeValue($old) === $this->serializeValue($new)) {
                continue;
            }
            $rows[] = [
                'field_path' => $path,
                'old_value' => $this->serializeValue($old),
                'new_value' => $this->serializeValue($new),
                'change_type' => 'updated',
            ];
        }

        $rows = array_merge($rows, $this->diffKeyedMaps(
            'variants',
            $previousNormalized['variants'] ?? [],
            $currentNormalized['variants'] ?? []
        ));

        $rows = array_merge($rows, $this->diffKeyedMaps(
            'images',
            $previousNormalized['images'] ?? [],
            $currentNormalized['images'] ?? []
        ));

        $rows = array_merge($rows, $this->diffOptions(
            $previousNormalized['options'] ?? [],
            $currentNormalized['options'] ?? []
        ));

        $oldTags = $previousNormalized['tags_normalized'] ?? '';
        $newTags = $currentNormalized['tags_normalized'] ?? '';
        if ($oldTags !== $newTags) {
            $rows[] = [
                'field_path' => 'tags',
                'old_value' => $oldTags,
                'new_value' => $newTags,
                'change_type' => 'updated',
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, true>
     */
    private function scalarPaths(): array
    {
        return array_fill_keys([
            'title', 'handle', 'body_html', 'vendor', 'product_type', 'status',
            'template_suffix', 'published_scope',
        ], true);
    }

    private function getByPath(array $data, string $path): mixed
    {
        return $data[$path] ?? null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $previous
     * @param  array<string, array<string, mixed>>  $current
     * @return list<DiffRow>
     */
    private function diffKeyedMaps(string $prefix, array $previous, array $current): array
    {
        $rows = [];
        $ids = array_unique(array_merge(array_keys($previous), array_keys($current)));
        sort($ids, SORT_STRING);

        foreach ($ids as $id) {
            $a = $previous[$id] ?? null;
            $b = $current[$id] ?? null;

            if ($a === null && is_array($b)) {
                $rows[] = [
                    'field_path' => "{$prefix}[{$id}]",
                    'old_value' => null,
                    'new_value' => json_encode($b, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'change_type' => 'added',
                ];

                continue;
            }

            if (is_array($a) && $b === null) {
                $rows[] = [
                    'field_path' => "{$prefix}[{$id}]",
                    'old_value' => json_encode($a, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'new_value' => null,
                    'change_type' => 'removed',
                ];

                continue;
            }

            if (! is_array($a) || ! is_array($b)) {
                continue;
            }

            $keys = array_unique(array_merge(array_keys($a), array_keys($b)));
            sort($keys, SORT_STRING);
            foreach ($keys as $key) {
                $va = $a[$key] ?? null;
                $vb = $b[$key] ?? null;
                if ($this->serializeValue($va) === $this->serializeValue($vb)) {
                    continue;
                }
                $rows[] = [
                    'field_path' => "{$prefix}[{$id}].{$key}",
                    'old_value' => $this->serializeValue($va),
                    'new_value' => $this->serializeValue($vb),
                    'change_type' => 'updated',
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $previous
     * @param  array<int, array<string, mixed>>  $current
     * @return list<DiffRow>
     */
    private function diffOptions(array $previous, array $current): array
    {
        $rows = [];
        $indexes = array_unique(array_merge(array_keys($previous), array_keys($current)));
        sort($indexes, SORT_NUMERIC);

        foreach ($indexes as $i) {
            $a = $previous[$i] ?? null;
            $b = $current[$i] ?? null;
            if ($this->serializeValue($a) === $this->serializeValue($b)) {
                continue;
            }
            $rows[] = [
                'field_path' => "options[{$i}]",
                'old_value' => $this->serializeValue($a),
                'new_value' => $this->serializeValue($b),
                'change_type' => ($a === null && $b !== null) ? 'added' : (($a !== null && $b === null) ? 'removed' : 'updated'),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $current
     * @return list<DiffRow>
     */
    private function diffAsAllAdded(array $current): array
    {
        $rows = [];
        foreach ($this->scalarPaths() as $path => $_) {
            $val = $this->getByPath($current, $path);
            if ($val === null || $val === '') {
                continue;
            }
            $rows[] = [
                'field_path' => $path,
                'old_value' => null,
                'new_value' => $this->serializeValue($val),
                'change_type' => 'added',
            ];
        }

        if (($current['tags_normalized'] ?? '') !== '') {
            $rows[] = [
                'field_path' => 'tags',
                'old_value' => null,
                'new_value' => (string) $current['tags_normalized'],
                'change_type' => 'added',
            ];
        }

        foreach ($current['variants'] ?? [] as $id => $variant) {
            $rows[] = [
                'field_path' => "variants[{$id}]",
                'old_value' => null,
                'new_value' => json_encode($variant, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'change_type' => 'added',
            ];
        }

        foreach ($current['images'] ?? [] as $id => $image) {
            $rows[] = [
                'field_path' => "images[{$id}]",
                'old_value' => null,
                'new_value' => json_encode($image, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'change_type' => 'added',
            ];
        }

        foreach ($current['options'] ?? [] as $i => $opt) {
            $rows[] = [
                'field_path' => "options[{$i}]",
                'old_value' => null,
                'new_value' => json_encode($opt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'change_type' => 'added',
            ];
        }

        return $rows;
    }

    private function serializeValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_scalar($value)) {
            return (string) $value;
        }

        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
