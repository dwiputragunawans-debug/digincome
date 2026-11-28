<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use App\Support\GoogleOAuth;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use UnitEnum;

class GoogleLoginSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = 'Login Google';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'Pengaturan Login Google';

    protected static ?string $slug = 'settings/google-login';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->fillForm();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Aktifkan tombol Masuk dan Daftar dengan Google di halaman autentikasi.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make(fn (): string => GoogleOAuth::isConfigured()
                    ? 'Login Google aktif'
                    : 'Login Google belum aktif')
                    ->description(fn (): string => GoogleOAuth::isConfigured()
                        ? 'Tombol Google tampil di halaman login, registrasi, dan landing page.'
                        : 'Lengkapi Client ID dan Client Secret di bawah, lalu simpan. Tombol Google otomatis aktif.')
                    ->color(fn (): string => GoogleOAuth::isConfigured() ? 'success' : 'warning')
                    ->icon(fn (): string => GoogleOAuth::isConfigured()
                        ? 'heroicon-o-check-circle'
                        : 'heroicon-o-exclamation-triangle'),
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Simpan Pengaturan')
                                ->icon('heroicon-o-check')
                                ->submit('save'),
                        ])->alignment(Alignment::End),
                    ]),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Kredensial OAuth Google')
                    ->icon('heroicon-o-key')
                    ->description('Kredensial disimpan terenkripsi di database. Nilai dari file .env tetap dipakai bila kolom dikosongkan.')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('redirect_uri')
                            ->label('Authorized redirect URI')
                            ->state(fn (): string => GoogleOAuth::redirectUri())
                            ->copyable()
                            ->copyMessage('Redirect URI disalin')
                            ->helperText('Daftarkan URI ini di Google Cloud Console → Credentials → OAuth client ID.')
                            ->columnSpanFull(),
                        TextInput::make('client_id')
                            ->label('Client ID')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('xxxx.apps.googleusercontent.com')
                            ->helperText('Diambil dari Google Cloud Console → Credentials.'),
                        TextInput::make('client_secret')
                            ->label('Client Secret')
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->helperText('Kosongkan bila tidak ingin mengubah secret yang sudah tersimpan.'),
                    ]),
                Section::make('Langkah mengaktifkan')
                    ->icon('heroicon-o-list-bullet')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('steps')
                            ->hiddenLabel()
                            ->state(new HtmlString(
                                '<ol class="list-decimal space-y-2 ps-5 text-sm leading-relaxed">'
                                .'<li>Buka <a class="font-semibold text-primary-600 underline" href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Google Cloud Console → Credentials</a>, lalu buat project bila belum ada.</li>'
                                .'<li>Konfigurasikan <strong>OAuth consent screen</strong> (External) dengan scope <code>openid</code>, <code>email</code>, dan <code>profile</code>.</li>'
                                .'<li>Buat <strong>OAuth client ID</strong> bertipe <strong>Web application</strong>.</li>'
                                .'<li>Tambahkan <strong>Authorized redirect URI</strong> persis seperti nilai di atas.</li>'
                                .'<li>Salin Client ID dan Client Secret ke formulir ini, lalu simpan.</li>'
                                .'</ol>'
                            )),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::set(GoogleOAuth::CLIENT_ID_KEY, (string) ($data['client_id'] ?? ''));

        $secret = (string) ($data['client_secret'] ?? '');

        if (filled($secret)) {
            Setting::set(GoogleOAuth::CLIENT_SECRET_KEY, $secret);
        }

        $this->fillForm();

        Notification::make()
            ->title('Pengaturan login Google disimpan')
            ->body(GoogleOAuth::isConfigured()
                ? 'Tombol Google sekarang aktif di halaman login dan registrasi.'
                : 'Client Secret belum tersimpan, jadi tombol Google masih non-aktif.')
            ->success()
            ->send();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('clearCredentials')
                ->label('Hapus Kredensial')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Hapus kredensial Google?')
                ->modalDescription('Tombol Google akan dinonaktifkan sampai kredensial diisi kembali.')
                ->visible(fn (): bool => filled(Setting::get(GoogleOAuth::CLIENT_ID_KEY))
                    || filled(Setting::get(GoogleOAuth::CLIENT_SECRET_KEY)))
                ->action(function (): void {
                    Setting::set(GoogleOAuth::CLIENT_ID_KEY, null);
                    Setting::set(GoogleOAuth::CLIENT_SECRET_KEY, null);

                    $this->fillForm();

                    Notification::make()
                        ->title('Kredensial Google dihapus')
                        ->success()
                        ->send();
                }),
        ];
    }

    private function fillForm(): void
    {
        $this->form->fill([
            'client_id' => GoogleOAuth::clientId(),
            'client_secret' => null,
        ]);
    }
}
