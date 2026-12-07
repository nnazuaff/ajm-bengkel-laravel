<section class="mx-auto w-full max-w-7xl space-y-5">
    <header class="workshop-page-heading">
        <div>
            <flux:heading size="xl" level="1">Bon & penjualan</flux:heading>
            <flux:text class="mt-1">Cari bon servis atau penjualan, cek status bayar, dan buka detail untuk mencatat pembayaran.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" href="{{ route('receipts.create') }}" wire:navigate>Penjualan baru</flux:button>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</p>
    @endif
    <x-validation-summary />

    <search class="workshop-filters" aria-label="Filter bon">
        <flux:input wire:model.live.debounce.300ms="search" label="Cari bon / pelanggan" type="search" maxlength="120" icon="magnifying-glass" />
        <flux:select wire:model.live="status" label="Status bon">
            <option value="">Semua status bon</option>
            @foreach (\App\Enums\ReceiptStatus::cases() as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="paymentStatus" label="Status bayar">
            <option value="">Semua status bayar</option>
            @foreach (\App\Enums\PaymentStatus::cases() as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </flux:select>
        <flux:input wire:model.live="date" label="Tanggal transaksi" type="date" />
    </search>

    <p role="status" class="text-sm text-zinc-600 dark:text-zinc-400">{{ $receipts->total() }} bon <span wire:loading wire:target="search,status,paymentStatus,date">· Memuat…</span></p>
    <div role="region" aria-labelledby="receipts-table-caption" tabindex="0" class="workshop-table-scroll">
        <table class="workshop-responsive-table workshop-table" role="table">
            <caption id="receipts-table-caption" class="sr-only">Daftar bon</caption>
            <thead role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Bon / tanggal</th>
                    <th role="columnheader" scope="col">Pelanggan / motor</th>
                    <th role="columnheader" scope="col">Status bon</th>
                    <th role="columnheader" scope="col">Status bayar</th>
                    <th role="columnheader" scope="col" class="text-end">Total (Rp)</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @forelse ($receipts as $receipt)
                    <tr role="row" wire:key="receipt-{{ $receipt->id }}">
                        <td role="cell" data-label="Bon / tanggal">
                            <a href="{{ route('receipts.edit', $receipt) }}" wire:navigate class="wrap-anywhere font-semibold underline underline-offset-4">{{ $receipt->receipt_number }}</a>
                            <p class="mt-1 text-xs text-zinc-600 tabular-nums dark:text-zinc-400">{{ $receipt->transaction_date->format('d/m/Y H:i') }}</p>
                        </td>
                        <td role="cell" data-label="Pelanggan / motor" class="wrap-anywhere">
                            {{ $receipt->customer_snapshot['name'] ?? $receipt->customer?->name ?? 'Umum' }}
                            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">{{ $receipt->vehicle_snapshot['license_plate'] ?? $receipt->vehicle?->license_plate }}</p>
                        </td>
                        <td role="cell" data-label="Status bon">
                            <flux:badge size="sm" :color="$receipt->status === \App\Enums\ReceiptStatus::Voided ? 'red' : 'zinc'">{{ $receipt->status->label() }}</flux:badge>
                        </td>
                        <td role="cell" data-label="Status bayar">
                            <flux:badge size="sm" :color="$receipt->status === \App\Enums\ReceiptStatus::Voided ? 'zinc' : match ($receipt->payment_status) {
                                \App\Enums\PaymentStatus::Paid => 'green',
                                \App\Enums\PaymentStatus::Partial => 'amber',
                                \App\Enums\PaymentStatus::Unpaid => $receipt->status === \App\Enums\ReceiptStatus::Draft ? 'zinc' : 'amber',
                            }">{{ $receipt->payment_status->label() }}</flux:badge>
                        </td>
                        <td role="cell" data-label="Total (Rp)" class="text-end font-semibold whitespace-nowrap tabular-nums">{{ \App\Support\Rupiah::format($receipt->grand_total) }}</td>
                    </tr>
                @empty
                    <tr role="row">
                        <td role="cell" colspan="5" class="!py-10 text-center">
                            <p class="font-medium">{{ $search !== '' || $status !== '' || $paymentStatus !== '' || $date !== '' ? 'Tidak ada bon yang cocok.' : 'Belum ada bon.' }}</p>
                            <p class="mt-1 text-zinc-600 dark:text-zinc-400">{{ $search !== '' || $status !== '' || $paymentStatus !== '' || $date !== '' ? 'Ubah pencarian atau filter.' : 'Buat bon dari servis selesai atau mulai penjualan baru.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $receipts->links() }}
</section>
