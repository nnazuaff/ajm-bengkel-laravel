<section class="mx-auto w-full max-w-5xl space-y-5">
    @if (session('status'))<p role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</p>@endif
    <article class="workshop-panel space-y-5" wire:key="service-detail-{{ $selectedOrder->id }}" aria-labelledby="detail-heading">
        @php($offerQueueChoice = $managesWorkshop && $selectedOrder->status === \App\Enums\ServiceStatus::Waiting)
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div><flux:heading size="xl" level="1" id="detail-heading">{{ $selectedOrder->vehicle->license_plate }}</flux:heading><p class="mt-1 text-sm text-zinc-500">{{ $selectedOrder->service_number }} · {{ $selectedOrder->vehicle->brand }} {{ $selectedOrder->vehicle->model }} · {{ $selectedOrder->current_mileage }} km</p></div>
            <div class="flex flex-wrap items-center gap-3">
                <flux:badge :color="$selectedOrder->status->color()">{{ $selectedOrder->status->label() }}</flux:badge>
                @unless ($offerQueueChoice)<flux:button size="sm" :href="route('services.index')" wire:navigate icon="arrow-left">Daftar servis</flux:button>@endunless
            </div>
        </header>
        <p class="text-sm">{{ $selectedOrder->customer->name }} · <x-whatsapp-contact :phone="$selectedOrder->customer->phone" :name="$selectedOrder->customer->name" /></p>
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800"><h2 class="text-sm font-medium">Keluhan pelanggan</h2><p class="mt-2 whitespace-pre-line break-words text-sm">{{ $selectedOrder->complaint }}</p></div>
        <flux:error name="detail.status" />
        <div class="flex flex-wrap gap-3">
            @if ($offerQueueChoice)
                <flux:button variant="primary" wire:click="startService" wire:loading.attr="disabled">Mulai sekarang</flux:button>
                <flux:button :href="route('services.index')" wire:navigate>Tetap di antrean</flux:button>
            @elseif (in_array($selectedOrder->status->value, ['waiting', 'inspection', 'approved', 'waiting_part'], true))
                <flux:button variant="primary" wire:click="startService" wire:loading.attr="disabled">{{ $selectedOrder->status->value === 'waiting_part' ? 'Lanjutkan servis' : 'Mulai servis' }}</flux:button>
            @endif
            @if ($managesWorkshop && in_array($selectedOrder->status->value, ['completed', 'ready_for_pickup'], true))<flux:button wire:click="deliverService" wire:confirm="Motor benar-benar sudah diambil? Pembayaran dicatat terpisah." wire:loading.attr="disabled">Motor sudah diambil</flux:button>@endif
        </div>
        <livewire:service-jobs :service-order-id="$selectedOrder->id" :key="'jobs-'.$selectedOrder->id" />
        <livewire:service-parts :service-order-id="$selectedOrder->id" :key="'parts-'.$selectedOrder->id" />
        <livewire:service-photos :service-order-id="$selectedOrder->id" :key="'photos-'.$selectedOrder->id" />
        <details wire:ignore.self class="border-t border-zinc-200 pt-4 dark:border-zinc-800" wire:key="service-notes-{{ $selectedOrder->id }}">
            <summary class="cursor-pointer text-sm font-medium">Diagnosis, catatan & rincian penerimaan</summary>
            <div class="mt-4 space-y-4">
                <p class="text-sm text-zinc-500">Diterima {{ $selectedOrder->received_at->format('d/m/Y H:i') }} · Mulai {{ $selectedOrder->started_at?->format('d/m/Y H:i') ?? 'belum dicatat' }} · Selesai {{ $selectedOrder->completed_at?->format('d/m/Y H:i') ?? 'belum' }} · Diambil {{ $selectedOrder->delivered_at?->format('d/m/Y H:i') ?? 'belum' }}</p>
                @if (in_array($selectedOrder->status->value, ['delivered', 'cancelled'], true))
                    <p class="text-sm">Order sudah ditutup. Diagnosis, catatan, dan status tidak dapat diubah.</p><p class="whitespace-pre-line text-sm">{{ $selectedOrder->diagnosis ?? 'Belum dicatat.' }}</p><p class="whitespace-pre-line text-sm">{{ $selectedOrder->notes }}</p>
                @else
                    <form wire:submit="saveOrder" class="space-y-4">
                        @if (! $managesWorkshop)<flux:field><flux:label for="detail-status">Status pekerjaan servis</flux:label><select id="detail-status" wire:model="detail.status" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900">@foreach ($allowedStatuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach</select><flux:error name="detail.mechanic_id" /></flux:field>@endif
                        <flux:textarea wire:model.live.debounce.400ms="detail.diagnosis" label="Diagnosis mekanik" rows="2" maxlength="5000" />
                        <flux:textarea wire:model.live.debounce.400ms="detail.notes" label="Catatan servis" rows="2" maxlength="5000" />
                        <flux:button type="submit" wire:loading.attr="disabled">Simpan perubahan</flux:button>
                        <p class="text-xs text-zinc-500">Simpan catatan sebelum membuka penyelesaian. Membuka atau mulai servis tidak otomatis menyimpan catatan.</p>
                    </form>
                @endif
            </div>
        </details>
        @if ($managesWorkshop)<livewire:service-completion :service-order-id="$selectedOrder->id" :key="'completion-'.$selectedOrder->id" />@endif
    </article>
</section>
