<?php

namespace App\Filament\App\Resources\Accounts;

use App\Enums\AccountType;
use App\Enums\AppFeature;
use App\Filament\Forms\Components\MoneyInput;
use App\Models\Account;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    protected static ?string $navigationLabel = 'Rekening';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Rekening';

    protected static ?string $pluralModelLabel = 'Rekening';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Accounts);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Rekening')
                    ->description('Rekening menjadi sumber dana dan tujuan untuk setiap transaksi.')
                    ->icon('heroicon-o-wallet')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Rekening')
                            ->placeholder('Contoh: BCA Tahapan')
                            ->required()
                            ->maxLength(80),
                        Select::make('type')
                            ->label('Jenis Rekening')
                            ->options(AccountType::class)
                            ->default(AccountType::Bank->value)
                            ->required()
                            ->live(),
                        TextInput::make('provider')
                            ->label('Penerbit / Lembaga')
                            ->placeholder('BCA, Mandiri, OVO, Tunai...')
                            ->maxLength(80),
                        MoneyInput::make('initial_balance')
                            ->label('Saldo Awal')
                            ->default(0)
                            ->required()
                            ->helperText(fn (Get $get): string => AccountType::fromState($get('type')) === AccountType::CreditCard
                                ? 'Untuk kartu kredit, isi outstanding/utang berjalan. Saldo positif berarti utang.'
                                : 'Saldo saat mulai memakai Digincome.'),
                        ColorPicker::make('color')
                            ->label('Warna')
                            ->default('#10B981'),
                        TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->numeric()
                            ->default(0)
                            ->helperText('Angka kecil tampil lebih dulu.'),
                        Toggle::make('is_favorite')
                            ->label('Rekening Utama')
                            ->helperText('Rekening utama dipilih otomatis saat mencatat transaksi baru.'),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Rekening')
                    ->description(fn (Account $record): ?string => $record->provider)
                    ->icon(fn (Account $record): string => $record->type->getIcon())
                    ->iconColor(fn (Account $record): string => $record->type->getColor())
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->sortable(),
                TextColumn::make('balance')
                    ->label('Saldo')
                    ->alignEnd()
                    ->weight('semibold')
                    ->state(fn (Account $record): string => Money::idr($record->balance()))
                    ->color(fn (Account $record): string => $record->isLiability() ? 'danger' : 'success')
                    ->description(fn (Account $record): ?string => $record->isLiability() ? 'Utang kartu kredit' : null),
                IconColumn::make('is_favorite')
                    ->label('Utama')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(AccountType::class),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make()
                    ->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus')
                    ->hidden(fn (Account $record): bool => $record->transactions()->exists()),
            ])
            ->emptyStateHeading('Belum ada rekening')
            ->emptyStateDescription('Tambahkan rekening bank, e-wallet, atau dompet tunai untuk mulai mencatat.')
            ->emptyStateIcon('heroicon-o-wallet');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAccounts::route('/'),
        ];
    }
}
