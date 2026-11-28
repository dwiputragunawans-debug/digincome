@php
    $googleConfigured = \App\Support\GoogleOAuth::isConfigured();
    $googleIsSuperAdmin = auth()->user()?->is_super_admin === true;
@endphp

@if (session('google_error'))
    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
        {{ session('google_error') }}
    </div>
@endif

<div class="my-5 flex items-center gap-3">
    <span class="h-px flex-1 bg-slate-200 dark:bg-white/10"></span>
    <span class="text-xs font-medium text-slate-400 dark:text-slate-500">atau</span>
    <span class="h-px flex-1 bg-slate-200 dark:bg-white/10"></span>
</div>

@if ($googleConfigured)
    <a
        href="{{ route('auth.google.redirect') }}"
        class="flex h-10 w-full items-center justify-center gap-2.5 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-white/10 dark:focus:ring-offset-gray-900"
    >
        @include('filament.auth.partials.google-icon')
        {{ $label ?? 'Masuk dengan Google' }}
    </a>

    <p class="mt-3 text-center text-xs leading-relaxed text-slate-500 dark:text-slate-400">
        Akun baru dari Google tetap perlu disetujui admin sebelum dashboard bisa dipakai.
    </p>
@else
    <span
        aria-disabled="true"
        class="flex h-10 w-full cursor-not-allowed items-center justify-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-4 text-sm font-medium text-slate-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-500"
    >
        @include('filament.auth.partials.google-icon')
        {{ $label ?? 'Masuk dengan Google' }}
    </span>

    <p class="mt-3 text-center text-xs leading-relaxed text-slate-500 dark:text-slate-400">
        Login Google belum aktif.
        @if ($googleIsSuperAdmin)
            Aktifkan lewat menu
            <a href="{{ \App\Filament\Admin\Pages\GoogleLoginSettings::getUrl(panel: 'admin') }}" class="font-semibold text-primary-600 underline dark:text-primary-400">
                Pengaturan &rarr; Login Google
            </a>
            di panel admin.
        @else
            Hubungi admin untuk mengaktifkannya.
        @endif
    </p>
@endif
