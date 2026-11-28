<?php

namespace App\Filament\App\Resources\Liabilities;

use App\Enums\AppFeature;
use App\Filament\Forms\Components\MoneyInput;
use App\Models\Liability;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LiabilityResource extends Resource
{
    protected static ?string $model = Liability::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Utang';

    protected static string|UnitEnum|null $navigationGroup = 'Kekayaan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Utang';

    protected static ?string $pluralModelLabel = 'Utang';

    protected static ?string $recordTitleAttribute = 'name';

    public const TYPES = [
        'credit_card' => 'Kartu Kredit',
        'loan' => 'Pinjaman',
        'mortgage' => 'KPR',
        'installment' => 'Cicilan',
        'other' => 'Lainnya',
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Liabilities);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Utang')
                    ->description('Catat utang di luar saldo kartu kredit agar kekayaan bersih tetap akurat.')
                    ->icon('heroicon-o-credit-card')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Utang')
                            ->placeholder('Contoh: KPR Rumah, Pinjaman Koperasi')
                            ->required()
                            ->maxLength(120),
                        Select::make('type')
                            ->label('Jenis Utang')
                            ->options(self::TYPES)
                            ->default('other')
                            ->required(),
                        MoneyInput::make('value')
                            ->label('Sisa Utang')
                            ->minValue(0)
                            ->required(),
                        Textarea::make('note')
                            ->label('Catatan (opsional)')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Utang')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => self::TYPES[$state] ?? $state)
                    ->color('danger'),
                TextColumn::make('value')
                    ->label('Sisa Utang')
                    ->alignEnd()
                    ->weight('semibold')
                    ->color('danger')
                    ->formatStateUsing(fn ($state): string => Money::idr((float) $state))
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->date('d M Y')
                    ->toggleable(),
            ])
            ->defaultSort('value', 'desc')
            ->recordActions([
                EditAction::make()
                    ->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->emptyStateHeading('Belum ada utang')
            ->emptyStateDescription('Catat sisa pinjaman atau KPR untuk memantau kekayaan bersih.')
            ->emptyStateIcon('heroicon-o-credit-card');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLiabilities::route('/'),
        ];
    }
}
