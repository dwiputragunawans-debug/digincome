<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Jatuh Tempo Berikutnya</x-slot>

        <x-slot name="description">Jadwal aktif terdekat, tidak mengikuti filter periode.</x-slot>

        <x-slot name="afterHeader">
            <x-filament::link :href="$manageUrl" size="sm" icon="heroicon-m-arrow-right" icon-position="after">
                Kelola
            </x-filament::link>
        </x-slot>

        <div class="space-y-1">
            @forelse ($scheduled as $item)
                <div class="digi-list-row">
                    <div class="digi-icon-box flex-col bg-slate-50 text-slate-700 dark:bg-white/5 dark:text-slate-200">
                        <span class="digi-num text-sm font-semibold leading-none">{{ $item->next_date?->format('d') }}</span>
                        <span class="digi-num mt-0.5 text-[10px] font-medium leading-none">{{ $item->next_date?->locale('id')->translatedFormat('M') }}</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $item->description }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ $item->account?->name }} &middot; {{ \App\Filament\App\Resources\ScheduledTransactions\ScheduledTransactionResource::FREQUENCIES[$item->frequency] ?? $item->frequency }}
                        </p>
                    </div>

                    <span @class([
                        'digi-money shrink-0 text-sm font-semibold',
                        'text-success-600 dark:text-success-400' => $item->type === \App\Enums\TransactionType::Income,
                        'text-slate-950 dark:text-white' => $item->type !== \App\Enums\TransactionType::Income,
                    ])>
                        {{ $item->type === \App\Enums\TransactionType::Income ? '+' : '-' }}{{ \App\Support\Money::idr($item->amount) }}
                    </span>
                </div>
            @empty
                <div class="py-6 text-center">
                    <span class="digi-icon-box mx-auto mb-3 bg-slate-50 text-slate-400 dark:bg-white/5">
                        <x-filament::icon icon="heroicon-o-arrow-path-rounded-square" class="size-5" />
                    </span>
                    <p class="text-sm font-medium text-slate-900 dark:text-white">Belum ada transaksi rutin</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tambahkan langganan atau tagihan agar tidak terlewat.</p>
                    <x-filament::button :href="$manageUrl" size="sm" color="primary" class="mt-4" icon="heroicon-o-plus">
                        Tambah transaksi rutin
                    </x-filament::button>
                </div>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
