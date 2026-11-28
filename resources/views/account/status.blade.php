<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Status Akun — Digincome</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%2310B981'/><text x='50' y='72' font-size='62' font-family='Arial' font-weight='bold' text-anchor='middle' fill='white'>D</text></svg>">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($user->isPending())
        <meta http-equiv="refresh" content="30">
    @endif
</head>
<body class="min-h-screen bg-slate-50/70 font-sans text-slate-900 antialiased">
    @php
        $status = $user->access_status;
        $pending = $status === \App\Enums\AccessStatus::Pending;
        $suspended = $status === \App\Enums\AccessStatus::Suspended;
        $workspaceInactive = $status === \App\Enums\AccessStatus::Active && ! $user->hasActiveWorkspace();
        $hasAccess = $user->hasAccess();

        $heading = match (true) {
            $suspended => 'Akses akun ditangguhkan',
            $workspaceInactive => 'Workspace sedang dinonaktifkan',
            $pending => 'Menunggu persetujuan admin',
            default => 'Akunmu sudah aktif',
        };

        $description = match (true) {
            $suspended => 'Admin menangguhkan akses akunmu. Hubungi admin bila menurutmu ini sebuah kekeliruan.',
            $workspaceInactive => 'Akunmu sudah disetujui, tetapi workspace keuangan sedang dinonaktifkan admin.',
            $pending => 'Pendaftaran berhasil. Demi keamanan, akses dashboard dibuka manual oleh admin setelah akun diperiksa. Halaman ini memperbarui status secara otomatis setiap 30 detik.',
            default => 'Seluruh fitur dashboard sudah bisa kamu gunakan.',
        };

        $toneClasses = $suspended
            ? 'bg-rose-50 text-rose-600'
            : ($pending ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600');

        $badgeClasses = $suspended
            ? 'bg-rose-50 text-rose-700 ring-rose-100'
            : ($pending ? 'bg-amber-50 text-amber-700 ring-amber-100' : 'bg-emerald-50 text-emerald-700 ring-emerald-100');
    @endphp

    <main class="mx-auto flex min-h-screen w-full max-w-xl flex-col justify-center px-4 py-10 sm:px-6">
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
            <span class="flex size-9 items-center justify-center rounded-lg bg-emerald-600 text-sm font-semibold text-white">D</span>
            <span class="text-base font-semibold tracking-[-0.02em] text-slate-900">Digincome</span>
        </a>

        <section class="digi-card mt-6 p-6 sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <span class="flex size-9 items-center justify-center rounded-lg {{ $toneClasses }}">
                    @if ($suspended)
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    @elseif ($pending)
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    @else
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    @endif
                </span>

                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $badgeClasses }}">
                    {{ $status->getLabel() }}
                </span>
            </div>

            <h1 class="mt-5 text-2xl font-semibold tracking-[-0.02em] text-slate-950">{{ $heading }}</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $description }}</p>

            <dl class="mt-6 grid gap-4 rounded-lg bg-slate-50 p-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="digi-label">Email</dt>
                    <dd class="mt-0.5 break-all font-medium text-slate-700">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="digi-label">Workspace</dt>
                    <dd class="mt-0.5 font-medium text-slate-700">{{ $user->workspace?->name ?? 'Belum tersedia' }}</dd>
                </div>
                <div>
                    <dt class="digi-label">Terdaftar</dt>
                    <dd class="digi-num mt-0.5 font-medium text-slate-700">{{ $user->created_at?->locale('id')->translatedFormat('d F Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="digi-label">Disetujui</dt>
                    <dd class="digi-num mt-0.5 font-medium text-slate-700">{{ $user->approved_at?->locale('id')->translatedFormat('d F Y, H:i') ?? 'Belum disetujui' }}</dd>
                </div>
            </dl>

            <ol class="mt-6 space-y-4 border-t border-slate-100 pt-5">
                <li class="flex gap-3">
                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    </span>
                    <div>
                        <p class="text-sm font-medium text-slate-800">Akun dibuat</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $user->google_id ? 'Terhubung melalui Google.' : 'Pendaftaran email berhasil.' }}</p>
                    </div>
                </li>

                <li class="flex gap-3">
                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full {{ $pending ? 'bg-amber-50 text-amber-600' : ($suspended ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600') }}">
                        @if ($pending)
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5"/></svg>
                        @elseif ($suspended)
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        @else
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                        @endif
                    </span>
                    <div>
                        <p class="text-sm font-medium text-slate-800">Persetujuan admin</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            @if ($suspended)
                                Akses ditangguhkan oleh admin.
                            @elseif ($pending)
                                Sedang diperiksa. Biasanya kurang dari 24 jam.
                            @else
                                Disetujui {{ $user->approved_at?->locale('id')->diffForHumans() ?? 'oleh admin' }}.
                            @endif
                        </p>
                    </div>
                </li>

                <li class="flex gap-3">
                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full {{ $hasAccess ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400' }}">
                        @if ($hasAccess)
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                        @else
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                        @endif
                    </span>
                    <div>
                        <p class="text-sm font-medium text-slate-800">Akses dashboard</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $hasAccess ? 'Terbuka. Selamat mengelola keuanganmu.' : 'Terkunci sampai admin membuka akses.' }}</p>
                    </div>
                </li>
            </ol>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                @if ($hasAccess)
                    <a href="/app" class="digi-btn-primary flex-1">Buka dashboard</a>
                @else
                    <a href="{{ route('account.status') }}" class="digi-btn-primary flex-1">Cek status sekarang</a>
                @endif

                <a href="mailto:{{ config('digincome.support_email') }}?subject={{ urlencode('Akses akun Digincome: '.$user->email) }}" class="digi-btn-secondary flex-1">
                    Hubungi admin
                </a>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
                @csrf
                <button type="submit" class="text-xs font-medium text-slate-500 underline decoration-slate-300 underline-offset-4 transition hover:text-slate-800">
                    Keluar dan masuk dengan akun lain
                </button>
            </form>
        </section>

        <p class="mt-6 text-center text-xs leading-relaxed text-slate-500">
            Butuh bantuan? Email <a href="mailto:{{ config('digincome.support_email') }}" class="font-medium text-emerald-700 hover:underline">{{ config('digincome.support_email') }}</a>.
            Akun Google baru tetap perlu persetujuan admin sebelum dashboard terbuka.
        </p>
    </main>
</body>
</html>

