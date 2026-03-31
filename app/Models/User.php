<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'password', 'role_id', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class)
            ->withPivot(['assigned_by'])
            ->withTimestamps();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->name === Role::SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role?->name, [Role::SUPER_ADMIN, Role::ADMIN], true);
    }

    public function isSupportStaff(): bool
    {
        return $this->role?->name === Role::SUPPORT_STAFF;
    }

    public function canAccessStore(Store $store): bool
    {
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return true;
        }

        return $this->stores()->where('stores.id', $store->id)->exists();
    }

    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin()
            || ($this->role?->name === Role::ADMIN);
    }

    public function canExecuteRollback(): bool
    {
        return $this->isSuperAdmin() || $this->isAdmin();
    }

    /**
     * @return Collection<int, int>|null Null if user may access all stores (super admin / admin).
     */
    public function accessibleStoreIds(): ?Collection
    {
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return null;
        }

        return $this->stores()->pluck('stores.id');
    }

    public function constrainActivityByAssignedStores(Builder $query): Builder
    {
        $ids = $this->accessibleStoreIds();
        if ($ids === null) {
            return $query;
        }
        if ($ids->isEmpty()) {
            return $query->whereRaw('0 = 1');
        }

        return $query->whereIn('store_id', $ids);
    }
}
