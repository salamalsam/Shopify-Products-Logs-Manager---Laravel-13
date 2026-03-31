<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductSnapshot extends Model
{
    protected $fillable = [
        'store_id',
        'product_id',
        'shopify_product_id',
        'title',
        'handle',
        'status',
        'vendor',
        'product_type',
        'tags',
        'body_html',
        'variants_json',
        'images_json',
        'full_json',
        'source_event',
        'shopify_webhook_id',
    ];

    protected function casts(): array
    {
        return [
            'variants_json' => 'array',
            'images_json' => 'array',
            'shopify_product_id' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ProductActivityLog::class, 'snapshot_id');
    }

    public function isRollbackable(): bool
    {
        $data = json_decode($this->full_json, true);

        return is_array($data) && empty($data['deleted']);
    }
}
