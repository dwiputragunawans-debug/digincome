@php
    $activeCount = $total - $lockedCount;
    $percentage = $total > 0 ? (int) round(($activeCount / $total) * 100) : 100;
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section
            :heading="$lockedCount === 0 ? 'Semua fitur aktif' : $lockedCount.' dari '.$total.' fitur terkunci'"
            :description="$lockedCount === 0
                ? 'Admin sudah mengaktifkan seluruh fitur Digincome untuk akunmu.'
                : 'Fitur terkunci tidak tampil di menu dan tidak bisa dibuka lewat URL. Hubungi admin bila membutuhkannya.'"
            :icon="$lockedCount === 0 ? 'heroicon-o-lock-open' : 'heroicon-o-lock-closed'"
            :icon-color="$lockedCount === 0 ? 'success' : 'warning'"
        >
            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs font-medium text-slate-500 dark:text-slate-400">
                    <span>Fitur aktif</span>
                    <span class="digi-num">{{ $activeCount }} / {{ $total }} ({{ $percentage }}%)</span>
                </div>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                    <div
                        @class([
                            'h-1.5 rounded-full transition-all',
                            'bg-emerald-500' => $lockedCount === 0,
                            'bg-amber-500' => $lockedCount > 0,
                        ])
                        style="width: {{ $percentage }}%"
                    ></div>
                </div>
            </div>
        </x-filament::section>

        <div class="grid gap-6 lg:grid-cols-3">
            @foreach ($groups as $groupName => $features)
                <x-filament::section :heading="$groupName" :icon="\App\Enums\AppFeature::groupIcon($groupName)">
                    <div class="space-y-3">
                        @foreach ($features as $feature)
                            @php($enabled = $access[$feature->value] ?? false)

                            <div
                                @class([
                                    'flex items-start gap-3 rounded-lg border p-3 transition',
                                    'border-emerald-200/80 bg-emerald-50/50 dark:border-emerald-500/20 dark:bg-emerald-500/5' => $enabled,
                                    'border-slate-200/80 bg-slate-50 dark:border-white/10 dark:bg-white/5' => ! $enabled,
                                ])
                            >
                                <span
                                    @class([
                                        'flex size-9 shrink-0 items-center justify-center rounded-lg',
                                        'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $enabled,
                                        'bg-slate-200 text-slate-500 dark:bg-white/10 dark:text-slate-400' => ! $enabled,
                                    ])
                                >
                                    <x-filament::icon :icon="$feature->getIcon()" class="size-5" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-medium text-slate-900 dark:text-white">
                                            {{ $feature->getLabel() }}
                                        </p>
                                        <x-filament::badge
                                            :color="$enabled ? 'success' : 'gray'"
                                            :icon="$enabled ? 'heroicon-m-check-circle' : 'heroicon-m-lock-closed'"
                                        >
                                            {{ $enabled ? 'Aktif' : 'Terkunci' }}
                                        </x-filament::badge>
                                    </div>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                        {{ $feature->getDescription() }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endforeach
        </div>

        <x-filament::section heading="Butuh fitur tambahan?" icon="heroicon-o-information-circle">
            <div class="space-y-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                <p>
                    Hak akses hanya bisa diubah oleh admin. Setelah admin mengaktifkan fitur,
                    perbarui halaman ini agar menu terbaru muncul.
                    @if (filled($supportEmail))
                        Hubungi
                        <a
                            href="mailto:{{ $supportEmail }}"
                            class="font-medium text-primary-700 underline decoration-primary-300 underline-offset-2 hover:text-primary-600 dark:text-primary-400"
                        >{{ $supportEmail }}</a>
                        untuk mengajukan akses.
                    @endif
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Data keuangan yang sudah tersimpan tidak dihapus saat fitur dikunci, dan akan
                    tampil kembali setelah fitur diaktifkan.
                </p>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
