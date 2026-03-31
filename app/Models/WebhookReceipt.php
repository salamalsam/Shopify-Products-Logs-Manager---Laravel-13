<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookReceipt extends Model
{
    protected $fillable = [
        'store_id',
        'shopify_webhook_id',
        'topic',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
