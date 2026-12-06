<x-layouts::app :title="'Dashboard'">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="workshop-page-heading">
            <div>
                <flux:heading size="xl" level="1">Dashboard bengkel</flux:heading>
                <flux:text class="mt-1">{{ now()->translatedFormat('l, d F Y') }} · {{ auth()->user()->role->label() }}</flux:text>
            </div>
            <div x-data class="flex flex-wrap gap-2">
                @can('create', \App\Models\ServiceOrder::class)
                    <flux:button variant="primary" icon="plus" x-on:click="$dispatch('open-walk-in-intake')">Terima motor</flux:button>
                @endcan
                <flux:button :href="route('services.index')" wire:navigate>Buka antrean servis</flux:button>
            </div>
        </header>
        @can('create', \App\Models\ServiceOrder::class)
            <livewire:walk-in-intake />
        @endcan

        @php
            $labels = ['waiting' => 'Antre', 'in_progress' => 'Dikerjakan', 'uncollected' => 'Selesai, belum diambil', 'completed_today' => 'Selesai hari ini'];
        @endphp
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($labels as $key => $label)
                <div class="workshop-panel">
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $label }}</p>
                    <p class="mt-3 text-3xl font-semibold tabular-nums">{{ $metrics[$key] }}</p>
                </div>
            @endforeach
        </div>
        <div class="flex flex-wrap justify-between gap-2 text-sm text-zinc-600 dark:text-zinc-400">
            <p>{{ $metrics['received_today'] }} servis diterima hari ini.</p>
            @if ($metrics['waiting_part'] > 0)<p>{{ $metrics['waiting_part'] }} motor menunggu part.</p>@endif
            @if ($metrics['inspection'] > 0 || $metrics['approved'] > 0)<p>Masih ada servis lama pada tahap pemeriksaan/persetujuan. Buka order untuk melanjutkan servis.</p>@endif
            @if (isset($metrics['bookings_today']))<a href="{{ route('bookings.index') }}" wire:navigate class="underline underline-offset-4">{{ $metrics['bookings_today'] }} booking dijadwalkan hari ini</a>@endif
            @if (auth()->user()->role === \App\Enums\Role::Mechanic)<p>Hanya order yang ditugaskan kepada Anda.</p>@endif
        </div>

        @if (isset($metrics['low_stock']))
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('inventory.index') }}" wire:navigate class="workshop-panel"><p class="text-sm text-zinc-500">Stok menipis</p><p class="mt-2 text-2xl font-semibold">{{ $metrics['low_stock'] }}</p></a>
                <a href="{{ route('inventory.index') }}" wire:navigate class="workshop-panel"><p class="text-sm text-zinc-500">Stok habis</p><p class="mt-2 text-2xl font-semibold">{{ $metrics['out_of_stock'] }}</p></a>
                <a href="{{ route('receipts.index') }}" wire:navigate class="workshop-panel"><p class="text-sm text-zinc-500">Bon belum lunas</p><p class="mt-2 text-2xl font-semibold">{{ $metrics['unpaid_receipts'] }}</p></a>
                <a href="{{ route('payments.index') }}" wire:navigate class="workshop-panel"><p class="text-sm text-zinc-500">Pembayaran aktif hari ini</p><p class="mt-2 text-xl font-semibold">{{ \App\Support\Rupiah::format($metrics['revenue_today']) }}</p></a>
            </div>
        @endif
        <section class="space-y-3" aria-labelledby="latest-service-heading">
            <flux:heading id="latest-service-heading" level="2">Motor di bengkel</flux:heading>
            <p class="text-sm text-zinc-500">Semua tanggal, dari motor yang paling lama diterima. Servis selesai tetap di sini sampai motor diambil.</p>
            <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                <table class="workshop-responsive-table workshop-table" role="table">
                    <caption class="sr-only">Motor aktif dari semua tanggal</caption>
                    <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Order</th><th role="columnheader" scope="col">Motor</th><th role="columnheader" scope="col">Pelanggan</th><th role="columnheader" scope="col">Status</th></tr></thead>
                    <tbody role="rowgroup">
                        @forelse ($latestOrders as $order)
                            <tr role="row">
                                <td role="cell" data-label="Order"><a href="{{ route('services.detail', $order->id) }}" wire:navigate class="font-medium underline underline-offset-4">{{ $order->service_number }}</a><p class="mt-1 text-xs text-zinc-500">{{ $order->received_at->format('d/m/Y H:i') }}</p></td>
                                <td role="cell" data-label="Motor"><p class="font-medium">{{ $order->vehicle->license_plate }}</p><p class="mt-1 text-zinc-500">{{ $order->vehicle->brand }} {{ $order->vehicle->model }}</p></td>
                                <td role="cell" data-label="Pelanggan">{{ $order->customer->name }}</td>
                                <td role="cell" data-label="Status"><flux:badge size="sm" :color="$order->status->color()">{{ $order->status->label() }}</flux:badge></td>
                            </tr>
                        @empty
                            <tr role="row"><td role="cell" colspan="4" class="!py-10 text-center text-zinc-500">Belum ada servis{{ auth()->user()->role === \App\Enums\Role::Mechanic ? ' yang ditugaskan kepada Anda' : '' }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        {{ $latestOrders->links() }}
        @if (auth()->user()->role->managesWorkshop())
            <section class="space-y-3" aria-labelledby="unpaid-heading">
                <flux:heading id="unpaid-heading" level="2">Bon belum lunas</flux:heading>
                <p class="text-sm text-zinc-500">Semua tanggal, termasuk motor yang sudah diambil. Pembayaran dicatat terpisah dari pengambilan motor.</p>
                @forelse ($unpaidReceipts as $receipt)
                    <a href="{{ route('receipts.edit', $receipt) }}" wire:navigate class="workshop-panel flex flex-wrap items-center justify-between gap-3">
                        <div><p class="font-semibold">{{ $receipt->receipt_number }}</p><p class="mt-1 text-sm text-zinc-500">{{ $receipt->customer?->name ?? 'Umum' }} · {{ $receipt->vehicle?->license_plate ?? 'Tanpa motor' }} · {{ $receipt->transaction_date->format('d/m/Y') }}</p></div>
                        <p class="font-semibold">Sisa {{ \App\Support\Rupiah::format(bcsub($receipt->grand_total, (string) ($receipt->paid_amount ?? '0.00'), 2)) }}</p>
                    </a>
                @empty
                    <p class="workshop-empty-state">Tidak ada bon yang belum lunas.</p>
                @endforelse
                {{ $unpaidReceipts->links() }}
            </section>
        @endif
        @if($latestActivities->isNotEmpty())
            <section class="workshop-panel"><flux:heading level="2">Aktivitas terbaru</flux:heading><ul class="mt-3 divide-y divide-zinc-100 dark:divide-zinc-800">@foreach($latestActivities as $activity)<li class="flex flex-wrap justify-between gap-2 py-2 text-sm"><span>{{ $activity->action }} · {{ $activity->actor?->name ?? 'Sistem' }}</span><span class="text-zinc-500">{{ $activity->created_at->format('d/m H:i') }}</span></li>@endforeach</ul></section>
        @endif
    </div>
</x-layouts::app>
