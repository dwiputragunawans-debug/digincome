<?php

namespace App\Models;

use App\Enums\AccessStatus;
use App\Enums\AppFeature;
use App\Services\WorkspaceProvisioner;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'email_verified_at',
    'password',
    'workspace_id',
    'is_super_admin',
    'access_status',
    'approved_at',
    'feature_access',
    'google_id',
    'avatar_url',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'access_status' => AccessStatus::class,
            'approved_at' => 'datetime',
            'feature_access' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->feature_access === null && ! $user->is_super_admin) {
                $user->feature_access = AppFeature::allEnabled();
            }
        });

        static::created(function (User $user): void {
            if (blank($user->workspace_id) && ! $user->is_super_admin) {
                WorkspaceProvisioner::provision($user);
            }
        });

        static::updating(function (User $user): void {
            if (! $user->isDirty('access_status')) {
                return;
            }

            $user->approved_at = $user->access_status === AccessStatus::Active
                ? ($user->approved_at ?? now())
                : null;
        });

        static::updated(function (User $user): void {
            if ($user->wasChanged('access_status') && $user->isApproved()) {
                $user->workspace?->update(['is_active' => true]);
            }
        });
    }

    public function isApproved(): bool
    {
        return $this->access_status === AccessStatus::Active;
    }

    public function isPending(): bool
    {
        return $this->access_status === AccessStatus::Pending;
    }

    public function isSuspended(): bool
    {
        return $this->access_status === AccessStatus::Suspended;
    }

    public function hasActiveWorkspace(): bool
    {
        return $this->workspace?->is_active === true;
    }

    /**
     * Punya akses penuh ke fitur aplikasi (disetujui admin dan workspace aktif).
     */
    public function hasAccess(): bool
    {
        return $this->isApproved() && $this->hasActiveWorkspace();
    }

    /**
     * Cek apakah admin sudah mengaktifkan fitur tertentu untuk pengguna ini.
     *
     * Nilai `feature_access` yang kosong (null) berarti semua fitur aktif,
     * sehingga akun lama dan super admin tidak ikut terkunci.
     */
    public function canUseFeature(AppFeature $feature): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        $access = $this->feature_access;

        if (! is_array($access)) {
            return true;
        }

        return (bool) ($access[$feature->value] ?? false);
    }

    /**
     * @return array<string, bool>
     */
    public function featureAccessMap(): array
    {
        $map = [];

        foreach (AppFeature::cases() as $feature) {
            $map[$feature->value] = $this->canUseFeature($feature);
        }

        return $map;
    }

    /**
     * @return array<int, AppFeature>
     */
    public function lockedFeatures(): array
    {
        return array_values(array_filter(
            AppFeature::cases(),
            fn (AppFeature $feature): bool => ! $this->canUseFeature($feature),
        ));
    }

    public function grantedFeatureCount(): int
    {
        return count(AppFeature::cases()) - count($this->lockedFeatures());
    }

    public function hasAllFeatures(): bool
    {
        return $this->lockedFeatures() === [];
    }

    /**
     * @param  array<int, string>  $enabledValues
     */
    public function setFeatureAccess(array $enabledValues): void
    {
        $map = [];

        foreach (AppFeature::cases() as $feature) {
            $map[$feature->value] = in_array($feature->value, $enabledValues, true);
        }

        $this->forceFill(['feature_access' => $map])->save();
    }

    public function grantAllFeatures(): void
    {
        $this->setFeatureAccess(AppFeature::values());
    }

    public function revokeAllFeatures(): void
    {
        $this->setFeatureAccess([]);
    }

    public function approve(): void
    {
        $this->forceFill([
            'access_status' => AccessStatus::Active,
            'approved_at' => now(),
        ])->save();

        $this->workspace?->update(['is_active' => true]);
    }

    public function suspend(): void
    {
        $this->forceFill([
            'access_status' => AccessStatus::Suspended,
            'approved_at' => null,
        ])->save();
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('access_status', AccessStatus::Pending->value);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('access_status', AccessStatus::Active->value);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    /**
     * Panel "admin" hanya untuk super admin. Panel "app" boleh dibuka pengguna
     * yang punya workspace; status persetujuan dicek oleh middleware agar
     * pengguna pending/ditangguhkan bisa melihat halaman status akun.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => (bool) $this->is_super_admin,
            'app' => $this->workspace !== null,
            default => false,
        };
    }
}
