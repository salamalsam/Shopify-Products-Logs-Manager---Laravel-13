<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'shopify_product_id',
        'title',
        'handle',
        'status',
        'current_payload',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'current_payload' => 'array',
            'synced_at' => 'datetime',
            'shopify_product_id' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(ProductSnapshot::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ProductActivityLog::class);
    }
}
