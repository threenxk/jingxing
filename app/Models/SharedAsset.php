<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SharedAsset extends Model
{
    use HasFactory;

    protected $fillable = [
        'shared_asset_folder_id',
        'uploaded_by',
        'name',
        'description',
        'file_path',
        'original_file_name',
        'mime_type',
        'file_size',
        'asset_type',
    ];

    protected static function booted(): void
    {
        static::deleted(function (SharedAsset $asset): void {
            if ($asset->file_path) {
                Storage::disk('public')->delete($asset->file_path);
            }
        });
    }

    /**
     * @return BelongsTo<SharedAssetFolder, $this>
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(SharedAssetFolder::class, 'shared_asset_folder_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function typeFromMime(?string $mime): string
    {
        return match (true) {
            str_starts_with((string) $mime, 'image/') => 'image',
            str_starts_with((string) $mime, 'video/') => 'video',
            default => 'document',
        };
    }

    public function previewType(): string
    {
        return match (true) {
            $this->asset_type === 'image' => 'image',
            $this->asset_type === 'video' => 'video',
            $this->mime_type === 'application/pdf' => 'pdf',
            in_array($this->mime_type, ['text/plain', 'text/csv'], true) => 'text',
            default => 'download-only',
        };
    }

    /**
     * @param  Builder<SharedAsset>  $query
     * @return Builder<SharedAsset>
     */
    public function scopeShared(Builder $query): Builder
    {
        return $query->whereHas('folder', fn (Builder $query): Builder => $query->shared());
    }

    /**
     * @param  Builder<SharedAsset>  $query
     * @return Builder<SharedAsset>
     */
    public function scopePersonal(Builder $query): Builder
    {
        return $query->whereHas('folder', fn (Builder $query): Builder => $query->personal());
    }

    /**
     * @param  Builder<SharedAsset>  $query
     * @return Builder<SharedAsset>
     */
    public function scopePersonalForUser(Builder $query, int $userId): Builder
    {
        return $query
            ->personal()
            ->where('uploaded_by', $userId)
            ->whereHas('folder', fn (Builder $query): Builder => $query->ownedBy($userId));
    }

    public function isSharedAsset(): bool
    {
        return (bool) $this->folder?->isSharedFolder();
    }

    public function isPersonalAsset(): bool
    {
        return (bool) $this->folder?->isPersonalFolder();
    }

    public function canBeViewedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->isSharedAsset()) {
            return true;
        }

        return $this->isPersonalAsset()
            && ((bool) $user->is_super_admin || $this->uploaded_by === $user->id);
    }

    public function canBeManagedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return (bool) $user->is_super_admin || $this->uploaded_by === $user->id;
    }
}
