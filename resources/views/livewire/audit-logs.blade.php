<section class="mx-auto w-full max-w-7xl space-y-6">
    <header><flux:heading size="xl" level="1">Log audit</flux:heading><flux:text class="mt-1">Lihat siapa yang melakukan perubahan, apa tindakannya, dan kapan terjadi.</flux:text></header>
    <search class="workshop-filters" aria-label="Filter log audit">
        <flux:select wire:model.live="action" label="Tindakan"><option value="">Semua tindakan</option>@foreach ($actions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</flux:select>
        <flux:select wire:model.live="actorId" label="Pelaku"><option value="">Semua pelaku</option>@foreach ($actors as $actor)<option value="{{ $actor->id }}">{{ $actor->name }}{{ $actor->deleted_at ? ' (arsip)' : '' }}</option>@endforeach</flux:select>
        <flux:input wire:model.live="from" label="Dari tanggal" type="date" />
        <flux:input wire:model.live="to" label="Sampai tanggal" type="date" />
    </search>
    <p role="status" class="text-sm text-zinc-600 dark:text-zinc-400">{{ $logs->total() }} aktivitas <span wire:loading>· Memuat…</span></p>
    <div role="region" aria-labelledby="audit-table-caption" tabindex="0" class="workshop-table-scroll"><table class="workshop-responsive-table workshop-table" role="table"><caption id="audit-table-caption" class="sr-only">Riwayat audit bengkel</caption><thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Waktu</th><th role="columnheader" scope="col">Pelaku</th><th role="columnheader" scope="col">Tindakan</th><th role="columnheader" scope="col">Referensi</th></tr></thead><tbody role="rowgroup">
    @forelse ($logs as $log)<tr role="row" wire:key="audit-{{ $log->id }}"><td role="cell" data-label="Waktu" class="px-5 py-4 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td><td role="cell" data-label="Pelaku" class="px-5 py-4">{{ $log->actor?->name ?? 'Sistem' }}{{ $log->actor?->deleted_at ? ' (arsip)' : '' }}</td><td role="cell" data-label="Tindakan" class="px-5 py-4">{{ $actions[$log->action] }}</td><td role="cell" data-label="Referensi" class="px-5 py-4 tabular-nums">#{{ $log->entity_id }}</td></tr>@empty<tr role="row"><td role="cell" colspan="4" class="px-5 py-12 text-center text-zinc-500">Tidak ada aktivitas yang cocok dengan filter.</td></tr>@endforelse
    </tbody></table></div>{{ $logs->links() }}
</section>
