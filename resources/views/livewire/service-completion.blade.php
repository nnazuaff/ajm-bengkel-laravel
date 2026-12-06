<section x-data class="space-y-3 border-t border-zinc-200 pt-5 dark:border-zinc-800" aria-label="Penyelesaian dan nota">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm">Total sementara jasa + part <strong class="ml-2">{{ $this->formatMoney($subtotal) }}</strong></p>
        @if ($canReview)<flux:button variant="primary" wire:click="openReview" wire:loading.attr="disabled" x-ref="reviewTrigger">Selesai & buat nota</flux:button>@endif
        @if ($receipt)<flux:button :href="route('receipts.edit', $receipt)" wire:navigate>Buka nota{{ in_array($receipt->status->value, ['final', 'paid'], true) ? ' / pembayaran' : '' }}</flux:button>@endif
    </div>
    @if (! $showReview)<flux:error name="review_version" />@endif
    {{-- Flux places arbitrary attributes on ui-modal; the accessible name belongs on its dialog. --}}
    <flux:modal name="service-completion-{{ $serviceOrderId }}" wire:model="showReview" :closable="false" :dismissible="false" class="w-[calc(100%-2rem)] max-w-2xl max-h-[calc(100dvh-2rem)] overflow-y-auto"
        x-init="$el.querySelector('dialog')?.setAttribute('aria-labelledby', 'completion-heading-{{ $serviceOrderId }}')"
        x-on:close="$nextTick(() => $refs.reviewTrigger?.focus())">
        @if ($showReview && $review)
            <form wire:submit="confirm" class="space-y-5" x-data="{ discountDirty: false }" x-on:submit.capture="if (discountDirty) { $event.preventDefault(); $event.stopImmediatePropagation(); document.activeElement?.blur(); }">
                <div><flux:heading level="2" size="lg" id="completion-heading-{{ $serviceOrderId }}">Periksa servis & nota</flux:heading><flux:text>{{ $order->service_number }} · {{ $order->vehicle->license_plate }}</flux:text></div>
                <p class="text-sm text-zinc-500">Konfirmasi menyelesaikan semua pekerjaan aktif dan menerbitkan nota. Pembayaran dan motor diambil dicatat terpisah. Hanya data yang sudah disimpan masuk nota.</p>
                <ul class="divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    @foreach ($review['jobs'] as $job)<li class="flex justify-between gap-3 py-2" wire:key="review-job-{{ $job['id'] }}"><span>{{ $job['name'] }}{{ $job['status'] === 'cancelled' ? ' (dibatalkan, tidak ditagih)' : '' }}</span><span class="whitespace-nowrap">{{ $this->formatMoney($job['labor_price']) }}</span></li>@endforeach
                    @foreach ($review['parts'] as $part)<li class="flex justify-between gap-3 py-2" wire:key="review-part-{{ $part['id'] }}"><span class="min-w-0 break-words">{{ $part['description'] }} × {{ $part['quantity'] }}<span class="mt-1 block text-xs text-zinc-500">{{ $this->formatMoney($part['unit_price']) }} / unit</span></span><span class="whitespace-nowrap">{{ $this->formatMoney($part['subtotal']) }}</span></li>@endforeach
                    @foreach ($review['custom'] ?? [] as $line)<li class="flex justify-between gap-3 py-2" wire:key="review-custom-{{ $line['id'] }}"><span class="min-w-0 break-words">{{ $line['description'] }} × {{ $line['quantity'] }}<span class="mt-1 block text-xs text-zinc-500">{{ $this->formatMoney($line['unit_price']) }} / unit</span></span><span class="whitespace-nowrap">{{ $this->formatMoney($line['subtotal']) }}</span></li>@endforeach
                </ul>
                <flux:textarea wire:model="diagnosis" label="Diagnosis hasil pemeriksaan" rows="2" maxlength="5000" required autofocus description="Catat hasil pemeriksaan sebenarnya; wajib sebelum servis selesai." />
                <flux:input wire:model.blur="discount" label="Diskon (Rp)" inputmode="decimal" maxlength="15" description="Opsional. Contoh: 5000, tanpa pemisah ribuan." x-on:input="discountDirty = true" x-on:blur="$wire.$refresh().finally(() => discountDirty = false)" />
                <flux:textarea wire:model="notes" label="Catatan nota (opsional)" rows="2" maxlength="5000" />
                <dl class="space-y-2 text-sm"><div class="flex justify-between"><dt>Subtotal</dt><dd>{{ $this->formatMoney($review['subtotal']) }}</dd></div><div class="flex justify-between font-semibold"><dt>Total review</dt><dd>{{ $this->formatMoney($review['grand_total']) }}</dd></div></dl>
                <p x-show="discountDirty" x-cloak role="status" class="text-xs text-zinc-500">Menghitung total…</p>
                <flux:error name="review_version" />
                @php($unboundErrors = collect($errors->getMessages())->except(['diagnosis', 'discount', 'notes', 'review_version'])->flatten()->unique())
                @if ($unboundErrors->isNotEmpty())<div role="alert" class="space-y-1 text-sm text-red-600 dark:text-red-400">@foreach ($unboundErrors as $error)<p>{{ $error }}</p>@endforeach</div>@endif
                <div class="flex flex-wrap justify-end gap-3"><flux:button type="button" wire:click="closeReview">Kembali</flux:button>@if ($errors->has('review_version'))<flux:button type="button" wire:click="refreshReview" wire:loading.attr="disabled">Periksa perubahan</flux:button>@endif<flux:button type="submit" variant="primary" x-bind:disabled="discountDirty" wire:loading.attr="disabled" wire:target="confirm,refreshReview,discount,$refresh">Selesaikan servis &amp; terbitkan nota</flux:button></div>
            </form>
        @endif
    </flux:modal>
</section>
