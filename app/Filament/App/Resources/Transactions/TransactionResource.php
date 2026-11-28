<?php

namespace App\Filament\App\Resources\Transactions;

use App\Enums\AppFeature;
use App\Enums\CategoryType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Filament\Forms\Components\MoneyInput;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationLabel = 'Transaksi';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Transaksi';

    protected static ?string $pluralModelLabel = 'Transaksi';

    protected static ?string $recordTitleAttribute = 'description';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Transactions);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Transaksi')
                    ->description('Catat pemasukan, pengeluaran, atau transfer antar rekening.')
                    ->icon('heroicon-o-banknotes')
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->label('Jenis Transaksi')
                            ->options(TransactionType::class)
                            ->default(TransactionType::Expense->value)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('category_id', null)),
                        DatePicker::make('date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat('d M Y'),
                        TextInput::make('description')
                            ->label('Deskripsi')
                            ->placeholder('Contoh: Makan siang di kafe')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        MoneyInput::make('amount')
                            ->label('Nominal')
                            ->minValue(1)
                            ->required()
                            ->helperText(fn (Get $get): string => TransactionType::fromState($get('type')) === TransactionType::Transfer
                                ? 'Nominal yang dipindahkan dari rekening asal ke rekening tujuan. Titik ribuan otomatis.'
                                : 'Titik ribuan otomatis, contoh: 10.000.'),
                        Select::make('account_id')
                            ->label(fn (Get $get): string => TransactionType::fromState($get('type')) === TransactionType::Transfer ? 'Dari Rekening' : 'Rekening')
                            ->options(fn (): array => Account::query()
                                ->where('is_active', true)
                                ->orderBy('sort_order')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->default(fn (): ?int => Account::query()->where('is_favorite', true)->value('id'))
                            ->searchable()
                            ->required(),
                        Select::make('to_account_id')
                            ->label('Ke Rekening')
                            ->options(fn (): array => Account::query()
                                ->where('is_active', true)
                                ->orderBy('sort_order')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->visible(fn (Get $get): bool => TransactionType::fromState($get('type')) === TransactionType::Transfer)
                            ->required(fn (Get $get): bool => TransactionType::fromState($get('type')) === TransactionType::Transfer)
                            ->different('account_id'),
                        Select::make('category_id')
                            ->label('Kategori')
                            ->options(fn (Get $get): array => Category::query()
                                ->where('type', TransactionType::fromState($get('type')) === TransactionType::Income
                                    ? CategoryType::Income->value
                                    : CategoryType::Expense->value)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->visible(fn (Get $get): bool => TransactionType::fromState($get('type')) !== TransactionType::Transfer)
                            ->required(fn (Get $get): bool => TransactionType::fromState($get('type')) !== TransactionType::Transfer),
                        Select::make('status')
                            ->label('Status')
                            ->options(TransactionStatus::class)
                            ->default(TransactionStatus::Completed->value)
                            ->required(),
                        Textarea::make('note')
                            ->label('Catatan (opsional)')
                            ->rows(2)
                            ->columnSpanFull(),
                        FileUpload::make('attachment_path')
                            ->label('Lampiran / Struk (opsional)')
                            ->disk('public')
                            ->directory('receipts')
                            ->image()
                            ->maxSize(2048)
                            ->columnSpanFull(),
                    ]),
            ])
            // Halaman create/edit memakai satu kolom supaya section mengisi
            // seluruh lebar konten; jumlah kolom field diatur di dalam Section.
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->description(fn (Transaction $record): string => $record->isTransfer()
                        ? 'Transfer antar rekening'
                        : ($record->category?->name ?? 'Tanpa kategori'))
                    ->searchable()
                    ->wrap()
                    ->weight('medium')
                    ->icon(fn (Transaction $record): string => $record->isTransfer()
                        ? 'heroicon-o-arrows-right-left'
                        : ($record->category?->icon ?: ($record->isIncome() ? 'heroicon-o-arrow-down-left' : 'heroicon-o-arrow-up-right')))
                    ->iconColor(fn (Transaction $record): string => match (true) {
                        $record->isIncome() => 'success',
                        $record->isExpense() => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('account.name')
                    ->label('Rekening')
                    ->description(fn (Transaction $record): ?string => $record->isTransfer()
                        ? '→ '.($record->toAccount?->name ?? '-')
                        : null)
                    ->searchable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->alignEnd()
                    ->weight('semibold')
                    ->formatStateUsing(fn ($state, Transaction $record): string => ($record->isIncome() ? '+' : ($record->isExpense() ? '-' : '')).Money::idr((float) $state))
                    ->color(fn (Transaction $record): string => match (true) {
                        $record->isIncome() => 'success',
                        $record->isExpense() => 'danger',
                        default => 'info',
                    })
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(TransactionType::class)
                    ->multiple(),
                SelectFilter::make('account_id')
                    ->label('Rekening')
                    ->relationship('account', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(TransactionStatus::class),
                Filter::make('date_range')
                    ->label('Periode')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari Tanggal')
                            ->native(false),
                        DatePicker::make('until')
                            ->label('Sampai Tanggal')
                            ->native(false),
                    ])
                    ->columns(2)
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date));
                    }),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([
                EditAction::make()
                    ->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Hapus terpilih'),
                ]),
            ])
            ->emptyStateHeading('Belum ada transaksi')
            ->emptyStateDescription('Mulai catat pemasukan dan pengeluaran pertamamu untuk melihat ringkasannya di sini.')
            ->emptyStateIcon('heroicon-o-banknotes');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'create' => Pages\CreateTransaction::route('/create'),
            'edit' => Pages\EditTransaction::route('/{record}/edit'),
        ];
    }
}
