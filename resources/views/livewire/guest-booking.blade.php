<section class="space-y-6">
    <x-booking-whatsapp guest>
    @unless ($submitted)
        <header class="mb-6 space-y-2">
            <a href="{{ route('home') }}" wire:navigate class="inline-flex min-h-8 items-center gap-2 text-sm font-medium underline underline-offset-4">← Beranda</a>
            <flux:heading size="xl" level="1">Booking tanpa akun</flux:heading>
            <flux:text class="max-w-prose">Isi kontak, data motor, dan jadwal yang kamu inginkan. AJM akan menghubungi kamu untuk mengonfirmasi jadwal.</flux:text>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">Punya akun? <a href="{{ route('booking.mine') }}" class="font-medium underline underline-offset-4" wire:navigate>Pakai motor yang sudah terhubung</a>.</p>
        </header>
        <form x-on:submit.prevent="send($wire, $el)" class="workshop-panel space-y-6">
            <x-validation-summary :inline="['form.name', 'form.phone', 'form.email', 'form.license_plate', 'form.brand', 'form.model', 'form.year', 'form.current_mileage', 'form.booking_date', 'form.arrival_time', 'form.service_type', 'form.complaint', 'form.notes']" />
            <fieldset class="ajm-booking-group"><legend>Kontak</legend><div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="form.name" label="Nama" required maxlength="120" autocomplete="name" />
                <flux:input wire:model="form.phone" label="Telepon / WhatsApp" type="tel" required maxlength="30" autocomplete="tel" placeholder="081234567890" />
                <flux:input wire:model="form.email" label="Email (opsional)" type="email" maxlength="254" autocomplete="email" />
            </div></fieldset>
            <fieldset class="ajm-booking-group"><legend>Motor</legend><div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="form.license_plate" label="Pelat nomor" required maxlength="20" placeholder="D 1234 ABC" />
                <flux:input wire:model="form.brand" label="Merek" required maxlength="60" />
                <flux:input wire:model="form.model" label="Model / tipe" required maxlength="100" />
                <flux:input wire:model="form.year" label="Tahun (opsional)" type="number" min="1900" max="{{ now()->year + 1 }}" />
                <flux:input wire:model="form.current_mileage" label="Kilometer saat ini" type="number" min="0" max="2147483647" required />
            </div></fieldset>
            <fieldset class="ajm-booking-group"><legend>Jadwal dan keluhan</legend><div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="form.booking_date" label="Tanggal kedatangan" type="date" min="{{ now()->toDateString() }}" max="{{ now()->addDays(90)->toDateString() }}" required />
                <flux:input wire:model="form.arrival_time" label="Jam kedatangan (WIB)" type="time" min="08:00" max="17:00" required />
                <flux:input wire:model="form.service_type" label="Jenis servis" required maxlength="100" placeholder="Servis berkala" />
                <div class="sm:col-span-2"><flux:textarea wire:model="form.complaint" label="Keluhan" rows="3" maxlength="5000" required description="Ceritakan gejalanya dan kapan muncul." /></div>
                <div class="sm:col-span-2"><flux:textarea wire:model="form.notes" label="Catatan tambahan (opsional)" rows="2" maxlength="5000" /></div>
            </div></fieldset>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                <p class="max-w-prose text-sm text-zinc-600 dark:text-zinc-400">Setelah tersimpan, detail booking bisa diteruskan ke AJM via WhatsApp.</p>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit" x-bind:disabled="busy"><flux:icon.arrow-path x-cloak x-show="busy" class="size-4 animate-spin" /><span x-text="busy ? 'Menyimpan…' : 'Ajukan booking'">Ajukan booking</span></flux:button>
            </div>
        </form>
    @endunless
    </x-booking-whatsapp>
</section>
