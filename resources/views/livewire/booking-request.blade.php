<div>
    <x-booking-whatsapp>
    <flux:modal :closable="false" :dismissible="false" name="booking-request" wire:model="showForm"
        class="w-[calc(100%-2rem)] min-w-0 max-w-3xl max-h-[calc(100dvh-2rem)] overflow-y-auto overscroll-contain p-4 sm:p-6"
        x-init="$el.querySelector('dialog')?.setAttribute('aria-labelledby', 'booking-form-heading')"
        x-on:cancel="$dispatch('booking-request-closed')">
        @if($showForm)
            <form x-on:submit.prevent="send($wire, $el)" class="space-y-5" aria-labelledby="booking-form-heading">
                <flux:heading size="lg" level="2" id="booking-form-heading">Buat booking</flux:heading>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">Periksa kontak dan data motor, lalu pilih waktu kedatangan yang kamu inginkan. AJM akan mengonfirmasi jadwalnya.</p>
                <fieldset class="ajm-booking-group">
                    <legend>Kontak</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="form.name" label="Nama" maxlength="120" required autocomplete="name" autofocus />
                        <flux:input wire:model="form.phone" label="Telepon / WhatsApp" type="tel" maxlength="20" required autocomplete="tel" placeholder="081234567890" />
                        <flux:input wire:model="form.email" label="Email (opsional)" type="email" maxlength="254" autocomplete="email" />
                    </div>
                </fieldset>
                <fieldset class="ajm-booking-group">
                    <legend>Motor</legend>
                    @if($ownVehicles->isNotEmpty())
                        <div class="space-y-2"><p class="text-sm font-medium">Pilih motor saya</p><div class="flex flex-wrap gap-2">
                            @foreach($ownVehicles as $ownVehicle)<flux:button type="button" size="sm" wire:click="useVehicle({{ $ownVehicle->id }})" wire:loading.attr="disabled">{{ $ownVehicle->license_plate }} · {{ $ownVehicle->brand }} {{ $ownVehicle->model }}</flux:button>@endforeach
                        </div><p class="text-sm text-zinc-600 dark:text-zinc-400">Pilih motor untuk mengisi datanya. Perbarui kilometer sesuai kondisi saat ini.</p></div>
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="form.license_plate" label="Pelat nomor" maxlength="20" required placeholder="B 1234 ABC" />
                        <flux:input wire:model="form.brand" label="Merek" maxlength="60" required />
                        <flux:input wire:model="form.model" label="Model / tipe" maxlength="100" required />
                        <flux:input wire:model="form.year" label="Tahun (opsional)" type="number" min="1900" max="{{ now()->year + 1 }}" step="1" />
                        <flux:input wire:model="form.current_mileage" label="Kilometer saat ini" type="number" min="0" max="2147483647" step="1" required />
                    </div>
                </fieldset>
                <fieldset class="ajm-booking-group">
                    <legend>Jadwal dan keluhan</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="form.booking_date" label="Tanggal kedatangan" type="date" min="{{ now()->toDateString() }}" max="{{ now()->addDays(90)->toDateString() }}" required />
                        <flux:input wire:model="form.arrival_time" label="Jam kedatangan (WIB)" type="time" min="08:00" max="17:00" required />
                        <flux:input wire:model="form.service_type" label="Jenis servis" maxlength="100" required placeholder="Servis berkala" />
                        <div class="sm:col-span-2"><flux:textarea wire:model="form.complaint" label="Keluhan" rows="3" maxlength="5000" required description="Ceritakan gejalanya dan kapan muncul." /></div>
                        <div class="sm:col-span-2"><flux:textarea wire:model="form.notes" label="Catatan tambahan (opsional)" rows="2" maxlength="5000" /></div>
                    </div>
                </fieldset>
                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <flux:button type="button" wire:click="closeForm">Batal</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit" x-bind:disabled="busy"><flux:icon.arrow-path x-cloak x-show="busy" class="size-4 animate-spin" /><span x-text="busy ? 'Menyimpan…' : 'Ajukan booking'">Ajukan booking</span></flux:button>
                </div>
            </form>
        @endif
    </flux:modal>
    </x-booking-whatsapp>
</div>
