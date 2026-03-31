<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property-read int|null $recent_changes_count */
class Store extends Model
{
    protected $fillable = [
        'name',
        'myshopify_domain',
        'access_token',
        'api_client_secret',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'api_client_secret' => 'encrypted',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['assigned_by'])
            ->withTimestamps();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ProductActivityLog::class);
    }

    public function webhookLogs(): HasMany
    {
        return $this->hasMany(WebhookLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
