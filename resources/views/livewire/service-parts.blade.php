<section class="space-y-4 border-t border-zinc-200 pt-5 dark:border-zinc-800" aria-labelledby="parts-heading-{{ $serviceOrderId }}">
    <header class="flex flex-wrap items-center justify-between gap-3"><flux:heading level="2" id="parts-heading-{{ $serviceOrderId }}">Part servis</flux:heading>@if (! $locked)<flux:button size="sm" icon="plus" wire:click="openForm">Tambah part</flux:button>@endif</header>
    @if (session('partStatus'))<p role="status" class="text-sm text-emerald-700 dark:text-emerald-300">{{ session('partStatus') }}</p>@endif
    <flux:error name="status" />
    @if ($locked)<p class="text-sm text-zinc-500">Part terkunci karena servis sudah selesai/ditutup atau bon telah final.</p>@endif
    <flux:modal name="service-part-{{ $serviceOrderId }}" wire:model="showForm" :closable="false" :dismissible="false" class="w-[calc(100%-2rem)] max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto" aria-labelledby="part-form-heading-{{ $serviceOrderId }}">
        <form wire:submit="usePart" class="space-y-4">
            <flux:heading level="3" id="part-form-heading-{{ $serviceOrderId }}">Pakai part</flux:heading>
            <p class="text-sm text-zinc-500">Stok berkurang saat disimpan. Pengembalian tetap tercatat.</p>
            <flux:input wire:model.live.debounce.300ms="search" label="Cari part tersedia" type="search" maxlength="120" placeholder="Nama atau SKU" />
            <flux:field><flux:label for="part-picker-{{ $serviceOrderId }}">Part</flux:label><select id="part-picker-{{ $serviceOrderId }}" wire:model="inventoryItemId" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900" required><option value="">Pilih part</option>@foreach ($matches as $item)<option value="{{ $item->id }}">{{ $item->sku }} · {{ $item->name }} · stok {{ $item->current_stock }} {{ $item->unit }}@if ($managesWorkshop) · {{ $this->formatMoney($item->selling_price) }}@endif</option>@endforeach</select><flux:error name="inventoryItemId" /></flux:field>
            <flux:input wire:model="quantity" label="Jumlah" type="number" min="1" max="2147483647" step="1" required />
            <flux:error name="unit_price" /><flux:error name="status" />
            @if ($refineSearch)<p class="text-sm text-amber-700 dark:text-amber-300">Lebih dari 30 part cocok. Perjelas pencarian.</p>@elseif ($matches->isEmpty())<p class="text-sm text-zinc-500">Tidak ada part aktif dengan stok tersedia.</p>@endif
            <p class="text-xs text-zinc-500">Menutup form membuang pilihan yang belum disimpan.</p>
            <div class="flex flex-wrap justify-end gap-3"><flux:button type="button" wire:click="closeForm">Batal</flux:button><flux:button type="submit" variant="primary" wire:loading.attr="disabled">Pakai part</flux:button></div>
        </form>
    </flux:modal>
    <ul class="divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
        @forelse ($parts as $part)<li wire:key="service-part-{{ $part->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="break-words font-medium">{{ $part->description }} × {{ $part->quantity }}</p>@if ($managesWorkshop)<p class="mt-1 text-zinc-500">{{ $this->formatMoney($part->unit_price) }} / unit · {{ $this->formatMoney($part->subtotal) }}</p>@endif</div>@if ($part->returned_at)<flux:badge color="zinc">Dikembalikan</flux:badge>@elseif (! $locked)<flux:button size="sm" variant="ghost" wire:click="returnPart({{ $part->id }})" wire:confirm="Kembalikan seluruh jumlah part ini? Stok dipulihkan; riwayat tetap tersimpan." wire:loading.attr="disabled" aria-label="Kembalikan {{ $part->description }}">Kembalikan</flux:button>@else<flux:badge color="green">Terpakai</flux:badge>@endif</li>@empty<li class="py-4 text-zinc-500">Belum ada part terpakai.</li>@endforelse
    </ul>
    @if ($managesWorkshop)<p class="flex justify-between gap-3 text-sm"><span>Subtotal part</span><strong>{{ $partsSubtotal }}</strong></p>@endif
</section>
