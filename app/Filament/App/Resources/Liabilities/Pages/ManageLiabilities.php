<?php

namespace App\Filament\App\Resources\Liabilities\Pages;

use App\Filament\App\Resources\Liabilities\LiabilityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLiabilities extends ManageRecords
{
    protected static string $resource = LiabilityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Utang')
                ->icon('heroicon-o-plus'),
        ];
    }
}
