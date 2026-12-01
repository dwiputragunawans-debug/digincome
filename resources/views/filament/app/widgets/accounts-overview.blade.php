<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Rekening Saya</x-slot>

        <x-slot name="description">Saldo terkini, tidak mengikuti filter periode.</x-slot>

        <x-slot name="afterHeader">
            <x-filament::link :href="$manageUrl" size="sm" icon="heroicon-m-arrow-right" icon-position="after">
                Kelola
            </x-filament::link>
        </x-slot>

        <div class="space-y-4">
            <div class="rounded-lg bg-slate-50 p-4 dark:bg-white/5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total saldo kas</p>
                        <p class="digi-money mt-1 text-2xl font-semibold tracking-[-0.02em] text-slate-950 dark:text-white">{{ \App\Support\Money::idr($cash) }}</p>
                    </div>

                    <span class="digi-icon-box bg-success-50 text-success-600 dark:bg-success-500/10 dark:text-success-400">
                        <x-filament::icon icon="heroicon-o-wallet" class="size-5" />
                    </span>
                </div>

                @if ($debt > 0)
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        Utang kartu kredit:
                        <span class="font-semibold text-danger-600 dark:text-danger-400">{{ \App\Support\Money::idr($debt) }}</span>
                    </p>
                @endif
            </div>

            @forelse ($rows as $row)
                <div class="digi-list-row">
                    <span
                        class="digi-icon-box"
                        style="background-color: {{ $row['account']->color }}1a; color: {{ $row['account']->color }};"
                    >
                        <x-filament::icon :icon="$row['account']->type->getIcon()" class="size-5" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $row['account']->name }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ $row['account']->type->getLabel() }}@if ($row['account']->provider) &middot; {{ $row['account']->provider }}@endif
                        </p>
                    </div>

                    <div class="text-right">
                        <p @class([
                            'digi-money text-sm font-semibold',
                            'text-danger-600 dark:text-danger-400' => $row['is_liability'],
                            'text-slate-950 dark:text-white' => ! $row['is_liability'],
                        ])>
                            {{ \App\Support\Money::idr($row['balance']) }}
                        </p>
                        @if ($row['is_liability'])
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Utang</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-6 text-center">
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada rekening.</p>
                </div>
            @endforelse

            @if ($total > 4)
                <p class="digi-num text-center text-xs text-slate-500 dark:text-slate-400">+{{ $total - 4 }} rekening lainnya</p>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
