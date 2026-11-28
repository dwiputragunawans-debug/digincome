<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Transaction extends Model
{
    use BelongsToWorkspace, HasFactory;

    protected $fillable = [
        'workspace_id',
        'user_id',
        'account_id',
        'to_account_id',
        'category_id',
        'type',
        'description',
        'amount',
        'date',
        'time',
        'status',
        'note',
        'attachment_path',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction): void {
            if (blank($transaction->user_id)) {
                $transaction->user_id = auth()->id();
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function signedAmount(): Attribute
    {
        return Attribute::get(fn (): float => match ($this->type) {
            TransactionType::Income => (float) $this->amount,
            TransactionType::Expense => -1 * (float) $this->amount,
            TransactionType::Transfer => 0.0,
        });
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', TransactionStatus::Completed);
    }

    public function scopeBetweenDates(Builder $query, Carbon|string $start, Carbon|string $end): Builder
    {
        return $query->whereBetween('date', [
            $start instanceof Carbon ? $start->toDateString() : $start,
            $end instanceof Carbon ? $end->toDateString() : $end,
        ]);
    }

    public function scopeIncome(Builder $query): Builder
    {
        return $query->where('type', TransactionType::Income);
    }

    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('type', TransactionType::Expense);
    }

    public function isIncome(): bool
    {
        return $this->type === TransactionType::Income;
    }

    public function isExpense(): bool
    {
        return $this->type === TransactionType::Expense;
    }

    public function isTransfer(): bool
    {
        return $this->type === TransactionType::Transfer;
    }
}
