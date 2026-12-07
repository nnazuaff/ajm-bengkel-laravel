<section class="mx-auto w-full max-w-6xl space-y-6">
    <header class="workshop-page-heading">
        <div>
            <flux:heading size="xl" level="1">Portal pelanggan</flux:heading>
            <flux:text class="mt-1">Pantau servis motormu dan temukan foto pekerjaan serta bon di sini.</flux:text>
        </div>
        <div class="flex flex-wrap gap-3">
            <flux:button :href="route('booking.mine')" wire:navigate>Booking saya</flux:button>
        </div>
    </header>
    @if ($customer)
        <nav aria-label="Isi portal pelanggan" class="flex flex-wrap gap-x-5 gap-y-1 border-b border-zinc-200 pb-3 text-sm font-medium dark:border-zinc-800">
            <a href="#vehicles-heading" class="inline-flex min-h-8 items-center underline underline-offset-4">Motor saya</a>
            <a href="#history-heading" class="inline-flex min-h-8 items-center underline underline-offset-4">Riwayat servis</a>
            <a href="#receipts-heading" class="inline-flex min-h-8 items-center underline underline-offset-4">Bon saya</a>
        </nav>
    @endif
    <p role="status" wire:loading.delay class="text-sm text-zinc-500">Memuat catatan servis…</p>
    @if (! $customer)
        <div class="workshop-panel space-y-3">
            <h2 class="text-lg font-semibold">Histori lama menunggu verifikasi identitas</h2>
            <p class="max-w-prose text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">Saat kamu datang, minta petugas menghubungkan data servis lama ke akunmu. Petugas akan memeriksa identitas dan kepemilikan motor sebelum riwayatnya bisa dibuka.</p>
            <p class="text-sm">Sambil menunggu, kamu tetap bisa mengajukan jadwal lewat <a href="{{ route('booking.mine') }}" wire:navigate class="font-medium underline underline-offset-4">Booking saya</a>.</p>
        </div>
    @else
        <section aria-labelledby="vehicles-heading" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="vehicles-heading" tabindex="-1" class="text-lg font-semibold">Motor saya</h2>
                @if ($vehicles->isNotEmpty())
                    <flux:button size="sm" wire:click="selectVehicle" wire:loading.attr="disabled" :aria-pressed="$selectedVehicle === null">Semua motor</flux:button>
                @endif
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($vehicles as $motor)
                    <article wire:key="portal-vehicle-{{ $motor->id }}" class="workshop-panel flex min-w-0 flex-col items-start gap-3 {{ $selectedVehicle === $motor->id ? 'ring-2 ring-accent-content' : '' }}">
                        <div class="space-y-1">
                            <h3 class="wrap-anywhere text-lg font-semibold">{{ $motor->license_plate }}</h3>
                            <p class="wrap-anywhere text-sm">{{ $motor->brand }} {{ $motor->model }} @if ($motor->year) · {{ $motor->year }} @endif</p>
                            <p class="text-sm text-zinc-500 tabular-nums">{{ number_format($motor->latest_mileage, 0, ',', '.') }} km @if ($motor->trashed()) · Diarsipkan @endif</p>
                        </div>
                        <flux:button size="sm" class="mt-auto" wire:click="selectVehicle({{ $motor->id }})" wire:loading.attr="disabled" :aria-pressed="$selectedVehicle === $motor->id" aria-label="Lihat riwayat {{ $motor->license_plate }}">Lihat riwayat</flux:button>
                    </article>
                @empty
                    <p class="workshop-empty-state sm:col-span-2 lg:col-span-3">Belum ada motor yang tercatat di akun kamu. Saat datang, minta petugas memeriksa data motor kamu.</p>
                @endforelse
            </div>
        </section>
        <section aria-labelledby="history-heading" class="space-y-3">
            <h2 id="history-heading" tabindex="-1" class="wrap-anywhere text-lg font-semibold">Progres & riwayat servis @if ($vehicle) · {{ $vehicle->license_plate }} @endif</h2>
            @forelse ($orders as $service)
                <article wire:key="portal-service-{{ $service->id }}" class="workshop-panel flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0 space-y-1"><h3 class="wrap-anywhere font-semibold">{{ $service->vehicle->license_plate }} · {{ $service->received_at->format('d/m/Y') }}</h3><p class="wrap-anywhere text-sm text-zinc-500 tabular-nums">{{ $service->service_number }} · {{ number_format($service->current_mileage, 0, ',', '.') }} km</p>@if ($service->mechanic)<p class="wrap-anywhere text-sm">Mekanik: {{ $service->mechanic->name }}</p>@endif</div>
                    <div class="flex flex-wrap items-center gap-3">
                        <flux:badge :color="$service->status->color()">{{ $service->status->label() }}</flux:badge>
                        <flux:button size="sm" x-on:click="await $wire.selectOrder({{ $service->id }}); $nextTick(() => document.getElementById('detail-heading')?.focus())"
                            wire:loading.attr="disabled" wire:target="selectOrder" aria-label="Detail servis {{ $service->service_number }}">Detail servis</flux:button>
                    </div>
                </article>
            @empty
                <p class="workshop-empty-state">Belum ada catatan servis untuk motor yang dipilih.</p>
            @endforelse
            {{ $orders->links() }}
        </section>
        @if ($order)
            <article class="workshop-panel space-y-6" aria-labelledby="detail-heading" wire:key="portal-detail-{{ $order->id }}">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="detail-heading" tabindex="-1" class="wrap-anywhere text-xl font-semibold">Servis {{ $order->vehicle->license_plate }}</h2>
                        <p class="mt-1 wrap-anywhere text-sm text-zinc-500 tabular-nums">{{ $order->service_number }}</p>
                    </div>
                    <flux:badge :color="$order->status->color()">{{ $order->status->label() }}</flux:badge>
                </header>
                <dl class="grid grid-cols-2 gap-4 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800 lg:grid-cols-4">
                    <div><dt class="text-sm text-zinc-500">Diterima</dt><dd>{{ $order->received_at->format('d/m/Y H:i') }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Mulai dikerjakan</dt><dd>{{ $order->started_at?->format('d/m/Y H:i') ?? 'Belum tercatat' }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Selesai</dt><dd>{{ $order->completed_at?->format('d/m/Y H:i') ?? 'Belum tercatat' }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Diserahkan</dt><dd>{{ $order->delivered_at?->format('d/m/Y H:i') ?? 'Belum tercatat' }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Kilometer</dt><dd class="tabular-nums">{{ number_format($order->current_mileage, 0, ',', '.') }} km</dd></div>
                    @if ($order->mechanic)<div><dt class="text-sm text-zinc-500">Mekanik</dt><dd>{{ $order->mechanic->name }}</dd></div>@endif
                </dl>
                <dl class="grid gap-4 md:grid-cols-2"><div><dt class="font-semibold">Keluhan pelanggan</dt><dd class="mt-2 wrap-anywhere text-sm leading-relaxed whitespace-pre-line">{{ $order->complaint }}</dd></div><div><dt class="font-semibold">Diagnosis mekanik</dt><dd class="mt-2 wrap-anywhere text-sm leading-relaxed whitespace-pre-line">{{ $order->diagnosis ?: 'Diagnosis belum dicatat.' }}</dd></div></dl>
                <section class="space-y-3" aria-labelledby="jobs-heading"><h3 id="jobs-heading" class="font-semibold">Pekerjaan</h3>
                    @forelse ($order->jobs as $job)
                        <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800"><div class="flex flex-wrap justify-between gap-2"><h4 class="font-medium">{{ $job->name }}</h4><span class="text-sm">{{ $job->status->label() }}</span></div>@if ($job->description)<p class="mt-2 whitespace-pre-line break-words text-sm">{{ $job->description }}</p>@endif<p class="mt-2 text-sm text-zinc-500">{{ $job->mechanic?->name ?? $order->mechanic?->name ?? 'Mekanik belum ditugaskan' }} · Jasa {{ \App\Support\Rupiah::format($job->labor_price) }}</p></div>
                    @empty <p class="text-sm text-zinc-500">Pekerjaan belum dicatat.</p> @endforelse
                </section>
                <section class="space-y-3" aria-labelledby="parts-heading"><h3 id="parts-heading" class="font-semibold">Suku cadang</h3>
                    @forelse ($order->parts as $part)<div class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-800"><p class="break-words font-medium">{{ $part->description }}</p><p class="mt-1">{{ $part->quantity }} × {{ \App\Support\Rupiah::format($part->unit_price) }} · {{ \App\Support\Rupiah::format($part->subtotal) }}</p>@if ($part->returned_at)<p class="mt-1 text-zinc-500">Dikembalikan / tidak terpakai · {{ $part->returned_at->format('d/m/Y H:i') }}</p>@endif</div>
                    @empty <p class="text-sm text-zinc-500">Suku cadang belum dicatat.</p> @endforelse
                </section>
                <section class="space-y-3" aria-labelledby="photos-heading"><h3 id="photos-heading" class="font-semibold">Foto pekerjaan</h3><div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($order->documentation as $photo)
                        <figure class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800"><a href="{{ route('customer.documentation.show', $photo) }}" target="_blank" rel="noopener" aria-label="Buka foto {{ $photo->category->label() }}"><img src="{{ route('customer.documentation.show', $photo) }}" alt="{{ $photo->caption ?: $photo->category->label() }}" loading="lazy" class="h-48 w-full bg-zinc-100 object-contain dark:bg-zinc-800"></a><figcaption class="space-y-1 p-3 text-sm"><p class="font-medium">{{ $photo->category->label() }} · {{ $photo->created_at?->format('d/m/Y H:i') }}</p>@if ($photo->caption)<p class="break-words">{{ $photo->caption }}</p>@endif @if ($photo->serviceJob)<p class="text-zinc-500">{{ $photo->serviceJob->name }}</p>@endif</figcaption></figure>
                    @empty <p class="text-sm text-zinc-500">Foto pekerjaan belum tersedia.</p> @endforelse
                </div></section>
                <section class="rounded-lg bg-zinc-100 p-4 dark:bg-zinc-800" aria-labelledby="service-receipt-heading"><h3 id="service-receipt-heading" class="font-semibold">Bon servis</h3>
                    @if ($order->receipt)
                        <p class="mt-2 wrap-anywhere text-sm">{{ $order->receipt->receipt_number }} · {{ $order->receipt->status->label() }}</p><p class="mt-1 wrap-anywhere text-xl font-semibold tabular-nums">Total {{ \App\Support\Rupiah::format($order->receipt->grand_total) }}</p><p class="mt-1 text-sm">Pembayaran: {{ $order->receipt->payment_status->label() }}</p>
                        @foreach ($order->receipt->payments as $payment)<p class="mt-2 text-sm">{{ $payment->paid_at->format('d/m/Y H:i') }} · {{ $payment->method->label() }} · {{ \App\Support\Rupiah::format($payment->amount) }} @if ($payment->reversed_at) · Dibalik dalam pembukuan @endif</p>@endforeach
                        @if ($order->receipt->void_reason)<p class="mt-2 break-words text-sm">Alasan pembatalan: {{ $order->receipt->void_reason }}</p>@endif
                        <div class="mt-3 flex flex-wrap gap-3"><flux:button size="sm" :href="route('customer.receipts.show', $order->receipt)">Lihat bon</flux:button><flux:button size="sm" :href="route('customer.receipts.image', $order->receipt)">Unduh PNG</flux:button></div>
                    @else <p class="mt-2 text-sm text-zinc-500">Bon belum diterbitkan. Biaya pekerjaan di atas belum menjadi total tagihan akhir.</p> @endif
                </section>
            </article>
        @endif
        <section aria-labelledby="receipts-heading" class="space-y-3"><h2 id="receipts-heading" tabindex="-1" class="text-lg font-semibold">Semua bon saya</h2><p class="text-sm text-zinc-500">Termasuk pembelian suku cadang tanpa servis.</p>
            @forelse ($receipts as $receipt)<article wire:key="portal-receipt-{{ $receipt->id }}" class="workshop-panel flex flex-wrap items-center justify-between gap-3"><div><h3 class="font-semibold">{{ $receipt->receipt_number }}</h3><p class="mt-1 text-sm">{{ $receipt->transaction_date->format('d/m/Y') }} · {{ $receipt->status->label() }} · {{ $receipt->payment_status->label() }}</p><p class="mt-1 font-medium">{{ \App\Support\Rupiah::format($receipt->grand_total) }}</p></div><div class="flex flex-wrap gap-3"><flux:button size="sm" :href="route('customer.receipts.show', $receipt)" aria-label="Lihat {{ $receipt->receipt_number }}">Lihat bon</flux:button><flux:button size="sm" :href="route('customer.receipts.image', $receipt)" aria-label="Unduh PNG {{ $receipt->receipt_number }}">Unduh PNG</flux:button></div></article>
            @empty <p class="workshop-empty-state">Belum ada bon yang diterbitkan untuk akun kamu.</p> @endforelse
            {{ $receipts->links() }}
        </section>
    @endif
</section>
