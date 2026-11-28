<?php

namespace App\Filament\Admin\Resources\Licenses;

use App\Filament\Forms\Components\MoneyInput;
use App\Models\License;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class LicenseResource extends Resource
{
    protected static ?string $model = License::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = 'Lisensi';

    protected static string|UnitEnum|null $navigationGroup = 'Lisensi';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Lisensi';

    protected static ?string $recordTitleAttribute = 'key';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pemilik Lisensi')
                    ->icon('heroicon-o-user-circle')
                    ->columns(2)
                    ->schema([
                        Select::make('workspace_id')
                            ->label('Workspace')
                            ->relationship('workspace', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('user_id')
                            ->label('Pengguna')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload(),
                    ]),
                Section::make('Detail Lisensi')
                    ->icon('heroicon-o-key')
                    ->columns(2)
                    ->schema([
                        TextInput::make('key')
                            ->label('Kode Lisensi')
                            ->default(fn (): string => self::generateKey())
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(40),
                        Select::make('package')
                            ->label('Paket')
                            ->options([
                                'lifetime' => 'Lifetime',
                            ])
                            ->default('lifetime')
                            ->required()
                            ->native(false),
                        MoneyInput::make('amount')
                            ->label('Nominal')
                            ->default(fn (): int => (int) config('digincome.price', 149000))
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'pending' => 'Menunggu Pembayaran',
                                'active' => 'Aktif',
                                'expired' => 'Kedaluwarsa',
                                'revoked' => 'Dicabut',
                            ])
                            ->default('pending')
                            ->required()
                            ->native(false),
                        DateTimePicker::make('activated_at')
                            ->label('Diaktifkan Pada')
                            ->seconds(false),
                        Textarea::make('note')
                            ->label('Catatan')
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
                TextColumn::make('key')
                    ->label('Kode Lisensi')
                    ->copyable()
                    ->copyMessage('Kode lisensi disalin')
                    ->icon('heroicon-o-key')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('workspace.name')
                    ->label('Workspace')
                    ->icon('heroicon-o-building-office-2')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('package')
                    ->label('Paket')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->alignEnd()
                    ->formatStateUsing(fn ($state): string => Money::idr($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (License $record): string => $record->statusLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending' => 'warning',
                        'expired' => 'gray',
                        'revoked' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('activated_at')
                    ->label('Diaktifkan')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum aktif')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Menunggu Pembayaran',
                        'active' => 'Aktif',
                        'expired' => 'Kedaluwarsa',
                        'revoked' => 'Dicabut',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('activate')
                    ->label('Aktifkan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (License $record): bool => $record->status !== 'active')
                    ->action(function (License $record): void {
                        $record->update([
                            'status' => 'active',
                            'activated_at' => now(),
                        ]);

                        $record->workspace?->update([
                            'plan' => 'lifetime',
                            'is_active' => true,
                            'licensed_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Lisensi diaktifkan')
                            ->body('Workspace '.$record->workspace?->name.' kini memakai paket lifetime.')
                            ->success()
                            ->send();
                    }),
                Action::make('revoke')
                    ->label('Cabut')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (License $record): bool => $record->status === 'active')
                    ->action(function (License $record): void {
                        $record->update(['status' => 'revoked']);

                        $record->workspace?->update(['plan' => 'free']);

                        Notification::make()
                            ->title('Lisensi dicabut')
                            ->warning()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Belum ada lisensi')
            ->emptyStateDescription('Lisensi dibuat saat pembayaran dikonfirmasi atau diberikan manual oleh admin.')
            ->emptyStateIcon('heroicon-o-key');
    }

    public static function generateKey(): string
    {
        return 'DIGI-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLicenses::route('/'),
        ];
    }
}
