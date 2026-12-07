<section class="mx-auto w-full max-w-5xl space-y-6">
    <header class="workshop-page-heading">
        <div>
            <flux:heading size="xl" level="1">{{ $selected ? 'Detail bon' : 'Bon baru' }}</flux:heading>
            @if ($selected)
                <p class="mt-1 wrap-anywhere text-sm font-medium text-zinc-600 tabular-nums dark:text-zinc-400">{{ $selected->receipt_number }}</p>
            @endif
        </div>
        <flux:button href="{{ route('receipts.index') }}" wire:navigate icon="arrow-left">Kembali ke daftar bon</flux:button>
    </header>
    @if(session('status'))<p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</p>@endif
    @if(!$selected && !$serviceOrderId)
        <p class="text-sm text-zinc-600 dark:text-zinc-400"><strong class="text-zinc-800 dark:text-zinc-200">Penjualan sparepart langsung.</strong> Pilih pelanggan atau Umum, tambahkan produk, lalu simpan draf. Stok berkurang saat bon difinalisasi; pembayaran dicatat setelahnya dan masuk laporan keuangan.</p>
    @endif
    @php
        $inlineErrors = [];
        if (!$selected || $selected->status === \App\Enums\ReceiptStatus::Draft) {
            $inlineErrors = ['discount', 'notes', 'items'];
            if (!$selected) {
                $inlineErrors[] = 'service_order_id';
                if (!$serviceOrderId) $inlineErrors[] = 'customer_id';
            }
            foreach ($items as $index => $line) {
                if (!is_array($line) || !in_array($line['type'] ?? null, ['product', 'custom'], true)) continue;
                $inlineErrors[] = "items.$index.quantity";
                foreach ($line['type'] === 'product' ? ['inventory_item_id'] : ['description', 'unit_price'] as $field) {
                    $inlineErrors[] = "items.$index.$field";
                }
            }
        }
        if ($selected?->status === \App\Enums\ReceiptStatus::Final) {
            $inlineErrors = [...$inlineErrors, 'amount', 'method', 'paid_at', 'reference'];
        }
        if ($selected && $selected->status !== \App\Enums\ReceiptStatus::Voided && auth()->user()->can('void', $selected)) {
            $inlineErrors[] = 'reason';
        }
    @endphp
    <x-validation-summary :inline="$inlineErrors" />
    <div class="workshop-panel space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <flux:heading level="2">{{ $selected ? 'Rincian transaksi' : 'Data transaksi' }}</flux:heading>
            @if ($selected)
                <flux:badge size="sm" :color="$selected->status === \App\Enums\ReceiptStatus::Voided ? 'red' : 'zinc'">{{ $selected->status->label() }}</flux:badge>
            @endif
        </div>
        @if($selected)
            @php($order = $selected->serviceOrder)
            @if ($order)
                <p class="text-sm"><a href="{{ route('services.detail', $order) }}" wire:navigate class="font-medium underline underline-offset-4">Buka servis {{ $order->service_number }}</a> · {{ $order->vehicle->license_plate }} · {{ $order->status->label() }}</p>
            @endif
            @if ($selected->status === \App\Enums\ReceiptStatus::Final)
                <section class="space-y-4 rounded-lg bg-zinc-100 p-4 dark:bg-zinc-800" aria-labelledby="receipt-payment-heading">
                    <div>
                        <flux:heading level="3" id="receipt-payment-heading">Catat pembayaran</flux:heading>
                        <dl class="mt-3">
                            <dt class="text-sm text-zinc-600 dark:text-zinc-400">Sisa tagihan</dt>
                            <dd class="mt-1 wrap-anywhere text-2xl font-semibold tabular-nums">{{ \App\Support\Rupiah::format($balance) }}</dd>
                        </dl>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 sm:items-end">
                        <flux:select wire:model.live="method" label="Metode pembayaran">@foreach(\App\Enums\PaymentMethod::cases() as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach</flux:select>
                        <flux:button type="button" variant="primary" wire:click="payRemaining('{{ $balance }}')" wire:confirm="Catat pembayaran {{ \App\Support\Rupiah::format($balance) }} melalui {{ \App\Enums\PaymentMethod::tryFrom($method)?->label() ?? 'metode yang dipilih' }}?" wire:loading.attr="disabled">Bayar sisa {{ \App\Support\Rupiah::format($balance) }}</flux:button>
                    </div>
                    <details class="space-y-3 text-sm" @if ($errors->hasAny(['paid_at', 'reference'])) open @endif>
                        <summary class="cursor-pointer font-medium">Tanggal & referensi pembayaran</summary>
                        <div class="grid gap-3 sm:grid-cols-2"><flux:input wire:model="paidAt" error:name="paid_at" label="Tanggal pembayaran" type="datetime-local" required/><flux:input wire:model="reference" label="Referensi (opsional)" maxlength="255"/></div>
                    </details>
                    <details class="space-y-3 text-sm" @if ($errors->has('amount')) open @endif>
                        <summary class="cursor-pointer font-medium">Catat nominal lain</summary>
                        <form wire:submit="pay" wire:confirm="Catat pembayaran ini? Pastikan jumlah dan metode benar." class="grid gap-3 sm:grid-cols-2 sm:items-end"><flux:input wire:model="amount" label="Jumlah (Rp)" inputmode="decimal" required/><flux:button type="submit" wire:loading.attr="disabled">Simpan pembayaran</flux:button></form>
                    </details>
                </section>
            @endif
            @if ($order && in_array($selected->status, [\App\Enums\ReceiptStatus::Final, \App\Enums\ReceiptStatus::Paid], true) && in_array($order->status, [\App\Enums\ServiceStatus::Completed, \App\Enums\ServiceStatus::ReadyForPickup], true))
                <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    <flux:button type="button" class="w-full sm:w-auto" wire:click="deliverService" wire:confirm="Motor benar-benar sudah diambil? Pengambilan dicatat terpisah dari pembayaran." wire:loading.attr="disabled">Motor sudah diambil</flux:button>
                </div>
            @endif
        @endif
        @if(!$selected || $selected->status === \App\Enums\ReceiptStatus::Draft)
        <form wire:submit="save" class="space-y-5">
            @if(!$selected)
            <div class="grid gap-4 md:grid-cols-2">
                <flux:select wire:model.live="serviceOrderId" error:name="service_order_id" label="Sumber transaksi"><option value="">Penjualan langsung (tanpa servis)</option>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->service_number }} · {{ $service->customer->name }}</option>@endforeach</flux:select>
                @if(!$serviceOrderId)<flux:select wire:model="customerId" error:name="customer_id" label="Pelanggan"><option value="">Umum</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }} · {{ $customer->phone }}</option>@endforeach</flux:select>@endif
            </div>
            @endif
            @if($serviceOrderId)<flux:text>Pekerjaan selesai dan spare part aktif diambil otomatis dari servis saat finalisasi. Tambahan manual ditulis di bawah.</flux:text>@endif
            @if(!$serviceOrderId)
            <search class="workshop-filters" aria-label="Filter produk bon"><flux:input wire:model.live.debounce.300ms="productSearch" label="Cari produk" placeholder="Nama atau SKU" type="search" maxlength="120" icon="magnifying-glass" /><flux:select wire:model.live="categoryId" label="Kategori produk"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</flux:select></search>
            @endif
            <div class="space-y-3">
                <flux:error name="items" />
                @foreach($items as $index => $line)
                @continue(!is_array($line) || !in_array($line['type'] ?? null, ['product', 'custom'], true))
                <div wire:key="receipt-line-{{ $editingId ?? 'new' }}-{{ $index }}" class="grid items-end gap-3 rounded-lg border border-zinc-200 bg-zinc-50 p-3 sm:grid-cols-2 xl:grid-cols-12 dark:border-zinc-700 dark:bg-zinc-800">
                    <div class="min-w-0 sm:col-span-2 xl:col-span-5">
                        @if($line['type'] === 'product')
                        <flux:select wire:model="items.{{ $index }}.inventory_item_id" label="Produk · harga dari server" required><option value="">Pilih produk</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->sku }} · {{ $product->name }} · {{ \App\Support\Rupiah::format($product->selling_price) }} · Stok {{ $product->current_stock }}</option>@endforeach</flux:select>
                        @else<flux:input wire:model="items.{{ $index }}.description" label="Biaya tambahan" maxlength="255" required/>@endif
                    </div>
                    <div class="min-w-0 xl:col-span-2"><flux:input wire:model="items.{{ $index }}.quantity" type="number" min="1" max="1000000" label="Jumlah" required/></div>
                    <div class="min-w-0 xl:col-span-3">@if($line['type'] === 'custom')<flux:input wire:model="items.{{ $index }}.unit_price" label="Harga satuan (Rp)" inputmode="decimal" required/>@else<flux:text>Harga dihitung saat bon disimpan atau difinalisasi.</flux:text>@endif</div>
                    <div class="xl:col-span-2"><flux:button type="button" size="sm" wire:click="removeItem({{ $index }})" aria-label="Hapus baris {{ $index+1 }}">Hapus baris</flux:button></div>
                </div>
                @endforeach
                @if(!$items)<p class="text-sm text-zinc-500">Belum ada baris tambahan. Pilih produk atau tambah biaya manual.</p>@endif
            </div>
            <div class="flex flex-wrap gap-3">@if(!$serviceOrderId)<flux:button type="button" wire:click="addItem('product')">Tambah produk</flux:button>@endif<flux:button type="button" wire:click="addItem('custom')">Tambah biaya</flux:button></div>
            <div class="grid gap-4 md:grid-cols-2"><flux:input wire:model="discount" label="Diskon total (Rp)" inputmode="decimal" required/><flux:textarea wire:model="notes" label="Catatan" rows="2" maxlength="5000"/></div>
            <div class="flex flex-wrap justify-end gap-3"><flux:button type="submit" variant="primary" wire:loading.attr="disabled">Simpan draf</flux:button>
                @if($selected)<flux:button type="button" wire:click="finalize" wire:confirm="Finalisasi bon ini? Input yang ditampilkan disimpan lalu bon diterbitkan. Harga produk terbaru digunakan; stok penjualan langsung dikurangi. Bon menjadi terkunci." wire:loading.attr="disabled">Finalisasi bon</flux:button>@endif
            </div>
        </form>
        @endif
        @if($selected)
        <div role="region" aria-labelledby="receipt-lines-caption" tabindex="0" class="workshop-table-scroll">
            <table class="workshop-responsive-table workshop-table" role="table">
                <caption id="receipt-lines-caption" class="sr-only">Baris bon tersimpan</caption>
                <thead role="rowgroup"><tr role="row">
                    <th role="columnheader" scope="col">Deskripsi</th>
                    <th role="columnheader" scope="col" class="text-end">Jumlah</th>
                    <th role="columnheader" scope="col" class="text-end">Harga (Rp)</th>
                    <th role="columnheader" scope="col" class="text-end">Total (Rp)</th>
                </tr></thead>
                <tbody role="rowgroup">
                    @foreach ($selected->items as $line)
                        <tr role="row">
                            <td role="cell" data-label="Deskripsi" class="wrap-anywhere">{{ $line->description }}</td>
                            <td role="cell" data-label="Jumlah" class="text-end tabular-nums">{{ $line->quantity }}</td>
                            <td role="cell" data-label="Harga (Rp)" class="text-end tabular-nums">{{ \App\Support\Rupiah::format($line->unit_price) }}</td>
                            <td role="cell" data-label="Total (Rp)" class="text-end tabular-nums">{{ \App\Support\Rupiah::format($line->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <dl class="grid gap-3 rounded-lg bg-zinc-50 p-4 text-sm sm:grid-cols-4 dark:bg-zinc-800"><div><dt>Subtotal</dt><dd class="font-semibold">{{ \App\Support\Rupiah::format($selected->subtotal) }}</dd></div><div><dt>Diskon</dt><dd>{{ \App\Support\Rupiah::format($selected->discount) }}</dd></div><div><dt>Total</dt><dd class="font-semibold">{{ \App\Support\Rupiah::format($selected->grand_total) }}</dd></div><div><dt>{{ $selected->payment_status->label() }}</dt><dd>Sisa {{ \App\Support\Rupiah::format($balance) }}</dd></div></dl>
        @if($selected->status !== \App\Enums\ReceiptStatus::Draft)<div class="flex flex-wrap gap-3"><flux:button href="{{ route('receipts.show',$selected) }}" target="_blank">Lihat / cetak bon</flux:button><flux:button href="{{ route('receipts.image',$selected) }}">Unduh PNG</flux:button><flux:button href="{{ route('receipts.pdf',$selected) }}">Unduh PDF</flux:button></div>@endif
        @if($selected->payments->isNotEmpty())
            <section class="space-y-3"><flux:heading level="3">Riwayat pembayaran</flux:heading>
                @foreach($selected->payments as $payment)
                    <p class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-800">{{ $payment->paid_at->format('d/m/Y H:i') }} · {{ $payment->method->label() }} · {{ \App\Support\Rupiah::format($payment->amount) }} · {{ $payment->reference }} @if($payment->reversed_at)<strong>Dibalik: {{ $payment->reversal_reason }}</strong>@endif</p>
                @endforeach
            </section>
        @endif
        @can('void', $selected)
            @if($selected->status === \App\Enums\ReceiptStatus::Voided)
                <flux:text>Alasan pembatalan: {{ $selected->void_reason }}</flux:text>
            @else
                <details class="space-y-3 border-t border-zinc-200 pt-4 text-sm dark:border-zinc-700" @if($errors->has('reason')) open @endif>
                    <summary class="cursor-pointer font-medium">Koreksi pembukuan</summary>
                    <flux:textarea wire:model="reason" label="Alasan pembatalan / pembalikan (wajib)" maxlength="2000" rows="2"/>
                    @foreach($selected->payments->whereNull('reversed_at') as $payment)
                        <div><flux:button type="button" size="sm" wire:click="reversePayment({{ $payment->id }})" wire:confirm="Balik pembayaran ini dalam pembukuan?" wire:loading.attr="disabled">Balik pembayaran {{ \App\Support\Rupiah::format($payment->amount) }} · {{ $payment->paid_at->format('d/m/Y H:i') }}</flux:button></div>
                    @endforeach
                    <p class="text-amber-700 dark:text-amber-300">Pembatalan bon mengembalikan stok dan membalik pembayaran aktif. Pengembalian uang melalui bank dilakukan terpisah.</p>
                    <flux:button type="button" variant="danger" wire:click="void" wire:confirm="Batalkan bon dan kembalikan stok? Pembayaran aktif akan dibalik dalam pembukuan." wire:loading.attr="disabled">Batalkan bon</flux:button>
                </details>
            @endif
        @endcan
        @endif
    </div>
</section>
