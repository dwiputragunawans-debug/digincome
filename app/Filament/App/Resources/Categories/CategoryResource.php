<?php

namespace App\Filament\App\Resources\Categories;

use App\Enums\AppFeature;
use App\Enums\CategoryType;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Kategori';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Kategori';

    protected static ?string $pluralModelLabel = 'Kategori';

    protected static ?string $recordTitleAttribute = 'name';

    public const ICONS = [
        'heroicon-o-tag' => 'Label',
        'heroicon-o-shopping-cart' => 'Belanja',
        'heroicon-o-shopping-bag' => 'Belanja Besar',
        'heroicon-o-cake' => 'Makanan & Minuman',
        'heroicon-o-truck' => 'Transportasi',
        'heroicon-o-home' => 'Rumah',
        'heroicon-o-bolt' => 'Listrik & Utilitas',
        'heroicon-o-device-phone-mobile' => 'Pulsa & Internet',
        'heroicon-o-heart' => 'Kesehatan',
        'heroicon-o-academic-cap' => 'Pendidikan',
        'heroicon-o-gift' => 'Hadiah & Donasi',
        'heroicon-o-film' => 'Hiburan',
        'heroicon-o-briefcase' => 'Pekerjaan',
        'heroicon-o-banknotes' => 'Gaji',
        'heroicon-o-arrow-trending-up' => 'Investasi',
        'heroicon-o-wallet' => 'Dompet',
        'heroicon-o-credit-card' => 'Kartu Kredit',
        'heroicon-o-receipt-percent' => 'Pajak',
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canUseFeature(AppFeature::Categories);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Kategori')
                    ->description('Kategori membantu merapikan transaksi dan menyusun anggaran.')
                    ->icon('heroicon-o-tag')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Kategori')
                            ->placeholder('Contoh: Makan & Minum')
                            ->required()
                            ->maxLength(60),
                        Select::make('type')
                            ->label('Jenis')
                            ->options(CategoryType::class)
                            ->default(CategoryType::Expense->value)
                            ->required(),
                        Select::make('icon')
                            ->label('Ikon')
                            ->options(self::ICONS)
                            ->default('heroicon-o-tag')
                            ->searchable()
                            ->native(false),
                        ColorPicker::make('color')
                            ->label('Warna')
                            ->default('#10B981')
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->helperText('Kategori nonaktif tidak muncul saat memilih kategori transaksi.')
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
                TextColumn::make('name')
                    ->label('Kategori')
                    ->icon(fn (Category $record): string => $record->icon ?: 'heroicon-o-tag')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->sortable(),
                TextColumn::make('transactions_count')
                    ->label('Transaksi')
                    ->counts('transactions')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('budgets_count')
                    ->label('Anggaran')
                    ->counts('budgets')
                    ->alignCenter()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(CategoryType::class),
            ])
            ->defaultSort('type')
            ->recordActions([
                EditAction::make()
                    ->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->emptyStateHeading('Belum ada kategori')
            ->emptyStateDescription('Tambahkan kategori agar setiap transaksi lebih mudah dilacak.')
            ->emptyStateIcon('heroicon-o-tag');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCategories::route('/'),
        ];
    }
}
