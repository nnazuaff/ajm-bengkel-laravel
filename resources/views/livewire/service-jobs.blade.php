<section class="space-y-4 border-t border-zinc-200 pt-5 dark:border-zinc-800" aria-labelledby="jobs-heading-{{ $serviceOrderId }}">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <flux:heading level="2" id="jobs-heading-{{ $serviceOrderId }}">Pekerjaan yang dilakukan</flux:heading>
        @if (! $locked)<flux:button type="button" size="sm" icon="plus" wire:click="create" wire:loading.attr="disabled">Tambah pekerjaan</flux:button>@endif
    </header>
    @if ($managesWorkshop && ! $locked)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            @if ($existingOilJob)
                <p class="text-sm font-medium">Jasa ganti oli sudah tercatat.</p>
            @else
                <flux:button type="button" icon="plus" wire:click="addOilChange(@js($oilRate), @js($latestOilJobId))" wire:loading.attr="disabled">Ganti oli{{ $oilRate !== null ? ' · '.$this->formatMoney($oilRate) : '' }}</flux:button>
            @endif
            @if ($oilRate !== null || $existingOilJob)
                <flux:button type="button" variant="ghost" wire:click="openOilRate" wire:loading.attr="disabled">{{ $oilRate === null ? 'Atur tarif' : 'Ubah tarif' }}</flux:button>
            @endif
        </div>
        @if (! $showForm)<flux:error name="form.oil_rate" />@endif
    @endif
    @if (session('jobStatus'))<p role="status" class="text-sm text-emerald-700 dark:text-emerald-300">{{ session('jobStatus') }}</p>@endif
    @if (! $showForm || $oilMode === null)<flux:error name="form.status" />@endif
    @if ($locked)<p role="status" class="text-sm text-zinc-500">Pekerjaan terkunci karena order sudah selesai atau ditutup. Riwayat tetap dapat dilihat.</p>@endif
    <flux:modal name="service-job-{{ $serviceOrderId }}" wire:model="showForm" :closable="false" :dismissible="false" class="w-[calc(100%-2rem)] max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto" aria-labelledby="job-form-heading-{{ $serviceOrderId }}">
        @if ($showForm && $oilMode !== null)
            <form wire:submit="save" class="space-y-4" wire:key="oil-rate-{{ $serviceOrderId }}" x-init="$nextTick(() => $el.querySelector('input')?.focus())">
                <flux:heading level="3" id="job-form-heading-{{ $serviceOrderId }}">Tarif jasa ganti oli</flux:heading>
                <flux:input wire:model="form.labor_price" label="Tarif jasa (Rp)" type="text" inputmode="decimal" maxlength="15" required description="Isi 0 jika jasanya gratis. Pilih oli yang dipakai di bagian suku cadang." />
                <flux:error name="form.oil_rate" /><flux:error name="form.status" />
                <p class="text-sm text-zinc-500">Tarif ini dipakai saat menambah ganti oli di servis berikutnya.</p>
                <div class="flex flex-wrap justify-end gap-2">
                    <flux:button type="button" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">{{ $oilMode === 'add' ? 'Simpan tarif dan tambah jasa' : 'Simpan tarif' }}</flux:button>
                </div>
            </form>
        @elseif ($showForm)
            <form wire:submit="save" class="space-y-4" aria-labelledby="job-form-heading-{{ $serviceOrderId }}" wire:key="job-form-{{ $serviceOrderId }}-{{ $editingId ?? 'new' }}" x-init="$nextTick(() => $el.querySelector('input')?.focus())">
                <flux:heading level="3" id="job-form-heading-{{ $serviceOrderId }}">{{ $editingId ? 'Ubah pekerjaan' : 'Pekerjaan baru' }}</flux:heading>
                <flux:input wire:model="form.name" label="Nama pekerjaan" maxlength="120" required placeholder="Contoh: bersihkan rem belakang" />
                @if (! $managesWorkshop)
                    <flux:field><flux:label for="job-status-{{ $serviceOrderId }}">Status pekerjaan</flux:label><select id="job-status-{{ $serviceOrderId }}" wire:model="form.status" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900">@foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach</select></flux:field>
                @endif
                <flux:textarea wire:model="form.description" label="Rincian tindakan (opsional)" rows="2" maxlength="5000" />
                @if ($managesWorkshop)
                    <flux:input wire:model="form.labor_price" label="Harga jasa (Rp)" type="text" inputmode="decimal" required maxlength="15" description="Tanpa pemisah ribuan; titik untuk desimal." />
                    <p class="text-sm text-zinc-500">Seluruh pekerjaan aktif diselesaikan bersama saat menerbitkan nota.</p>
                @else
                    <p class="text-sm text-zinc-500">Pekerjaan baru ditugaskan kepada Anda. Harga jasa dan pembatalan dikelola admin.</p>
                @endif
                <flux:error name="form.labor_price" /><flux:error name="form.mechanic_id" /><flux:error name="form.status" />
                <flux:textarea wire:model="form.notes" label="Catatan pekerjaan (opsional)" rows="2" maxlength="5000" />
                <p class="text-xs text-zinc-500">Menutup form membuang perubahan yang belum disimpan.</p>
                <div class="flex flex-wrap justify-end gap-3"><flux:button type="button" wire:click="closeForm">Batal</flux:button><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Simpan pekerjaan</flux:button></div>
            </form>
        @endif
    </flux:modal>
    <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
        @forelse ($jobs as $job)
            <li wire:key="service-job-{{ $job->id }}" class="space-y-2 py-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1"><h3 class="break-words text-sm font-semibold">{{ $job->name }}</h3>@if ($managesWorkshop)<p class="mt-1 text-sm text-zinc-500">{{ $this->formatMoney($job->labor_price) }}</p>@endif</div>
                    @if (! $managesWorkshop || $job->status === \App\Enums\ServiceJobStatus::Cancelled)<flux:badge :color="$job->status->color()" size="sm">{{ $job->status->label() }}</flux:badge>@endif
                </div>
                @if ($job->description)<p class="whitespace-pre-line break-words text-sm">{{ $job->description }}</p>@endif
                @if ($job->notes)<p class="whitespace-pre-line break-words text-sm text-zinc-500">{{ $job->notes }}</p>@endif
                @if (! $locked && in_array($job->status, [\App\Enums\ServiceJobStatus::Pending, \App\Enums\ServiceJobStatus::InProgress], true))
                    <div class="flex flex-wrap gap-2"><flux:button type="button" size="sm" variant="ghost" wire:click="edit({{ $job->id }})" wire:loading.attr="disabled" aria-label="Ubah pekerjaan {{ $job->name }}">Ubah</flux:button>@if ($managesWorkshop)<flux:button type="button" size="sm" variant="ghost" wire:click="cancel({{ $job->id }})" wire:confirm="Batalkan pekerjaan ini? Riwayat tetap tersimpan; harga tidak masuk subtotal." wire:loading.attr="disabled" aria-label="Batalkan pekerjaan {{ $job->name }}">Batalkan</flux:button>@endif</div>
                @endif
            </li>
        @empty
            <li class="py-4 text-sm text-zinc-500">Belum ada pekerjaan{{ $managesWorkshop ? '' : ' yang dapat Anda akses' }}.</li>
        @endforelse
    </ul>
    @if ($managesWorkshop)<p class="flex justify-between gap-3 text-sm"><span>Subtotal jasa (tanpa pekerjaan dibatalkan)</span><strong>{{ $laborSubtotal }}</strong></p>@endif
</section>
