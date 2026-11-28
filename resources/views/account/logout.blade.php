<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Keluar — Digincome</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%2310B981'/><text x='50' y='72' font-size='62' font-family='Arial' font-weight='bold' text-anchor='middle' fill='white'>D</text></svg>">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50/70 font-sans text-slate-900 antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 py-10 sm:px-6">
        <a href="/app" class="flex items-center gap-2.5">
            <span class="flex size-9 items-center justify-center rounded-lg bg-emerald-600 text-sm font-semibold text-white">D</span>
            <span class="text-base font-semibold tracking-[-0.02em] text-slate-900">Digincome</span>
        </a>

        <section class="digi-card mt-6 p-6 sm:p-7">
            <span class="flex size-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                </svg>
            </span>

            <h1 class="mt-5 text-2xl font-semibold tracking-[-0.02em] text-slate-950">Keluar dari akun?</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Kamu akan keluar dari akun
                <span class="font-medium text-slate-800">{{ auth()->user()->email }}</span>.
                Data keuangan tetap tersimpan dan bisa diakses lagi setelah masuk.
            </p>

            <form method="POST" action="{{ route('filament.app.auth.logout') }}" class="mt-6">
                @csrf

                <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-rose-600 px-4 text-sm font-medium text-white transition hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-2">
                    Ya, keluar
                </button>
            </form>

            <a href="/app" class="digi-btn-secondary mt-3 w-full">
                Batal, kembali ke dashboard
            </a>
        </section>

        <p class="mt-6 text-center text-xs leading-relaxed text-slate-500">
            Tombol keluar di menu profil juga tetap berfungsi seperti biasa.
        </p>
    </main>
</body>
</html>
