<?php

namespace App\Filament\App\Resources\ScheduledTransactions\Pages;

use App\Filament\App\Resources\ScheduledTransactions\ScheduledTransactionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageScheduledTransactions extends ManageRecords
{
    protected static string $resource = ScheduledTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Transaksi Rutin')
                ->icon('heroicon-o-plus'),
        ];
    }
}
