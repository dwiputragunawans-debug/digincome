<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Resources\Workspaces\WorkspaceResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?int $navigationSort = -10;

    public function getHeading(): string|Htmlable|null
    {
        return 'Ringkasan Platform';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Pantau workspace, lisensi, dan pengguna Digincome per '
            .now()->locale('id')->translatedFormat('F Y').'.';
    }

    public function getColumns(): int|array
    {
        return 12;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageWorkspaces')
                ->label('Kelola Workspace')
                ->icon('heroicon-o-building-office-2')
                ->url(WorkspaceResource::getUrl('index')),
        ];
    }
}
