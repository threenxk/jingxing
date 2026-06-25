<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SharedAssetFolder extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by',
        'name',
        'description',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<SharedAsset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(SharedAsset::class);
    }

    /**
     * @param  Builder<SharedAssetFolder>  $query
     * @return Builder<SharedAssetFolder>
     */
    public function scopeShared(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query
                ->whereNull('created_by')
                ->orWhereHas('creator', fn (Builder $query): Builder => $query->where('is_super_admin', true));
        });
    }

    /**
     * @param  Builder<SharedAssetFolder>  $query
     * @return Builder<SharedAssetFolder>
     */
    public function scopePersonal(Builder $query): Builder
    {
        return $query
            ->whereNotNull('created_by')
            ->whereHas('creator', fn (Builder $query): Builder => $query->where('is_super_admin', false));
    }

    /**
     * @param  Builder<SharedAssetFolder>  $query
     * @return Builder<SharedAssetFolder>
     */
    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('created_by', $userId);
    }

    public function isSharedFolder(): bool
    {
        return $this->created_by === null || (bool) $this->creator?->is_super_admin;
    }

    public function isPersonalFolder(): bool
    {
        return $this->created_by !== null && ! (bool) $this->creator?->is_super_admin;
    }
}
