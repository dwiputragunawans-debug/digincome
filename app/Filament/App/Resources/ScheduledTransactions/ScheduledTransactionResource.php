<?php

namespace App\Filament\App\Resources\ScheduledTransactions;

use App\Enums\AppFeature;
use App\Enums\CategoryType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Filament\Forms\Components\MoneyInput;
use App\Models\Account;
use App\Models\Category;
use App\Models\ScheduledTransaction;
use App\Models\Transaction;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ScheduledTransactionResource extends Resource
{
    protected static ?string $model = ScheduledTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationLabel = 'Transaksi Rutin';

    protected static string|UnitEnum|null $navigationGroup = 'Perencanaan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Transaksi Rutin';

    protected static ?string $pluralModelLabel = 'Transaksi Rutin';

    protected static ?string $recordTitleAttribute = 'description';

    public const FREQUENCIES = [
        'daily' => 'Harian',
        'weekly' => 'Mingguan',
        'monthly' => 'Bulanan',
        'yearly' => 'Tahunan',
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::ScheduledTransactions);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Transaksi Rutin')
                    ->description('Catat tagihan atau pemasukan berulang dan wujudkan menjadi transaksi saat jatuh tempo.')
                    ->icon('heroicon-o-arrow-path-rounded-square')
                    ->columns(2)
                    ->schema([
                        TextInput::make('description')
                            ->label('Deskripsi')
                            ->placeholder('Contoh: Langganan Spotify')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label('Jenis')
                            ->options([
                                TransactionType::Income->value => 'Pemasukan',
                                TransactionType::Expense->value => 'Pengeluaran',
                            ])
                            ->default(TransactionType::Expense->value)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('category_id', null)),
                        MoneyInput::make('amount')
                            ->label('Nominal')
                            ->minValue(1)
                            ->required(),
                        Select::make('account_id')
                            ->label('Rekening')
                            ->options(fn (): array => Account::query()
                                ->where('is_active', true)
                                ->orderBy('sort_order')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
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
                            ->required(),
                        Select::make('frequency')
                            ->label('Frekuensi')
                            ->options(self::FREQUENCIES)
                            ->default('monthly')
                            ->required(),
                        DatePicker::make('next_date')
                            ->label('Jatuh Tempo Berikutnya')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat('d M Y'),
                        Textarea::make('note')
                            ->label('Catatan (opsional)')
                            ->rows(2)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('description')
                    ->label('Transaksi Rutin')
                    ->description(fn (ScheduledTransaction $record): string => $record->category?->name ?? '-')
                    ->icon(fn (ScheduledTransaction $record): string => $record->type->getIcon())
                    ->iconColor(fn (ScheduledTransaction $record): string => $record->type->getColor())
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->alignEnd()
                    ->weight('semibold')
                    ->formatStateUsing(fn ($state, ScheduledTransaction $record): string => ($record->type === TransactionType::Income ? '+' : '-').Money::idr((float) $state))
                    ->color(fn (ScheduledTransaction $record): string => $record->type->getColor()),
                TextColumn::make('frequency')
                    ->label('Frekuensi')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => self::FREQUENCIES[$state] ?? $state)
                    ->color('gray'),
                TextColumn::make('next_date')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->sortable()
                    ->color(fn (ScheduledTransaction $record): string => $record->next_date?->isPast() ? 'danger' : 'gray'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('next_date')
            ->recordActions([
                Action::make('realize')
                    ->label('Wujudkan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Wujudkan transaksi rutin?')
                    ->modalDescription(fn (ScheduledTransaction $record): string => 'Transaksi "'.$record->description.'" sebesar '.Money::idr((float) $record->amount).' akan dicatat hari ini dan jadwal berikutnya diperbarui.')
                    ->action(function (ScheduledTransaction $record): void {
                        Transaction::create([
                            'account_id' => $record->account_id,
                            'category_id' => $record->category_id,
                            'type' => $record->type,
                            'description' => $record->description,
                            'amount' => $record->amount,
                            'date' => now()->toDateString(),
                            'time' => now()->format('H:i'),
                            'status' => TransactionStatus::Completed,
                            'note' => $record->note,
                        ]);

                        $next = $record->next_date?->copy() ?? now();

                        $record->update([
                            'next_date' => match ($record->frequency) {
                                'daily' => $next->addDay(),
                                'weekly' => $next->addWeek(),
                                'yearly' => $next->addYearNoOverflow(),
                                default => $next->addMonthNoOverflow(),
                            },
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Transaksi berhasil dicatat')
                            ->body('Jadwal berikutnya: '.$record->refresh()->next_date?->translatedFormat('d F Y'))
                            ->send();
                    }),
                EditAction::make()
                    ->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->emptyStateHeading('Belum ada transaksi rutin')
            ->emptyStateDescription('Tambahkan langganan atau tagihan bulanan agar tidak terlewat.')
            ->emptyStateIcon('heroicon-o-arrow-path-rounded-square');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageScheduledTransactions::route('/'),
        ];
    }
}
