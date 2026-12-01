<?php

namespace App\Filament\App\Pages;

use App\Enums\AppFeature;
use App\Filament\App\Resources\Transactions\TransactionResource;
use App\Services\FinanceService;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?int $navigationSort = -10;

    public function getHeading(): string|Htmlable|null
    {
        return 'Ringkasan Keuangan';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Selamat datang kembali, '.auth()->user()?->name.'. Ini ringkasan keuanganmu per '
            .Period::label($this->selectedMonth()).'.';
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->schema([
                    Select::make('month')
                        ->label('Periode')
                        ->options(fn (): array => app(FinanceService::class)
                            ->availableMonths($this->filters['month'] ?? null))
                        ->default(Period::value(CarbonImmutable::now()))
                        ->selectablePlaceholder(false)
                        ->prefixIcon('heroicon-o-calendar-days')
                        ->helperText('Pilih bulan untuk melihat pemasukan, pengeluaran, dan anggaran bulan tersebut.'),
                ])
                ->columns([
                    'default' => 1,
                    'md' => 2,
                ])
                ->columnSpanFull(),
        ]);
    }

    protected function selectedMonth(): CarbonImmutable
    {
        return Period::month($this->filters['month'] ?? null);
    }

    public function getColumns(): int|array
    {
        return 12;
    }

    public function content(Schema $schema): Schema
    {
        $locked = auth()->user()?->lockedFeatures() ?? [];

        if ($locked === []) {
            return parent::content($schema);
        }

        return $schema->components([
            Callout::make('Sebagian fitur terkunci')
                ->description('Admin belum mengaktifkan: '
                    .implode(', ', array_map(fn (AppFeature $feature): string => $feature->getLabel(), $locked))
                    .'. Buka menu Pengaturan → Hak Akses untuk melihat status izin.')
                ->color('warning')
                ->icon('heroicon-o-lock-closed'),
            ...parent::content($schema)->getComponents(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createTransaction')
                ->label('Tambah Transaksi')
                ->icon('heroicon-o-plus')
                ->url(TransactionResource::getUrl('create'))
                ->color('primary')
                ->visible(fn (): bool => (bool) auth()->user()?->canUseFeature(AppFeature::Transactions)),
        ];
    }
}
