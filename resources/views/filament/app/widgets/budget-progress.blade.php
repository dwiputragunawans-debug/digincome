<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Anggaran {{ $monthLabel }}</x-slot>

        <x-slot name="afterHeader">
            <x-filament::link :href="$manageUrl" size="sm" icon="heroicon-m-arrow-right" icon-position="after">
                Kelola
            </x-filament::link>
        </x-slot>

        <div class="space-y-5">
            @forelse ($budgets as $row)
                @php
                    $percentage = min(100, $row['percentage']);
                    $barColor = match (true) {
                        $row['percentage'] >= 100 => '#F43F5E',
                        $row['percentage'] >= 70 => '#F59E0B',
                        default => '#10B981',
                    };
                @endphp

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-2">
                            <x-filament::icon :icon="$row['category']?->icon ?: 'heroicon-o-tag'" class="size-4 text-slate-400" />
                            <span class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $row['category']?->name ?? 'Tanpa kategori' }}</span>
                        </div>
                        <span class="digi-num shrink-0 text-xs font-medium {{ $row['color'] === 'danger' ? 'text-danger-600 dark:text-danger-400' : ($row['color'] === 'warning' ? 'text-warning-600 dark:text-warning-400' : 'text-slate-500 dark:text-slate-400') }}">
                            {{ number_format($row['percentage'], 0, ',', '.') }}%
                        </span>
                    </div>

                    <div class="digi-progress mt-2">
                        <div class="digi-progress-bar" style="width: {{ $percentage }}%; background-color: {{ $barColor }};"></div>
                    </div>

                    <div class="mt-1.5 flex items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400">
                        <span class="digi-money">{{ \App\Support\Money::idr($row['spent']) }} dari {{ \App\Support\Money::idr($row['limit']) }}</span>
                        <span>{{ $row['status'] }}</span>
                    </div>
                </div>
            @empty
                <div class="py-6 text-center">
                    <span class="digi-icon-box mx-auto mb-3 bg-slate-50 text-slate-400 dark:bg-white/5">
                        <x-filament::icon icon="heroicon-o-calculator" class="size-5" />
                    </span>
                    <p class="text-sm font-medium text-slate-900 dark:text-white">Belum ada anggaran</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Buat anggaran untuk {{ $monthLabel }} per kategori agar pengeluaran lebih terkendali.</p>
                    <x-filament::button :href="$manageUrl" size="sm" color="primary" class="mt-4" icon="heroicon-o-plus">
                        Buat anggaran
                    </x-filament::button>
                </div>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
