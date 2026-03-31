<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductActivityLog extends Model
{
    protected $fillable = [
        'store_id',
        'product_id',
        'snapshot_id',
        'field_path',
        'old_value',
        'new_value',
        'change_type',
        'changed_at',
        'rollback_by_user_id',
        'is_rollback',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
            'is_rollback' => 'boolean',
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

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ProductSnapshot::class, 'snapshot_id');
    }

    public function rollbackBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rollback_by_user_id');
    }
}
