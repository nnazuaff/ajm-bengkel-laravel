<section class="mx-auto w-full max-w-7xl space-y-6">
    <header>
        <flux:heading size="xl" level="1">Laporan harian</flux:heading>
        <flux:text class="mt-1">Rekap penerimaan, pembalikan, servis selesai, dan pergerakan stok per hari. Bukan laporan laba.</flux:text>
    </header>

    <form wire:submit="apply" class="workshop-panel flex flex-wrap items-end gap-4" aria-label="Periode laporan">
        <div class="w-full sm:w-auto"><flux:input wire:model="from" label="Dari tanggal" type="date" required /></div>
        <div class="w-full sm:w-auto"><flux:input wire:model="to" label="Sampai tanggal" type="date" required /></div>
        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="apply">Tampilkan</flux:button>
        <span wire:loading wire:target="apply" role="status" class="text-sm text-zinc-600 dark:text-zinc-400">Memuat laporan…</span>
    </form>

    <section class="space-y-3" aria-labelledby="report-summary-heading">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <flux:heading level="2" size="lg" id="report-summary-heading">Ringkasan periode</flux:heading>
                <p role="status" class="mt-1 text-sm text-zinc-600 tabular-nums dark:text-zinc-400">{{ $appliedFrom }} s.d. {{ $appliedTo }} · {{ $days->count() }} hari beraktivitas</p>
            </div>
            <div class="flex flex-wrap gap-2" role="group" aria-label="Unduh laporan untuk periode yang ditampilkan">
                <flux:button size="sm" href="{{ route('reports.export', ['from' => $appliedFrom, 'to' => $appliedTo]) }}" icon="arrow-down-tray">Unduh CSV</flux:button>
                <flux:button size="sm" href="{{ route('reports.export', ['from' => $appliedFrom, 'to' => $appliedTo, 'format' => 'xlsx']) }}" icon="arrow-down-tray">Unduh XLSX</flux:button>
                <flux:button size="sm" href="{{ route('reports.export', ['from' => $appliedFrom, 'to' => $appliedTo, 'format' => 'pdf']) }}" icon="arrow-down-tray">Unduh PDF</flux:button>
            </div>
        </div>
        <dl class="workshop-panel grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach (['gross' => 'Penerimaan bruto', 'reversed' => 'Pembalikan', 'net' => 'Arus bersih', 'active' => 'Penerimaan masih aktif'] as $key => $label)
                <div class="flex min-w-0 flex-col">
                    <dt class="text-sm text-zinc-600 dark:text-zinc-400">{{ $label }}</dt>
                    <dd class="mt-auto wrap-anywhere pt-1 text-xl font-semibold tabular-nums">{{ \App\Support\Rupiah::format($totals[$key]) }}</dd>
                </div>
            @endforeach
        </dl>
        <details class="text-sm text-zinc-600 dark:text-zinc-400">
            <summary class="w-fit cursor-pointer rounded-sm py-1 font-medium">Cara membaca laporan</summary>
            <p class="mt-2 max-w-[80ch]">Penerimaan dicatat menurut tanggal bayar, pembalikan menurut tanggal koreksi. Arus bersih adalah penerimaan bruto dikurangi pembalikan dalam periode ini dan bisa negatif. Penerimaan aktif mengecualikan pembayaran yang dibalik kapan pun. Koreksi pembukuan tidak mengembalikan uang secara otomatis.</p>
        </details>
    </section>

    <div role="region" aria-labelledby="report-table-caption" tabindex="0" class="workshop-table-scroll">
        <table class="workshop-responsive-table workshop-table" role="table">
            <caption id="report-table-caption" class="sr-only">Rekap harian penerimaan bengkel</caption>
            <thead role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Tanggal</th>
                    <th role="columnheader" scope="col" class="text-end">Bruto</th>
                    <th role="columnheader" scope="col" class="text-end">Pembalikan</th>
                    <th role="columnheader" scope="col" class="text-end">Bersih</th>
                    <th role="columnheader" scope="col" class="text-end">Aktif</th>
                    <th role="columnheader" scope="col" class="text-end">Servis selesai</th>
                    <th role="columnheader" scope="col" class="text-end">Stok masuk / keluar</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @forelse ($days as $day)
                    <tr role="row" wire:key="report-{{ $day['date'] }}">
                        <td role="cell" data-label="Tanggal" class="font-medium whitespace-nowrap tabular-nums">{{ $day['date'] }}</td>
                        @foreach (['gross' => 'Bruto', 'reversed' => 'Pembalikan', 'net' => 'Bersih', 'active' => 'Aktif'] as $key => $label)
                            <td role="cell" data-label="{{ $label }}" class="text-end whitespace-nowrap tabular-nums">{{ \App\Support\Rupiah::format($day[$key]) }}</td>
                        @endforeach
                        <td role="cell" data-label="Servis selesai" class="text-end tabular-nums">{{ $day['services'] }}</td>
                        <td role="cell" data-label="Stok masuk / keluar" class="text-end whitespace-nowrap tabular-nums">{{ $day['stock_in'] }} / {{ $day['stock_out'] }}</td>
                    </tr>
                @empty
                    <tr role="row"><td role="cell" colspan="7" class="!py-10 text-center text-zinc-600 dark:text-zinc-400">Tidak ada aktivitas dalam rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
