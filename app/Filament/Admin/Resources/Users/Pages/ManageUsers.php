<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Admin\Widgets\UserStatsOverview;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        $total = User::query()->where('is_super_admin', false)->count();
        $pending = User::query()->pending()->count();

        return $total.' pengguna terdaftar'
            .($pending > 0 ? ' · '.$pending.' menunggu persetujuan' : ' · semua sudah ditinjau');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageAccess')
                ->label('Atur Hak Akses')
                ->icon('heroicon-o-key')
                ->color('gray')
                ->visible(fn (): bool => User::query()->where('is_super_admin', false)->exists())
                ->modalHeading('Atur Hak Akses Pengguna')
                ->modalDescription('Pilih pengguna untuk mengatur fitur yang boleh dipakai dan status akunnya.')
                ->modalSubmitActionLabel('Buka Pengaturan')
                ->form([
                    Select::make('user_id')
                        ->label('Pilih Pengguna')
                        ->options(fn (): array => User::query()
                            ->where('is_super_admin', false)
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (User $user): array => [
                                $user->id => $user->name.' · '.$user->email,
                            ])
                            ->all())
                        ->searchable()
                        ->required()
                        ->placeholder('Cari nama atau email pengguna'),
                ])
                ->action(fn (array $data) => redirect(
                    ManageUserAccess::getUrl(['record' => $data['user_id']]),
                )),
            CreateAction::make()
                ->label('Tambah Pengguna')
                ->icon('heroicon-o-plus'),
        ];
    }

    /**
     * @return array<int, class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            UserStatsOverview::class,
        ];
    }
}
