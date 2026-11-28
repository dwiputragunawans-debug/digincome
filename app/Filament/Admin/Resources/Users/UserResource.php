<?php

namespace App\Filament\Admin\Resources\Users;

use App\Enums\AccessStatus;
use App\Enums\AppFeature;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Pengguna';

    protected static string|UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Akun Pengguna')
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(80),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(120),
                        TextInput::make('password')
                            ->label('Kata Sandi')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText('Kosongkan bila tidak ingin mengubah kata sandi.'),
                        Select::make('workspace_id')
                            ->label('Workspace')
                            ->relationship('workspace', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Tanpa workspace'),
                        Select::make('access_status')
                            ->label('Status Akses')
                            ->options(AccessStatus::class)
                            ->default(AccessStatus::Active->value)
                            ->required()
                            ->native(false)
                            ->helperText('Registrasi mandiri otomatis berstatus Menunggu Persetujuan.'),
                        Toggle::make('is_super_admin')
                            ->label('Super Admin')
                            ->helperText('Super admin dapat masuk ke panel admin.')
                            ->live()
                            ->columnSpanFull(),
                    ]),
                Section::make('Hak Akses Fitur')
                    ->description('Pilih fitur panel aplikasi yang boleh dipakai pengguna ini. Super admin selalu mendapat semua fitur.')
                    ->icon('heroicon-o-key')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => ! (bool) $get('is_super_admin'))
                    ->schema(array_map(
                        fn (AppFeature $feature): Toggle => Toggle::make("feature_access.{$feature->value}")
                            ->label($feature->getLabel())
                            ->helperText($feature->getDescription())
                            ->formatStateUsing(function ($state, ?User $record) use ($feature): bool {
                                if ($record === null || $record->is_super_admin) {
                                    return true;
                                }

                                if (! is_array($record->feature_access)) {
                                    return true;
                                }

                                return (bool) ($record->feature_access[$feature->value] ?? false);
                            })
                            ->inline(false),
                        AppFeature::cases(),
                    )),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->description(fn (User $record): string => $record->email)
                    ->icon('heroicon-o-user-circle')
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('workspace.name')
                    ->label('Workspace')
                    ->icon('heroicon-o-building-office-2')
                    ->placeholder('Tanpa workspace')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('access_status')
                    ->label('Status Akses')
                    ->badge()
                    ->sortable(),
                TextColumn::make('feature_access')
                    ->label('Hak Akses')
                    ->badge()
                    ->icon('heroicon-o-key')
                    ->getStateUsing(fn (User $record): string => $record->is_super_admin
                        ? 'Semua fitur'
                        : $record->grantedFeatureCount().'/'.count(AppFeature::cases()).' fitur')
                    ->color(fn (User $record): string => $record->hasAllFeatures()
                        ? 'success'
                        : ($record->grantedFeatureCount() === 0 ? 'danger' : 'warning'))
                    ->url(fn (User $record): ?string => $record->is_super_admin
                        ? null
                        : Pages\ManageUserAccess::getUrl(['record' => $record]))
                    ->tooltip(fn (User $record): ?string => $record->is_super_admin
                        ? null
                        : 'Klik untuk mengatur hak akses'),
                TextColumn::make('google_id')
                    ->label('Google')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? 'Terhubung' : 'Email')
                    ->color(fn (?string $state): string => filled($state) ? 'success' : 'gray'),
                IconColumn::make('is_super_admin')
                    ->label('Super Admin')
                    ->boolean(),
                TextColumn::make('licenses_count')
                    ->label('Lisensi')
                    ->counts('licenses')
                    ->badge()
                    ->color('info'),
                TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('approved_at')
                    ->label('Disetujui')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum disetujui')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('access_status')
                    ->label('Status Akses')
                    ->options(AccessStatus::class),
                TernaryFilter::make('is_super_admin')
                    ->label('Super Admin'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('manageAccess')
                    ->label('Atur Hak Akses')
                    ->icon('heroicon-o-key')
                    ->color('gray')
                    ->url(fn (User $record): string => Pages\ManageUserAccess::getUrl(['record' => $record]))
                    ->visible(fn (User $record): bool => ! $record->is_super_admin),
                Action::make('approve')
                    ->label(fn (User $record): string => $record->isSuspended() ? 'Aktifkan Kembali' : 'Setujui Akses')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Buka akses pengguna?')
                    ->modalDescription('Pengguna akan bisa masuk ke dashboard. Hak akses fitur yang sudah diatur tetap berlaku.')
                    ->visible(fn (User $record): bool => ! $record->isApproved() && ! $record->is_super_admin)
                    ->action(function (User $record): void {
                        $record->approve();

                        Notification::make()
                            ->title('Akses pengguna dibuka')
                            ->body($record->email.' sekarang bisa masuk ke dashboard.')
                            ->success()
                            ->send();
                    }),
                Action::make('suspend')
                    ->label('Tangguhkan')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Tangguhkan akses pengguna?')
                    ->modalDescription('Pengguna tetap bisa login, tetapi diarahkan ke halaman status dan tidak bisa membuka fitur dashboard.')
                    ->visible(fn (User $record): bool => $record->isApproved()
                        && ! $record->is_super_admin
                        && $record->id !== auth()->id())
                    ->action(function (User $record): void {
                        $record->suspend();

                        Notification::make()
                            ->title('Akses pengguna ditangguhkan')
                            ->body($record->email.' tidak bisa memakai dashboard.')
                            ->warning()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (User $record): bool => $record->id !== auth()->id()),
            ])
            ->toolbarActions([
                BulkAction::make('approve')
                    ->label('Setujui Akses Terpilih')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui semua pengguna terpilih?')
                    ->modalDescription('Workspace milik pengguna terpilih akan diaktifkan kembali.')
                    ->action(function (Collection $records): void {
                        $records
                            ->reject(fn (User $user): bool => $user->is_super_admin)
                            ->each(fn (User $user) => $user->approve());

                        Notification::make()
                            ->title('Akses pengguna terpilih dibuka')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading('Belum ada pengguna')
            ->emptyStateDescription('Pengguna dibuat saat pendaftaran di panel aplikasi.')
            ->emptyStateIcon('heroicon-o-users');
    }

    public static function getNavigationBadge(): ?string
    {
        $total = User::query()->where('is_super_admin', false)->count();

        return $total > 0 ? (string) $total : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return User::query()->pending()->exists() ? 'warning' : 'info';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        $pending = User::query()->pending()->count();

        return $pending > 0
            ? $pending.' pengguna menunggu persetujuan'
            : 'Total pengguna terdaftar';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageUsers::route('/'),
            'access' => Pages\ManageUserAccess::route('/{record}/access'),
        ];
    }
}
