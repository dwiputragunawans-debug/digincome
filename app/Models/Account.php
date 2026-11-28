<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Models\Concerns\BelongsToWorkspace;
use App\Services\FinanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'name',
        'type',
        'provider',
        'initial_balance',
        'color',
        'is_favorite',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'initial_balance' => 'decimal:2',
            'is_favorite' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transaction::class, 'to_account_id');
    }

    public function scheduledTransactions(): HasMany
    {
        return $this->hasMany(ScheduledTransaction::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isLiability(): bool
    {
        return $this->type->isLiability();
    }

    /**
     * Saldo berjalan: saldo awal + seluruh transaksi selesai.
     */
    public function balance(): float
    {
        return app(FinanceService::class)->accountBalance($this);
    }
}
