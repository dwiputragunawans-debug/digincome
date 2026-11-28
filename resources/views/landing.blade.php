<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Digincome membantu kamu mencatat transaksi, menyusun anggaran, dan memantau kekayaan bersih dalam satu dashboard keuangan pribadi yang rapi.">
    <title>Digincome — Keuangan Pribadi yang Rapi</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%2310B981'/><text x='50' y='72' font-size='62' font-family='Arial' font-weight='bold' text-anchor='middle' fill='white'>D</text></svg>">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .hero-glow { background: radial-gradient(circle at 22% 16%, rgba(16, 185, 129, .12), transparent 48%), radial-gradient(circle at 78% 4%, rgba(13, 148, 136, .08), transparent 42%); }
        .grid-pattern { background-image: linear-gradient(to right, rgba(100, 116, 139, .06) 1px, transparent 1px), linear-gradient(to bottom, rgba(100, 116, 139, .06) 1px, transparent 1px); background-size: 32px 32px; }
    </style>
</head>
<body class="bg-white font-sans text-slate-900 antialiased">
    <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 sm:px-6">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <span class="flex size-9 items-center justify-center rounded-lg bg-emerald-600 text-sm font-semibold text-white">D</span>
                <span class="text-base font-semibold tracking-[-0.02em] text-slate-900">Digincome</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
                <a href="#fitur" class="transition hover:text-emerald-700">Fitur</a>
                <a href="#cara-kerja" class="transition hover:text-emerald-700">Cara kerja</a>
                <a href="#harga" class="transition hover:text-emerald-700">Harga</a>
                <a href="#faq" class="transition hover:text-emerald-700">FAQ</a>
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="/app" class="inline-flex h-9 items-center justify-center rounded-lg bg-emerald-600 px-3.5 text-sm font-medium text-white transition hover:bg-emerald-700">Buka dashboard</a>
                @else
                    <a href="/app/login" class="hidden h-9 items-center justify-center rounded-lg px-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 sm:inline-flex">Masuk</a>
                    <a href="/app/register" class="inline-flex h-9 items-center justify-center rounded-lg bg-emerald-600 px-3.5 text-sm font-medium text-white transition hover:bg-emerald-700">Mulai gratis</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <section class="hero-glow relative overflow-hidden border-b border-slate-200/70">
            <div class="grid-pattern absolute inset-0 opacity-50"></div>
            <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-[1.02fr_0.98fr] lg:py-24">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-3 py-1.5 text-xs font-medium text-emerald-700">
                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                        Keuangan pribadi, tanpa spreadsheet
                    </span>

                    <h1 class="mt-6 max-w-xl text-4xl font-semibold leading-[1.08] tracking-[-0.02em] text-slate-950 sm:text-5xl">
                        Uangmu rapi,
                        <span class="text-emerald-700">hidup lebih tenang.</span>
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600">
                        Catat pemasukan dan pengeluaran, atur anggaran bulanan, lalu pantau kekayaan bersihmu.
                        Semua dalam satu dashboard yang sederhana dan enak dipakai.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <a href="/app/register" class="digi-btn-primary">
                            Mulai gratis sekarang
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>

                        @if (config('digincome.demo'))
                            <form method="POST" action="{{ route('demo.login') }}">
                                @csrf
                                <button type="submit" class="digi-btn-secondary w-full sm:w-auto">
                                    Coba akun demo
                                </button>
                            </form>
                        @endif
                    </div>

                    <ul class="mt-7 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-slate-500">
                        <li class="flex items-center gap-1.5">
                            <svg class="size-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            Gratis untuk fitur dasar
                        </li>
                        <li class="flex items-center gap-1.5">
                            <svg class="size-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            Tanpa kartu kredit
                        </li>
                        <li class="flex items-center gap-1.5">
                            <svg class="size-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            Data terpisah per akun
                        </li>
                    </ul>
                </div>

                <div class="relative mx-auto w-full max-w-md">
                    <div class="digi-card relative p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="digi-label">Saldo total</p>
                                <p class="digi-num mt-1 text-2xl font-semibold tracking-[-0.02em] text-slate-950">Rp48.250.000</p>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                +8,2%
                            </span>
                        </div>

                        <div class="mt-5 flex h-24 items-end gap-2 border-b border-slate-100 pb-2">
                            @foreach ([42, 56, 48, 72, 64, 86, 78] as $height)
                                <div class="flex-1 rounded-t-sm bg-emerald-500/80" style="height: {{ $height }}%"></div>
                            @endforeach
                        </div>

                        <div class="mt-4 space-y-1">
                            <div class="flex items-center gap-3 py-2">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-medium text-slate-800">Makan siang tim</p>
                                    <p class="text-[11px] text-slate-500">Makanan & Minuman</p>
                                </div>
                                <span class="digi-num text-xs font-medium text-slate-700">-Rp185.000</span>
                            </div>
                            <div class="flex items-center gap-3 py-2">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-medium text-slate-800">Gaji bulanan</p>
                                    <p class="text-[11px] text-slate-500">Gaji</p>
                                </div>
                                <span class="digi-num text-xs font-medium text-emerald-700">+Rp15.000.000</span>
                            </div>
                        </div>
                    </div>

                    <div class="digi-card absolute -bottom-5 -left-4 hidden w-44 p-4 sm:block">
                        <p class="digi-label">Anggaran bulan ini</p>
                        <p class="digi-num mt-1 text-sm font-semibold text-slate-900">Aman · 68% terpakai</p>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full w-[68%] rounded-full bg-emerald-500"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="fitur" class="bg-white py-20">
            <svg class="hidden" aria-hidden="true">
                <defs>
                    <symbol id="i-wallet" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M16 15h2"/></symbol>
                    <symbol id="i-chart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 16v-5"/><path d="M12 16V8"/><path d="M16 16v-3"/><path d="M20 16V6"/></symbol>
                    <symbol id="i-target" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1"/></symbol>
                    <symbol id="i-repeat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 2l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></symbol>
                    <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></symbol>
                    <symbol id="i-asset" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-6h6v6"/><path d="M4 21h16"/></symbol>
                </defs>
            </svg>

            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="max-w-2xl">
                    <p class="digi-kicker">Fitur</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-[-0.02em] text-slate-950 sm:text-4xl">Semua yang kamu butuhkan untuk mengatur uang</h2>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-600">Tanpa rumus rumit, tanpa menu membingungkan. Fokus ke keputusan keuangan yang penting.</p>
                </div>

                @php
                    $features = [
                        ['i-wallet', 'Catat transaksi kilat', 'Tambah pemasukan, pengeluaran, dan transfer antar rekening hanya dalam beberapa detik.'],
                        ['i-chart', 'Laporan visual', 'Grafik arus kas dan komposisi pengeluaran membuat pola belanja langsung terlihat.'],
                        ['i-target', 'Anggaran terukur', 'Tetapkan batas per kategori dan pantau progresnya sebelum pengeluaran membengkak.'],
                        ['i-repeat', 'Transaksi rutin', 'Langganan, cicilan, dan gaji berulang tercatat otomatis tanpa perlu diingat.'],
                        ['i-asset', 'Aset & utang', 'Hitung kekayaan bersih dari rekening, investasi, properti, dan kewajibanmu.'],
                        ['i-shield', 'Data terpisah aman', 'Setiap pengguna punya workspace sendiri. Data keuangan tidak bercampur.'],
                    ];
                @endphp

                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($features as [$icon, $title, $description])
                        <div class="digi-card p-5 transition hover:border-emerald-200">
                            <span class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <svg class="size-5"><use href="#{{ $icon }}"/></svg>
                            </span>
                            <h3 class="mt-4 text-sm font-semibold text-slate-900">{{ $title }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $description }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="border-y border-slate-200/70 bg-slate-50/70 py-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="grid items-center gap-12 lg:grid-cols-2">
                    <div>
                        <p class="digi-kicker">Cara kerja</p>
                        <h2 class="mt-2 text-3xl font-semibold tracking-[-0.02em] text-slate-950 sm:text-4xl">Mulai rapi dalam tiga langkah</h2>
                        <p class="mt-4 max-w-lg text-base leading-relaxed text-slate-600">Kategori dan rekening awal sudah disiapkan otomatis. Kamu tinggal mencatat transaksi pertama.</p>

                        <ol class="mt-8 space-y-6">
                            @foreach ([
                                ['01', 'Daftar dan buat workspace', 'Cukup nama dan email, atau langsung dengan akun Google. Workspace keuanganmu siap setelah admin membuka akses.'],
                                ['02', 'Catat transaksi harian', 'Masukkan pemasukan, pengeluaran, atau transfer. Saldo rekening menyesuaikan otomatis.'],
                                ['03', 'Pantau dan evaluasi', 'Lihat dashboard, grafik, dan progres anggaran untuk mengambil keputusan berikutnya.'],
                            ] as [$number, $title, $description])
                                <li class="flex gap-4">
                                    <span class="digi-num flex size-8 shrink-0 items-center justify-center rounded-lg bg-slate-900 text-xs font-medium text-white">{{ $number }}</span>
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $description }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <div class="relative overflow-hidden rounded-2xl bg-slate-950 p-6 text-white sm:p-8">
                        <div class="absolute -right-16 -top-16 size-56 rounded-full bg-emerald-500/15 blur-3xl"></div>
                        <div class="relative">
                            <p class="text-xs font-medium text-emerald-300">Kekayaan bersih</p>
                            <p class="digi-num mt-2 text-3xl font-semibold tracking-[-0.02em]">Rp127.500.000</p>
                            <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 px-2.5 py-1 text-xs font-medium text-emerald-300">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941"/></svg>
                                +12,4% dari bulan lalu
                            </p>

                            <div class="mt-7 space-y-4">
                                @foreach ([
                                    ['Kas & tabungan', 'Rp64.500.000', '68%', 'bg-emerald-400'],
                                    ['Investasi', 'Rp48.000.000', '52%', 'bg-teal-400'],
                                    ['Aset lain', 'Rp35.000.000', '38%', 'bg-amber-400'],
                                    ['Utang', 'Rp20.000.000', '22%', 'bg-rose-400'],
                                ] as [$label, $amount, $width, $color])
                                    <div>
                                        <div class="flex items-center justify-between gap-4 text-xs">
                                            <span class="font-medium text-slate-300">{{ $label }}</span>
                                            <span class="digi-num font-medium text-white">{{ $amount }}</span>
                                        </div>
                                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-white/10">
                                            <div class="h-full rounded-full {{ $color }}" style="width: {{ $width }}"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-7 rounded-lg bg-white/5 p-4 ring-1 ring-white/10">
                                <p class="text-sm leading-relaxed text-slate-300">"Baru kali ini saya benar-benar tahu ke mana uang saya pergi. Dashboard-nya sederhana, tapi lengkap."</p>
                                <p class="mt-2 text-xs font-medium text-emerald-300">— Pengguna Digincome</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="harga" class="bg-white py-20">
            <div class="mx-auto max-w-5xl px-4 sm:px-6">
                <div class="max-w-2xl">
                    <p class="digi-kicker">Harga</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-[-0.02em] text-slate-950 sm:text-4xl">Sederhana, sekali bayar</h2>
                    <p class="mt-4 text-base leading-relaxed text-slate-600">Mulai gratis dengan fitur inti. Beralih ke lifetime saat kamu butuh akses penuh.</p>
                </div>

                <div class="mt-10 grid gap-5 md:grid-cols-2">
                    <div class="digi-card p-6">
                        <h3 class="text-base font-semibold text-slate-900">Gratis</h3>
                        <p class="mt-1 text-sm text-slate-500">Untuk mulai membangun kebiasaan mencatat.</p>
                        <p class="digi-num mt-6 text-3xl font-semibold tracking-[-0.02em] text-slate-950">Rp0</p>
                        <p class="mt-1 text-xs font-medium text-slate-500">selamanya</p>

                        <ul class="mt-6 space-y-3 text-sm text-slate-600">
                            @foreach (['Pencatatan transaksi & transfer', 'Rekening, kategori, dan anggaran', 'Dashboard dan grafik dasar', 'Satu workspace pribadi'] as $item)
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 size-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>

                        <a href="/app/register" class="digi-btn-secondary mt-7 w-full">Mulai gratis</a>
                    </div>

                    <div class="relative rounded-xl border border-emerald-600/30 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.03)] ring-1 ring-emerald-600/10">
                        <span class="absolute right-6 top-6 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-medium text-emerald-700">Akses penuh</span>
                        <h3 class="text-base font-semibold text-slate-900">Lifetime</h3>
                        <p class="mt-1 text-sm text-slate-500">Sekali bayar, semua fitur terbuka.</p>
                        <p class="digi-num mt-6 text-3xl font-semibold tracking-[-0.02em] text-slate-950">
                            Rp{{ number_format(config('digincome.price'), 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs font-medium text-slate-500">sekali bayar · tanpa perpanjangan</p>

                        <ul class="mt-6 space-y-3 text-sm text-slate-600">
                            @foreach (['Semua fitur paket gratis', 'Aset, utang, dan kekayaan bersih', 'Transaksi rutin tanpa batas', 'Lisensi untuk workspace pribadi'] as $item)
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 size-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>

                        <a href="/app/register" class="digi-btn-primary mt-7 w-full">Beralih ke lifetime</a>
                        <p class="mt-3 text-center text-[11px] text-slate-500">Hubungi {{ config('digincome.support_email') }} untuk aktivasi lisensi.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="faq" class="border-t border-slate-200/70 bg-slate-50/70 py-20">
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                <div class="max-w-2xl">
                    <p class="digi-kicker">FAQ</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-[-0.02em] text-slate-950 sm:text-4xl">Pertanyaan yang sering muncul</h2>
                </div>

                <div class="digi-card mt-8 divide-y divide-slate-100 overflow-hidden">
                    @foreach ([
                        ['Apakah data keuangan saya aman?', 'Setiap pengguna memiliki workspace terpisah. Data hanya bisa diakses oleh pemilik akun yang sudah login.'],
                        ['Apakah bisa dipakai tanpa internet?', 'Digincome berbasis web, jadi membutuhkan koneksi internet. Data tersimpan di server sehingga bisa diakses dari perangkat mana pun.'],
                        ['Apa bedanya paket gratis dan lifetime?', 'Paket gratis mencakup pencatatan dasar. Lifetime membuka seluruh fitur, termasuk aset, utang, transaksi rutin, dan laporan lengkap dengan sekali pembayaran.'],
                        ['Bagaimana cara beralih ke lifetime?', 'Daftar akun, lalu hubungi '.config('digincome.support_email').'. Admin akan mengaktifkan lisensi pada workspace kamu.'],
                        ['Berapa lama akses dashboard aktif setelah mendaftar?', 'Semua akun baru, baik lewat email maupun Google, berstatus menunggu persetujuan. Admin membuka akses secara manual, biasanya kurang dari 24 jam. Kamu bisa memantau status di halaman status akun.'],
                    ] as [$question, $answer])
                        <details class="group px-5 py-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-medium text-slate-900">
                                {{ $question }}
                                <svg class="size-4 shrink-0 text-slate-400 transition group-open:rotate-45" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            </summary>
                            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600">{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="bg-white px-4 pb-20 pt-20 sm:px-6">
            <div class="mx-auto max-w-6xl overflow-hidden rounded-2xl bg-emerald-600 px-6 py-12 text-center sm:px-12">
                <h2 class="text-3xl font-semibold tracking-[-0.02em] text-white sm:text-4xl">Siap membuat uangmu lebih rapi?</h2>
                <p class="mx-auto mt-4 max-w-xl text-sm leading-relaxed text-emerald-50 sm:text-base">Gratis untuk mulai. Butuh waktu kurang dari satu menit untuk membuat workspace pertamamu.</p>
                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a href="/app/register" class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-white px-4 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50 sm:w-auto">Buat akun gratis</a>
                    @if (\App\Support\GoogleOAuth::isConfigured())
                        <a href="{{ route('auth.google.redirect') }}" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-white/30 bg-white/10 px-4 text-sm font-medium text-white transition hover:bg-white/15 sm:w-auto">
                            <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87Z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.96-1.08 7.95-2.91l-3.88-3c-1.08.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09A12 12 0 0 0 12 24Z"/>
                                <path fill="#FBBC05" d="M5.27 14.28A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.37-2.28V6.63H1.29A12 12 0 0 0 0 12c0 1.93.46 3.76 1.29 5.37l3.98-3.09Z"/>
                                <path fill="#EA4335" d="M12 4.77c1.76 0 3.34.61 4.58 1.8l3.44-3.44A11.97 11.97 0 0 0 12 0 12 12 0 0 0 1.29 6.63l3.98 3.09C6.22 6.88 8.87 4.77 12 4.77Z"/>
                            </svg>
                            Daftar dengan Google
                        </a>
                    @endif
                    <a href="/app/login" class="inline-flex h-10 w-full items-center justify-center rounded-lg border border-white/30 px-4 text-sm font-medium text-white transition hover:bg-white/10 sm:w-auto">Sudah punya akun? Masuk</a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200/70 bg-slate-50/70">
        <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-10 sm:px-6 md:flex-row md:items-start md:justify-between">
            <div class="max-w-sm">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-600 text-xs font-semibold text-white">D</span>
                    <span class="text-sm font-semibold tracking-[-0.02em] text-slate-900">Digincome</span>
                </div>
                <p class="mt-3 text-sm leading-relaxed text-slate-500">Dashboard keuangan pribadi untuk mencatat, merencanakan, dan menumbuhkan kekayaanmu.</p>
            </div>

            <div class="grid grid-cols-2 gap-10 text-sm sm:grid-cols-3">
                <div>
                    <p class="digi-label">Produk</p>
                    <ul class="mt-3 space-y-2 text-slate-600">
                        <li><a href="#fitur" class="transition hover:text-emerald-700">Fitur</a></li>
                        <li><a href="#harga" class="transition hover:text-emerald-700">Harga</a></li>
                        <li><a href="/app/register" class="transition hover:text-emerald-700">Daftar</a></li>
                    </ul>
                </div>
                <div>
                    <p class="digi-label">Bantuan</p>
                    <ul class="mt-3 space-y-2 text-slate-600">
                        <li><a href="#faq" class="transition hover:text-emerald-700">FAQ</a></li>
                        <li><a href="mailto:{{ config('digincome.support_email') }}" class="transition hover:text-emerald-700">Hubungi kami</a></li>
                        <li><a href="/app/login" class="transition hover:text-emerald-700">Masuk</a></li>
                    </ul>
                </div>
                <div>
                    <p class="digi-label">Legal</p>
                    <ul class="mt-3 space-y-2 text-slate-500">
                        <li>Kebijakan privasi</li>
                        <li>Syarat layanan</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-200/70">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-slate-500 sm:flex-row sm:px-6">
                <p>&copy; {{ now()->year }} Digincome. Semua hak dilindungi.</p>
                <p>Dibuat untuk keuangan pribadi yang lebih tenang.</p>
            </div>
        </div>
    </footer>
</body>
</html>
