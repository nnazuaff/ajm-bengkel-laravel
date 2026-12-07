<x-layouts::app :title="'Dashboard'">
    <div class="@container mx-auto max-w-7xl space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ now()->translatedFormat('l, d F Y') }}</p>
                <flux:heading size="xl" level="1" class="mt-1 tracking-tight">Dashboard bengkel</flux:heading>
                @if (auth()->user()->role === \App\Enums\Role::Mechanic)
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Hanya servis yang ditugaskan kepada Anda.</p>
                @endif
            </div>
            @can('create', \App\Models\ServiceOrder::class)
                <flux:button variant="primary" icon="plus" class="w-full sm:w-auto" x-data
                    x-on:click="$dispatch('open-walk-in-intake')"
                    x-on:walk-in-closed.window="$nextTick(() => $el.focus())">Terima motor</flux:button>
            @endcan
        </header>
        @can('create', \App\Models\ServiceOrder::class)
            <livewire:walk-in-intake />
        @endcan

        <div @class(['grid items-start gap-6', '@min-[56rem]:grid-cols-[minmax(0,1fr)_16rem]' => isset($metrics['low_stock'])])>
            <section class="min-w-0 space-y-4" aria-labelledby="latest-service-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:heading id="latest-service-heading" size="lg" level="2">Motor di bengkel</flux:heading>
                        <p class="mt-1 max-w-[65ch] text-sm text-zinc-600 dark:text-zinc-400">Dari motor yang paling lama diterima, termasuk yang selesai dan belum diambil.</p>
                    </div>
                    <flux:button :href="route('services.index')" wire:navigate size="sm">Buka antrean servis</flux:button>
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-xl border border-zinc-200 bg-white p-4 @min-[40rem]:grid-cols-4 dark:border-zinc-800 dark:bg-zinc-900">
                    @foreach (['waiting' => 'Antre', 'in_progress' => 'Dikerjakan', 'uncollected' => 'Selesai, belum diambil', 'completed_today' => 'Selesai hari ini'] as $key => $label)
                        <div class="flex min-w-0 flex-col">
                            <dt class="text-sm leading-normal text-zinc-600 dark:text-zinc-400">{{ $label }}</dt>
                            <dd class="mt-auto pt-1 text-2xl font-semibold leading-tight tabular-nums">{{ $metrics[$key] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-zinc-600 dark:text-zinc-400">
                    <p>{{ $metrics['received_today'] }} servis diterima hari ini.</p>
                    @if ($metrics['waiting_part'] > 0)
                        <p>{{ $metrics['waiting_part'] }} motor menunggu part.</p>
                    @endif
                </div>
                @if ($metrics['inspection'] > 0 || $metrics['approved'] > 0)
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Ada servis lama pada tahap pemeriksaan atau persetujuan. Buka detail motor untuk melanjutkan.</p>
                @endif
                <div role="region" aria-labelledby="latest-service-heading" tabindex="0" class="workshop-table-scroll overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                    <table class="workshop-responsive-table workshop-table" role="table">
                        <caption class="sr-only">Motor aktif dari semua tanggal</caption>
                        <thead role="rowgroup">
                            <tr role="row">
                                <th role="columnheader" scope="col">Motor</th>
                                <th role="columnheader" scope="col">Order</th>
                                <th role="columnheader" scope="col">Pelanggan</th>
                                <th role="columnheader" scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            @forelse ($latestOrders as $order)
                                <tr role="row" class="hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                    <td role="cell" data-label="Motor">
                                        <a href="{{ route('services.detail', $order->id) }}" wire:navigate class="font-semibold wrap-anywhere underline underline-offset-4">{{ $order->vehicle->license_plate }}<span class="sr-only">, {{ $order->service_number }}</span></a>
                                        <p class="mt-1 text-zinc-600 dark:text-zinc-400">{{ $order->vehicle->brand }} {{ $order->vehicle->model }}</p>
                                    </td>
                                    <td role="cell" data-label="Order">
                                        <p class="wrap-anywhere tabular-nums">{{ $order->service_number }}</p>
                                        <p class="mt-1 text-xs text-zinc-600 tabular-nums dark:text-zinc-400">{{ $order->received_at->format('d/m/Y H:i') }}</p>
                                    </td>
                                    <td role="cell" data-label="Pelanggan" class="wrap-anywhere">{{ $order->customer->name }}</td>
                                    <td role="cell" data-label="Status"><flux:badge size="sm" :color="$order->status->color()">{{ $order->status->label() }}</flux:badge></td>
                                </tr>
                            @empty
                                <tr role="row">
                                    <td role="cell" colspan="4" class="!py-10 text-center">
                                        <p class="font-medium">{{ auth()->user()->role === \App\Enums\Role::Mechanic ? 'Belum ada servis yang ditugaskan kepada Anda.' : 'Belum ada motor di bengkel.' }}</p>
                                        @can('create', \App\Models\ServiceOrder::class)
                                            <p class="mt-1 text-zinc-600 dark:text-zinc-400">Gunakan Terima motor untuk mencatat kedatangan.</p>
                                        @endcan
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $latestOrders->links() }}
            </section>

            @if (isset($metrics['low_stock']))
                <section class="min-w-0 space-y-4" aria-labelledby="workshop-summary-heading">
                    <flux:heading id="workshop-summary-heading" size="lg" level="2">Ringkasan operasional</flux:heading>
                    <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 bg-white px-4 dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900">
                        <li class="space-y-2 py-3">
                            <a href="{{ route('inventory.index') }}" wire:navigate class="inline-flex min-h-6 items-center gap-2 text-sm font-medium underline underline-offset-4">
                                <flux:icon.archive-box variant="mini" class="shrink-0" /> Inventori
                            </a>
                            <dl class="space-y-1 text-sm">
                                <div class="flex justify-between gap-3">
                                    <dt class="text-zinc-600 dark:text-zinc-400">Stok menipis</dt>
                                    <dd @class(['font-semibold tabular-nums', 'text-amber-700 dark:text-amber-300' => $metrics['low_stock'] > 0])>{{ $metrics['low_stock'] }}</dd>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <dt class="text-zinc-600 dark:text-zinc-400">Stok habis</dt>
                                    <dd @class(['font-semibold tabular-nums', 'text-red-700 dark:text-red-300' => $metrics['out_of_stock'] > 0])>{{ $metrics['out_of_stock'] }}</dd>
                                </div>
                            </dl>
                        </li>
                        <li class="py-3">
                            <a href="{{ route('bookings.index') }}" wire:navigate class="flex min-h-6 items-center justify-between gap-3 text-sm">
                                <span class="font-medium underline underline-offset-4">Booking hari ini</span>
                                <span class="font-semibold tabular-nums">{{ $metrics['bookings_today'] }}</span>
                            </a>
                        </li>
                        <li class="py-3">
                            <a href="#unpaid-heading" class="flex min-h-6 items-center justify-between gap-3 text-sm">
                                <span class="font-medium underline underline-offset-4">Bon belum lunas</span>
                                <span class="font-semibold tabular-nums">{{ $metrics['unpaid_receipts'] }}</span>
                            </a>
                        </li>
                        <li class="py-3">
                            <a href="{{ route('payments.index') }}" wire:navigate class="inline-flex min-h-6 items-center text-sm font-medium underline underline-offset-4">Pembayaran aktif hari ini</a>
                            <p class="mt-1 wrap-anywhere text-xl font-semibold tabular-nums">{{ \App\Support\Rupiah::format($metrics['revenue_today']) }}</p>
                        </li>
                    </ul>
                </section>
            @endif
        </div>

        @if (auth()->user()->role->managesWorkshop())
            <section class="space-y-4" aria-labelledby="unpaid-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:heading id="unpaid-heading" tabindex="-1" size="lg" level="2">Bon belum lunas</flux:heading>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $metrics['unpaid_receipts'] }} bon dari semua tanggal, termasuk motor yang sudah diambil.</p>
                    </div>
                    <flux:button :href="route('receipts.index')" wire:navigate size="sm">Buka daftar bon</flux:button>
                </div>
                @if ($unpaidReceipts->isNotEmpty())
                    <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900">
                        @foreach ($unpaidReceipts as $receipt)
                            <li>
                                <a href="{{ route('receipts.edit', $receipt) }}" wire:navigate class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-lg px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                    <div class="min-w-0">
                                        <p class="wrap-anywhere font-semibold underline underline-offset-4">{{ $receipt->receipt_number }}</p>
                                        <p class="mt-1 wrap-anywhere text-sm text-zinc-600 dark:text-zinc-400">{{ $receipt->customer?->name ?? 'Umum' }} · {{ $receipt->vehicle?->license_plate ?? 'Tanpa motor' }} · {{ $receipt->transaction_date->format('d/m/Y') }}</p>
                                    </div>
                                    <p class="wrap-anywhere text-sm font-semibold tabular-nums">Sisa {{ \App\Support\Rupiah::format(bcsub($receipt->grand_total, (string) ($receipt->paid_amount ?? '0.00'), 2)) }}</p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="workshop-empty-state">Tidak ada bon yang belum lunas.</p>
                @endif
                {{ $unpaidReceipts->links() }}
            </section>
        @endif

        @if ($latestActivities->isNotEmpty())
            <details class="workshop-panel">
                <summary class="cursor-pointer font-medium">Aktivitas terbaru</summary>
                <ul class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($latestActivities as $activity)
                        <li class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-2 text-sm">
                            <span class="wrap-anywhere">{{ $activity->action }} · {{ $activity->actor?->name ?? 'Sistem' }}</span>
                            <time class="text-zinc-600 tabular-nums dark:text-zinc-400" datetime="{{ $activity->created_at->toAtomString() }}">{{ $activity->created_at->format('d/m H:i') }}</time>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</x-layouts::app>
