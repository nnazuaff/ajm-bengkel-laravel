<section class="mx-auto w-full max-w-5xl space-y-5">
    @if (session('status'))
        <p role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</p>
    @endif

    <article class="@container space-y-5" wire:key="service-detail-{{ $selectedOrder->id }}" aria-labelledby="detail-heading">
        @php
            $status = $selectedOrder->status;
            $offerQueueChoice = $managesWorkshop && $status === \App\Enums\ServiceStatus::Waiting;
            $canStart = in_array($status->value, ['waiting', 'inspection', 'approved', 'waiting_part'], true);
            $canDeliver = $managesWorkshop && in_array($status->value, ['completed', 'ready_for_pickup'], true);
        @endphp

        <header class="workshop-panel space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="wrap-anywhere text-sm font-medium text-zinc-600 tabular-nums dark:text-zinc-400">{{ $selectedOrder->service_number }}</p>
                    <flux:heading size="xl" level="1" id="detail-heading" class="mt-1 wrap-anywhere tracking-tight">{{ $selectedOrder->vehicle->license_plate }}</flux:heading>
                    <p class="mt-1 wrap-anywhere text-sm text-zinc-600 dark:text-zinc-400">{{ $selectedOrder->vehicle->brand }} {{ $selectedOrder->vehicle->model }} · <span class="tabular-nums">{{ number_format($selectedOrder->current_mileage, 0, ',', '.') }} km</span></p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <flux:badge :color="$status->color()">{{ $status->label() }}</flux:badge>
                    @unless ($offerQueueChoice)
                        <flux:button size="sm" :href="route('services.index')" wire:navigate icon="arrow-left">Daftar servis</flux:button>
                    @endunless
                </div>
            </div>
            <dl class="grid gap-3 text-sm @min-[30rem]:grid-cols-2">
                <div class="min-w-0">
                    <dt class="text-zinc-600 dark:text-zinc-400">Pelanggan</dt>
                    <dd class="mt-1 wrap-anywhere font-medium">{{ $selectedOrder->customer->name }} · <x-whatsapp-contact :phone="$selectedOrder->customer->phone" :name="$selectedOrder->customer->name" /></dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-zinc-600 dark:text-zinc-400">Diterima</dt>
                    <dd class="mt-1 wrap-anywhere font-medium tabular-nums">{{ $selectedOrder->received_at->format('d/m/Y H:i') }} · {{ $selectedOrder->source->label() }}</dd>
                </div>
            </dl>
        </header>

        <div @class(['grid gap-4', '@min-[42rem]:grid-cols-[minmax(0,1fr)_minmax(0,17rem)]' => $canStart || $canDeliver])>
            <section class="workshop-panel min-w-0" aria-labelledby="service-complaint-heading">
                <flux:heading level="2" id="service-complaint-heading">Keluhan pelanggan</flux:heading>
                <p class="mt-2 max-w-[65ch] wrap-anywhere text-sm leading-relaxed whitespace-pre-line">{{ $selectedOrder->complaint }}</p>
            </section>
            @if ($canStart || $canDeliver)
                <section class="workshop-panel space-y-3" aria-labelledby="service-action-heading">
                    <flux:heading level="2" id="service-action-heading">{{ $canDeliver ? 'Pengambilan motor' : 'Pengerjaan servis' }}</flux:heading>
                    @if ($offerQueueChoice)
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">Mulai jika motor langsung dikerjakan.</p>
                    @elseif ($canDeliver)
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">Catat saat motor diserahkan. Pembayaran dicatat terpisah.</p>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @if ($offerQueueChoice)
                            <flux:button variant="primary" wire:click="startService" wire:loading.attr="disabled" wire:target="startService">Mulai sekarang</flux:button>
                            <flux:button :href="route('services.index')" wire:navigate>Tetap di antrean</flux:button>
                        @elseif ($canStart)
                            <flux:button variant="primary" wire:click="startService" wire:loading.attr="disabled" wire:target="startService">{{ $status === \App\Enums\ServiceStatus::WaitingPart ? 'Lanjutkan servis' : 'Mulai servis' }}</flux:button>
                        @elseif ($canDeliver)
                            <flux:button wire:click="deliverService" wire:confirm="Motor benar-benar sudah diambil? Pembayaran dicatat terpisah." wire:loading.attr="disabled" wire:target="deliverService">Motor sudah diambil</flux:button>
                        @endif
                    </div>
                </section>
            @endif
        </div>
        <flux:error name="detail.status" />

        <div class="workshop-panel space-y-5">
            <details wire:ignore.self class="rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800" wire:key="service-notes-{{ $selectedOrder->id }}">
                <summary class="cursor-pointer font-medium">Diagnosis, catatan & rincian penerimaan</summary>
                <div class="mt-4 space-y-4">
                    <dl class="grid gap-3 text-sm @min-[28rem]:grid-cols-2 @min-[40rem]:grid-cols-4">
                        @foreach (['Diterima' => $selectedOrder->received_at, 'Mulai' => $selectedOrder->started_at, 'Selesai' => $selectedOrder->completed_at, 'Diambil' => $selectedOrder->delivered_at] as $label => $timestamp)
                            <div>
                                <dt class="text-zinc-600 dark:text-zinc-400">{{ $label }}</dt>
                                <dd class="mt-1 font-medium tabular-nums">
                                    @if ($timestamp)
                                        <time datetime="{{ $timestamp->toAtomString() }}">{{ $timestamp->format('d/m/Y H:i') }}</time>
                                    @else
                                        Belum dicatat
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                    @if (in_array($status->value, ['delivered', 'cancelled'], true))
                        <p class="text-sm">Order sudah ditutup. Diagnosis, catatan, dan status tidak dapat diubah.</p>
                        <p class="wrap-anywhere text-sm whitespace-pre-line">{{ $selectedOrder->diagnosis ?? 'Belum dicatat.' }}</p>
                        <p class="wrap-anywhere text-sm whitespace-pre-line">{{ $selectedOrder->notes }}</p>
                    @else
                        <form wire:submit="saveOrder" class="space-y-4">
                            @if (! $managesWorkshop)
                                <flux:field>
                                    <flux:label for="detail-status">Status pekerjaan servis</flux:label>
                                    <select id="detail-status" wire:model="detail.status" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-base sm:text-sm dark:border-zinc-600 dark:bg-zinc-900">
                                        @foreach ($allowedStatuses as $allowedStatus)
                                            <option value="{{ $allowedStatus->value }}">{{ $allowedStatus->label() }}</option>
                                        @endforeach
                                    </select>
                                    <flux:error name="detail.mechanic_id" />
                                </flux:field>
                            @endif
                            <flux:textarea wire:model.live.debounce.400ms="detail.diagnosis" label="Diagnosis mekanik" rows="2" maxlength="5000" />
                            <flux:textarea wire:model.live.debounce.400ms="detail.notes" label="Catatan servis" rows="2" maxlength="5000" />
                            <p class="text-sm text-zinc-600 dark:text-zinc-400">Simpan diagnosis dan catatan sebelum melanjutkan ke penyelesaian servis.</p>
                            <flux:button type="submit" wire:loading.attr="disabled" wire:target="saveOrder">Simpan perubahan</flux:button>
                        </form>
                    @endif
                </div>
            </details>
            <livewire:service-jobs :service-order-id="$selectedOrder->id" :key="'jobs-'.$selectedOrder->id" />
            <livewire:service-parts :service-order-id="$selectedOrder->id" :key="'parts-'.$selectedOrder->id" />
            <livewire:service-photos :service-order-id="$selectedOrder->id" :key="'photos-'.$selectedOrder->id" />
            @if ($managesWorkshop)
                <livewire:service-completion :service-order-id="$selectedOrder->id" :key="'completion-'.$selectedOrder->id" />
            @endif
        </div>
    </article>
</section>
