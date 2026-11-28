<?php

namespace App\Filament\App\Resources\Assets;

use App\Enums\AppFeature;
use App\Filament\Forms\Components\MoneyInput;
use App\Models\Asset;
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

class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationLabel = 'Aset';

    protected static string|UnitEnum|null $navigationGroup = 'Kekayaan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Aset';

    protected static ?string $pluralModelLabel = 'Aset';

    protected static ?string $recordTitleAttribute = 'name';

    public const TYPES = [
        'property' => 'Properti',
        'vehicle' => 'Kendaraan',
        'investment' => 'Investasi',
        'valuables' => 'Barang Berharga',
        'other' => 'Lainnya',
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Assets);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Aset')
                    ->description('Catat aset non-tunai agar nilai kekayaan bersih lebih akurat.')
                    ->icon('heroicon-o-home-modern')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Aset')
                            ->placeholder('Contoh: Rumah, Motor, Reksa Dana')
                            ->required()
                            ->maxLength(120),
                        Select::make('type')
                            ->label('Jenis Aset')
                            ->options(self::TYPES)
                            ->default('other')
                            ->required(),
                        MoneyInput::make('value')
                            ->label('Nilai Saat Ini')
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
                    ->label('Aset')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => self::TYPES[$state] ?? $state)
                    ->color('info'),
                TextColumn::make('value')
                    ->label('Nilai')
                    ->alignEnd()
                    ->weight('semibold')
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
            ->emptyStateHeading('Belum ada aset')
            ->emptyStateDescription('Catat properti, kendaraan, atau investasi untuk memantau kekayaan bersih.')
            ->emptyStateIcon('heroicon-o-home-modern');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAssets::route('/'),
        ];
    }
}
