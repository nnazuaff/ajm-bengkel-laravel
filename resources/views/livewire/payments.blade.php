<section class="mx-auto w-full max-w-7xl space-y-5">
    <header class="workshop-page-heading">
        <div>
            <flux:heading size="xl" level="1">Pembayaran</flux:heading>
            <flux:text class="mt-1">Lihat uang yang diterima dan pembayaran yang dibalik. Pencatatan dan koreksi dilakukan dari detail bon.</flux:text>
        </div>
        <flux:button :href="route('receipts.index')" wire:navigate>Buka daftar bon</flux:button>
    </header>

    <search class="workshop-filters" aria-label="Filter pembayaran">
        <flux:input wire:model.live.debounce.300ms="search" label="Cari bon / referensi" type="search" maxlength="120" icon="magnifying-glass" />
        <flux:select wire:model.live="method" label="Metode">
            <option value="">Semua metode</option>
            @foreach (\App\Enums\PaymentMethod::cases() as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="state" label="Status">
            <option value="">Semua status</option>
            <option value="active">Aktif</option>
            <option value="reversed">Dibalik</option>
        </flux:select>
        <flux:input wire:model.live="date" label="Tanggal bayar" type="date" />
    </search>

    <p role="status" class="text-sm text-zinc-600 dark:text-zinc-400">{{ $payments->total() }} pembayaran <span wire:loading wire:target="search,method,state,date">· Memuat…</span></p>
    <div role="region" aria-labelledby="payments-table-caption" tabindex="0" class="workshop-table-scroll">
        <table class="workshop-responsive-table workshop-table" role="table">
            <caption id="payments-table-caption" class="sr-only">Daftar pembayaran</caption>
            <thead role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Tanggal / kasir</th>
                    <th role="columnheader" scope="col">Bon</th>
                    <th role="columnheader" scope="col">Metode / referensi</th>
                    <th role="columnheader" scope="col">Status</th>
                    <th role="columnheader" scope="col" class="text-end">Jumlah (Rp)</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @forelse ($payments as $payment)
                    <tr role="row" wire:key="payment-{{ $payment->id }}">
                        <td role="cell" data-label="Tanggal / kasir">
                            <time class="tabular-nums" datetime="{{ $payment->paid_at->toAtomString() }}">{{ $payment->paid_at->format('d/m/Y H:i') }}</time>
                            <p class="mt-1 wrap-anywhere text-xs text-zinc-600 dark:text-zinc-400">{{ $payment->creator->name }}</p>
                        </td>
                        <td role="cell" data-label="Bon">
                            <a href="{{ route('receipts.edit', $payment->receipt_id) }}" wire:navigate class="wrap-anywhere font-semibold underline underline-offset-4">{{ $payment->receipt->receipt_number }}</a>
                        </td>
                        <td role="cell" data-label="Metode / referensi">
                            {{ $payment->method->label() }}
                            @if ($payment->reference)
                                <p class="mt-1 wrap-anywhere text-xs text-zinc-600 dark:text-zinc-400">{{ $payment->reference }}</p>
                            @endif
                        </td>
                        <td role="cell" data-label="Status">
                            <flux:badge size="sm" :color="$payment->reversed_at ? 'amber' : 'green'">{{ $payment->reversed_at ? 'Dibalik' : 'Aktif' }}</flux:badge>
                            @if ($payment->reversed_at)
                                <p class="mt-1 wrap-anywhere text-xs text-zinc-600 dark:text-zinc-400">{{ $payment->reversal_reason }}</p>
                            @endif
                        </td>
                        <td role="cell" data-label="Jumlah (Rp)" class="text-end font-semibold whitespace-nowrap tabular-nums">{{ \App\Support\Rupiah::format($payment->amount) }}</td>
                    </tr>
                @empty
                    <tr role="row">
                        <td role="cell" colspan="5" class="!py-10 text-center">
                            <p class="font-medium">{{ $search !== '' || $method !== '' || $state !== '' || $date !== '' ? 'Tidak ada pembayaran yang cocok.' : 'Belum ada pembayaran.' }}</p>
                            <p class="mt-1 text-zinc-600 dark:text-zinc-400">{{ $search !== '' || $method !== '' || $state !== '' || $date !== '' ? 'Ubah pencarian atau filter.' : 'Buka detail bon untuk mencatat pembayaran.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</section>
