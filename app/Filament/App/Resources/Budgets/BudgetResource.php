<?php

namespace App\Filament\App\Resources\Budgets;

use App\Enums\AppFeature;
use App\Enums\CategoryType;
use App\Enums\TransactionStatus;
use App\Filament\Forms\Components\MoneyInput;
use App\Models\Budget;
use App\Models\Category;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BudgetResource extends Resource
{
    protected static ?string $model = Budget::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationLabel = 'Anggaran';

    protected static string|UnitEnum|null $navigationGroup = 'Perencanaan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Anggaran';

    protected static ?string $pluralModelLabel = 'Anggaran';

    public const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private static function spentFor(Budget $budget): float
    {
        return (float) $budget->category
            ?->transactions()
            ->where('status', TransactionStatus::Completed)
            ->whereYear('date', $budget->year)
            ->whereMonth('date', $budget->month)
            ->sum('amount');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Budgets);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Rencana Anggaran')
                    ->description('Tentukan batas pengeluaran per kategori untuk satu bulan.')
                    ->icon('heroicon-o-calculator')
                    ->columns(2)
                    ->schema([
                        Select::make('category_id')
                            ->label('Kategori Pengeluaran')
                            ->options(fn (): array => Category::query()
                                ->where('type', CategoryType::Expense->value)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->columnSpanFull(),
                        MoneyInput::make('amount')
                            ->label('Batas Anggaran')
                            ->minValue(1)
                            ->required()
                            ->helperText('Nominal maksimal pengeluaran untuk kategori ini dalam sebulan.'),
                        Select::make('month')
                            ->label('Bulan')
                            ->options(self::MONTHS)
                            ->default((int) now()->month)
                            ->required(),
                        TextInput::make('year')
                            ->label('Tahun')
                            ->numeric()
                            ->default((int) now()->year)
                            ->minValue(2000)
                            ->maxValue(2100)
                            ->required(),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->icon(fn (Budget $record): string => $record->category?->icon ?: 'heroicon-o-tag')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('month')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state, Budget $record): string => (self::MONTHS[(int) $state] ?? $state).' '.$record->year)
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Batas')
                    ->alignEnd()
                    ->formatStateUsing(fn ($state): string => Money::idr((float) $state))
                    ->weight('semibold'),
                TextColumn::make('spent')
                    ->label('Terpakai')
                    ->alignEnd()
                    ->state(fn (Budget $record): string => Money::idr(self::spentFor($record)))
                    ->description(function (Budget $record): string {
                        $limit = (float) $record->amount;
                        $percentage = $limit > 0 ? (self::spentFor($record) / $limit) * 100 : 0;

                        return number_format($percentage, 0, ',', '.').'% dari batas';
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(function (Budget $record): string {
                        $limit = (float) $record->amount;
                        $percentage = $limit > 0 ? (self::spentFor($record) / $limit) * 100 : 0;

                        return match (true) {
                            $percentage >= 100 => 'Melebihi Batas',
                            $percentage >= 90 => 'Mendekati Batas',
                            $percentage >= 70 => 'Perlu Perhatian',
                            default => 'Aman',
                        };
                    })
                    ->color(function (Budget $record): string {
                        $limit = (float) $record->amount;
                        $percentage = $limit > 0 ? (self::spentFor($record) / $limit) * 100 : 0;

                        return match (true) {
                            $percentage >= 100 => 'danger',
                            $percentage >= 70 => 'warning',
                            default => 'success',
                        };
                    }),
            ])
            ->filters([
                SelectFilter::make('month')
                    ->label('Bulan')
                    ->options(self::MONTHS),
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->defaultSort(fn ($query) => $query->orderByDesc('year')->orderByDesc('month'))
            ->recordActions([
                EditAction::make()
                    ->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->emptyStateHeading('Belum ada anggaran')
            ->emptyStateDescription('Buat anggaran bulanan per kategori agar pengeluaran lebih terkendali.')
            ->emptyStateIcon('heroicon-o-calculator');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBudgets::route('/'),
        ];
    }
}
