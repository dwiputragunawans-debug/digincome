<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppFeature;
use App\Filament\App\Resources\Transactions\TransactionResource;
use App\Filament\App\Widgets\Concerns\InteractsWithDashboardMonth;
use App\Models\Transaction;
use App\Services\FinanceService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentTransactionsTable extends TableWidget
{
    use InteractsWithDashboardMonth;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 12;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Transactions);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(app(FinanceService::class)->recentTransactionsQuery(6, $this->selectedMonth()))
            ->heading('Transaksi Terbaru')
            ->description('Enam transaksi terakhir pada '.$this->selectedMonthLabel().'.')
            ->headerActions([
                Action::make('viewAll')
                    ->label('Lihat semua')
                    ->icon('heroicon-o-arrow-right')
                    ->link()
                    ->url(TransactionResource::getUrl('index')),
            ])
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d M Y'),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->description(fn (Transaction $record): string => $record->isTransfer()
                        ? 'Transfer ke '.($record->toAccount?->name ?? '-')
                        : ($record->category?->name ?? 'Tanpa kategori'))
                    ->icon(fn (Transaction $record): string => $record->isTransfer()
                        ? 'heroicon-o-arrows-right-left'
                        : ($record->category?->icon ?: ($record->isIncome() ? 'heroicon-o-arrow-down-left' : 'heroicon-o-arrow-up-right')))
                    ->iconColor(fn (Transaction $record): string => match (true) {
                        $record->isIncome() => 'success',
                        $record->isExpense() => 'danger',
                        default => 'info',
                    })
                    ->weight('medium'),
                TextColumn::make('account.name')
                    ->label('Rekening')
                    ->toggleable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->alignEnd()
                    ->weight('semibold')
                    ->formatStateUsing(fn ($state, Transaction $record): string => ($record->isIncome() ? '+' : ($record->isExpense() ? '-' : '')).Money::idr((float) $state))
                    ->color(fn (Transaction $record): string => match (true) {
                        $record->isIncome() => 'success',
                        $record->isExpense() => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->defaultSort('date', 'desc')
            ->paginated(false)
            ->recordUrl(fn (Transaction $record): string => TransactionResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Belum ada transaksi')
            ->emptyStateDescription('Belum ada transaksi pada '.$this->selectedMonthLabel().'.')
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateActions([
                Action::make('create')
                    ->label('Tambah Transaksi')
                    ->icon('heroicon-o-plus')
                    ->url(TransactionResource::getUrl('create')),
            ]);
    }
}
