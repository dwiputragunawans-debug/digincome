<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Enums\AppFeature;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Contracts\Support\Htmlable;

class ManageUserAccess extends Page
{
    use InteractsWithRecord;

    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Hak Akses Fitur';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_if($this->getUserRecord()->is_super_admin, 404);

        $this->fillForm();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Atur fitur dan status akun pengguna. Fitur yang dimatikan tidak muncul di menu dan tidak bisa dibuka lewat URL.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make(fn (): string => $this->getUserRecord()->name.' · '.$this->getUserRecord()->email)
                    ->description(fn (): string => implode(' · ', [
                        'Status: '.$this->getUserRecord()->access_status->getLabel(),
                        'Terdaftar: '.($this->getUserRecord()->created_at?->locale('id')->translatedFormat('d M Y H:i') ?? '-'),
                        'Workspace: '.($this->getUserRecord()->workspace?->name ?? 'belum ada'),
                        'Fitur aktif: '.$this->getUserRecord()->grantedFeatureCount().' dari '.count(AppFeature::cases()),
                    ]))
                    ->color(fn (): string => match (true) {
                        $this->getUserRecord()->isPending() => 'warning',
                        $this->getUserRecord()->isSuspended() => 'danger',
                        $this->getUserRecord()->hasAllFeatures() => 'success',
                        default => 'warning',
                    })
                    ->icon('heroicon-o-user-circle'),
                Callout::make('Akun masih menunggu persetujuan')
                    ->description('Atur fitur yang diizinkan terlebih dahulu, lalu klik "Setujui Akun" di kanan atas. Selama belum disetujui, pengguna belum bisa masuk ke panel aplikasi.')
                    ->color('warning')
                    ->icon('heroicon-o-clock')
                    ->visible(fn (): bool => $this->getUserRecord()->isPending()),
                Callout::make('Akses akun sedang ditangguhkan')
                    ->description('Pengguna tetap bisa login, tetapi diarahkan ke halaman status. Klik "Aktifkan Kembali" untuk membuka aksesnya.')
                    ->color('danger')
                    ->icon('heroicon-o-no-symbol')
                    ->visible(fn (): bool => $this->getUserRecord()->isSuspended()),
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Simpan Hak Akses')
                                ->icon('heroicon-o-check')
                                ->submit('save'),
                        ])->alignment(Alignment::End),
                    ]),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (AppFeature::grouped() as $group => $features) {
            $sections[] = Section::make($group)
                ->icon(AppFeature::groupIcon($group))
                ->columns(2)
                ->schema(array_map(
                    fn (AppFeature $feature): Toggle => Toggle::make("features.{$feature->value}")
                        ->label($feature->getLabel())
                        ->helperText($feature->getDescription())
                        ->onColor('success')
                        ->offColor('danger')
                        ->inline(false),
                    $features,
                ));
        }

        return $schema
            ->components($sections)
            ->statePath('data');
    }

    public function save(): void
    {
        if ($this->getUserRecord()->is_super_admin) {
            Notification::make()
                ->title('Super admin selalu punya semua fitur')
                ->warning()
                ->send();

            return;
        }

        $data = $this->form->getState();
        $features = $data['features'] ?? [];

        $enabled = [];

        foreach (AppFeature::cases() as $feature) {
            if ((bool) ($features[$feature->value] ?? false)) {
                $enabled[] = $feature->value;
            }
        }

        $this->getUserRecord()->setFeatureAccess($enabled);

        $this->fillForm();

        Notification::make()
            ->title('Hak akses fitur disimpan')
            ->body($this->getUserRecord()->email.' sekarang bisa memakai '
                .$this->getUserRecord()->grantedFeatureCount().' dari '.count(AppFeature::cases()).' fitur.')
            ->success()
            ->send();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label(fn (): string => $this->getUserRecord()->isSuspended() ? 'Aktifkan Kembali' : 'Setujui Akun')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading(fn (): string => $this->getUserRecord()->isSuspended()
                    ? 'Aktifkan kembali akun pengguna?'
                    : 'Setujui akun pengguna?')
                ->modalDescription('Pengguna akan bisa masuk ke panel aplikasi. Hak akses fitur yang sedang dipilih tetap berlaku.')
                ->visible(fn (): bool => ! $this->getUserRecord()->isApproved())
                ->action(function (): void {
                    $this->getUserRecord()->approve();
                    $this->fillForm();

                    Notification::make()
                        ->title('Akses pengguna dibuka')
                        ->body($this->getUserRecord()->email.' sekarang bisa masuk ke panel aplikasi.')
                        ->success()
                        ->send();
                }),
            Action::make('suspend')
                ->label('Tangguhkan')
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Tangguhkan akses pengguna?')
                ->modalDescription('Pengguna tetap bisa login, tetapi diarahkan ke halaman status dan tidak bisa membuka fitur panel aplikasi.')
                ->visible(fn (): bool => $this->getUserRecord()->isApproved())
                ->action(function (): void {
                    $this->getUserRecord()->suspend();

                    Notification::make()
                        ->title('Akses pengguna ditangguhkan')
                        ->body($this->getUserRecord()->email.' tidak bisa memakai panel aplikasi.')
                        ->warning()
                        ->send();
                }),
            Action::make('switchUser')
                ->label('Pilih Pengguna')
                ->icon('heroicon-o-users')
                ->color('gray')
                ->modalHeading('Pilih Pengguna Lain')
                ->modalDescription('Berpindah ke halaman hak akses pengguna lain tanpa kembali ke daftar.')
                ->modalSubmitActionLabel('Buka')
                ->visible(fn (): bool => User::query()->where('is_super_admin', false)->count() > 1)
                ->form([
                    Select::make('user_id')
                        ->label('Pengguna')
                        ->options(fn (): array => User::query()
                            ->where('is_super_admin', false)
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (User $user): array => [
                                $user->id => $user->name.' · '.$user->email,
                            ])
                            ->all())
                        ->default(fn (): int => $this->getUserRecord()->getKey())
                        ->searchable()
                        ->required(),
                ])
                ->action(fn (array $data) => redirect(
                    static::getUrl(['record' => $data['user_id']]),
                )),
            Action::make('grantAll')
                ->label('Aktifkan Semua')
                ->icon('heroicon-o-lock-open')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Aktifkan semua fitur?')
                ->modalDescription('Pengguna akan mendapat akses ke seluruh fitur panel aplikasi.')
                ->action(function (): void {
                    $this->form->fill([
                        'features' => array_fill_keys(AppFeature::values(), true),
                    ]);

                    $this->save();
                }),
            Action::make('revokeAll')
                ->label('Kunci Semua')
                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Kunci semua fitur?')
                ->modalDescription('Pengguna hanya bisa membuka Dashboard dan Pengaturan sampai fitur diaktifkan kembali.')
                ->action(function (): void {
                    $this->form->fill([
                        'features' => array_fill_keys(AppFeature::values(), false),
                    ]);

                    $this->save();
                }),
            Action::make('back')
                ->label('Kembali ke Pengguna')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(UserResource::getUrl('index')),
        ];
    }

    private function fillForm(): void
    {
        $this->form->fill([
            'features' => $this->getUserRecord()->featureAccessMap(),
        ]);
    }

    private function getUserRecord(): User
    {
        /** @var User $user */
        $user = $this->getRecord();

        return $user;
    }
}
