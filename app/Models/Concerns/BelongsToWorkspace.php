<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Mengisolasi setiap data keuangan berdasarkan workspace pengguna yang login.
 * Super admin (tanpa workspace) tidak akan melihat data keuangan siapa pun.
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $builder): void {
            $workspaceId = Auth::user()?->workspace_id;

            if ($workspaceId) {
                $builder->where(
                    $builder->getModel()->qualifyColumn('workspace_id'),
                    $workspaceId,
                );
            }
        });

        static::creating(function (Model $model): void {
            if (blank($model->workspace_id)) {
                $model->workspace_id = Auth::user()?->workspace_id;
            }
        });
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function scopeForWorkspace(Builder $query, Workspace|int $workspace): Builder
    {
        return $query
            ->withoutGlobalScope('workspace')
            ->where(
                $query->getModel()->qualifyColumn('workspace_id'),
                $workspace instanceof Workspace ? $workspace->getKey() : $workspace,
            );
    }
}
