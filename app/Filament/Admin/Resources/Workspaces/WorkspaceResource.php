<?php

namespace App\Filament\Admin\Resources\Workspaces;

use App\Models\License;
use App\Models\Workspace;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class WorkspaceResource extends Resource
{
    protected static ?string $model = Workspace::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Workspace';

    protected static string|UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Workspace';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Workspace')
                    ->description('Workspace adalah ruang kerja keuangan milik satu pengguna.')
                    ->icon('heroicon-o-building-office-2')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Workspace')
                            ->required()
                            ->maxLength(80),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->maxLength(80)
                            ->unique(ignoreRecord: true)
                            ->helperText('Dibuat otomatis dari nama bila dikosongkan.'),
                        Select::make('plan')
                            ->label('Paket')
                            ->options([
                                'free' => 'Gratis',
                                'lifetime' => 'Lifetime',
                            ])
                            ->default('free')
                            ->required()
                            ->native(false),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->helperText('Workspace nonaktif tidak bisa diakses penggunanya.')
                            ->default(true),
                        DateTimePicker::make('licensed_at')
                            ->label('Tanggal Lisensi')
                            ->seconds(false),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Workspace')
                    ->description(fn (Workspace $record): string => $record->slug)
                    ->icon('heroicon-o-building-office-2')
                    ->searchable(['name', 'slug'])
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('users_count')
                    ->label('Pengguna')
                    ->counts('users')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('transactions_count')
                    ->label('Transaksi')
                    ->counts('transactions')
                    ->badge()
                    ->color('info')
                    ->toggleable(),
                TextColumn::make('plan')
                    ->label('Paket')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'lifetime' ? 'Lifetime' : 'Gratis')
                    ->color(fn (string $state): string => $state === 'lifetime' ? 'success' : 'gray')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('licensed_at')
                    ->label('Lisensi')
                    ->date('d M Y')
                    ->placeholder('Belum ada')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('plan')
                    ->label('Paket')
                    ->options([
                        'free' => 'Gratis',
                        'lifetime' => 'Lifetime',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('grantLicense')
                    ->label('Berikan Lisensi')
                    ->icon('heroicon-o-key')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Berikan lisensi lifetime?')
                    ->modalDescription('Workspace akan diubah ke paket lifetime dan lisensi aktif dibuat otomatis.')
                    ->visible(fn (Workspace $record): bool => $record->plan !== 'lifetime')
                    ->action(function (Workspace $record): void {
                        $record->update([
                            'plan' => 'lifetime',
                            'is_active' => true,
                            'licensed_at' => now(),
                        ]);

                        License::create([
                            'workspace_id' => $record->id,
                            'user_id' => $record->users()->value('id'),
                            'key' => 'DIGI-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4)),
                            'package' => 'lifetime',
                            'amount' => config('digincome.price', 149000),
                            'status' => 'active',
                            'activated_at' => now(),
                            'note' => 'Diberikan oleh admin melalui panel admin.',
                        ]);

                        Notification::make()
                            ->title('Lisensi berhasil diberikan')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Workspace $record): bool => $record->users()->doesntExist()),
            ])
            ->emptyStateHeading('Belum ada workspace')
            ->emptyStateDescription('Workspace dibuat otomatis saat pengguna mendaftar di panel aplikasi.')
            ->emptyStateIcon('heroicon-o-building-office-2');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageWorkspaces::route('/'),
        ];
    }
}
