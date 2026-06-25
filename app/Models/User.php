<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_super_admin',
        'can_manage_shared_assets',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'can_manage_shared_assets' => 'boolean',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value): ?string => $value === null ? null : trim((string) $value),
        );
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    /**
     * @return HasMany<VideoTask, $this>
     */
    public function videoTasks(): HasMany
    {
        return $this->hasMany(VideoTask::class);
    }

    /**
     * @return HasMany<SharedAsset, $this>
     */
    public function sharedAssets(): HasMany
    {
        return $this->hasMany(SharedAsset::class, 'uploaded_by');
    }

    /**
     * @return HasMany<SharedAssetFolder, $this>
     */
    public function sharedAssetFolders(): HasMany
    {
        return $this->hasMany(SharedAssetFolder::class, 'created_by');
    }

    public function canManageSharedAssets(): bool
    {
        return $this->is_super_admin || $this->can_manage_shared_assets;
    }
}
