<div>
    <flux:modal :closable="false" :dismissible="false" name="walk-in-intake" wire:model="showIntake"
        class="w-[calc(100%-2rem)] min-w-0 max-w-3xl max-h-[calc(100dvh-2rem)] overflow-y-auto overscroll-contain p-4 sm:p-6"
        x-init="$el.querySelector('dialog')?.setAttribute('aria-labelledby', 'intake-heading')"
        x-on:close="$dispatch('walk-in-closed')">
        @if ($showIntake)
        <form wire:submit="receiveWalkIn" novalidate class="space-y-5" aria-labelledby="intake-heading"
            x-on:walk-in-invalid.window="requestAnimationFrame(() => {
                const field = $el.querySelector('[aria-invalid=true]') ?? $refs.errorSummary;
                if (field) {
                    field.focus({ preventScroll: true });
                    field.scrollIntoView({ block: 'center', behavior: 'instant' });
                }
            })">
            <header class="space-y-1">
                <flux:heading level="2" size="lg" id="intake-heading">Terima motor</flux:heading>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">Pilih motor, lalu isi kilometer dan keluhan saat diterima.</p>
            </header>

            <fieldset class="space-y-3">
                <legend class="mb-2 font-semibold">Motor dan pelanggan</legend>
                @unless ($selectedVehicle)
                    <div class="flex flex-wrap gap-2">
                        <flux:button type="button" size="sm" :variant="$newVehicle ? 'ghost' : 'outline'" wire:click="useExistingVehicle" :aria-pressed="! $newVehicle">Motor terdaftar</flux:button>
                        <flux:button type="button" size="sm" :variant="$newVehicle ? 'outline' : 'ghost'" wire:click="useNewVehicle" :aria-pressed="$newVehicle">Motor baru</flux:button>
                    </div>
                @endunless
                @if ($selectedVehicle)
                    <div wire:key="selected-intake-vehicle-{{ $selectedVehicle->id }}"
                        x-init="$nextTick(() => document.getElementById('intake-mileage')?.focus())"
                        class="flex flex-wrap items-start justify-between gap-3 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-900">
                        <div class="min-w-0 text-sm">
                            <p class="wrap-anywhere font-semibold">{{ $selectedVehicle->license_plate }} · {{ $selectedVehicle->brand }} {{ $selectedVehicle->model }}</p>
                            <p class="mt-1 wrap-anywhere">{{ $selectedVehicle->customer->name }} · <x-whatsapp-contact :phone="$selectedVehicle->customer->phone" :name="$selectedVehicle->customer->name" /></p>
                            <p class="mt-1 text-zinc-600 tabular-nums dark:text-zinc-400">Kilometer terakhir: {{ number_format($selectedVehicle->latest_mileage, 0, ',', '.') }} km</p>
                        </div>
                        <flux:button size="sm" type="button" wire:click="useExistingVehicle">Ganti motor</flux:button>
                    </div>
                @elseif ($newVehicle)
                    <fieldset class="space-y-3" wire:key="intake-new-customer" x-init="$nextTick(() => $el.querySelector('input')?.focus())">
                        <legend class="mb-2 font-medium">Pelanggan</legend>
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">Jika nomor telepon sudah terdaftar, data pelanggan lama akan dipakai.</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model="intake.customer.name" label="Nama pelanggan" required maxlength="120" autocomplete="name" />
                            <flux:input wire:model="intake.customer.phone" label="Telepon / WhatsApp" type="tel" required maxlength="30" autocomplete="tel" placeholder="0812 3456 7890" />
                            <flux:input wire:model="intake.customer.email" label="Email (opsional)" type="email" maxlength="254" autocomplete="email" />
                            <flux:textarea wire:model="intake.customer.address" label="Alamat (opsional)" rows="2" maxlength="2000" autocomplete="street-address" />
                        </div>
                        <flux:error name="intake.customer" :deep="false" />
                    </fieldset>
                    <fieldset class="space-y-3">
                        <legend class="mb-2 font-medium">Data motor</legend>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model="intake.vehicle.license_plate" label="Pelat nomor" :invalid="$errors->has('intake.vehicle_id') || $errors->has('intake.vehicle.license_plate')" :aria-describedby="$errors->has('intake.vehicle_id') ? 'intake-vehicle-error' : null" required maxlength="20" placeholder="B 1234 ABC" />
                            <flux:input wire:model="intake.vehicle.brand" label="Merek" required maxlength="60" placeholder="Honda" />
                            <flux:input wire:model="intake.vehicle.model" label="Model / tipe" required maxlength="100" placeholder="Vario 125" />
                            <flux:input wire:model="intake.vehicle.year" label="Tahun (opsional)" type="number" min="1900" max="{{ now()->year + 1 }}" step="1" />
                            <flux:input wire:model="intake.vehicle.color" label="Warna (opsional)" maxlength="50" />
                        </div>
                        <flux:error name="intake.vehicle" :deep="false" />
                    </fieldset>
                @else
                    <div wire:key="intake-vehicle-search" x-init="$nextTick(() => $el.querySelector('input')?.focus())">
                        <flux:input wire:model.live.debounce.300ms="intakeSearch" label="Cari motor terdaftar" type="search" icon="magnifying-glass"
                            :invalid="$errors->has('intake.vehicle_id')" :aria-describedby="$errors->has('intake.vehicle_id') ? 'intake-search-hint intake-vehicle-error' : 'intake-search-hint'"
                            maxlength="120" placeholder="Pelat nomor atau telepon / WhatsApp" autofocus />
                        <p id="intake-search-hint" class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Ketik minimal 2 karakter, lalu pilih motor yang sesuai.</p>
                    </div>
                    @if ($vehicleMatches->isNotEmpty())
                        <ul class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 px-3 dark:divide-zinc-700 dark:border-zinc-700">
                            @foreach ($vehicleMatches as $vehicle)
                                <li wire:key="intake-vehicle-{{ $vehicle->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <div class="min-w-0 wrap-anywhere text-sm">
                                        <p class="font-semibold">{{ $vehicle->license_plate }} · {{ $vehicle->brand }} {{ $vehicle->model }}</p>
                                        <p class="text-zinc-600 dark:text-zinc-400">{{ $vehicle->customer->name }} · <x-whatsapp-contact :phone="$vehicle->customer->phone" :name="$vehicle->customer->name" /></p>
                                    </div>
                                    <flux:button size="sm" type="button" wire:click="selectVehicle({{ $vehicle->id }})" aria-label="Pilih motor {{ $vehicle->license_plate }}">Pilih motor</flux:button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($refineIntakeSearch)
                        <p role="status" class="text-sm text-amber-700 dark:text-amber-300">Lebih dari 10 motor cocok. Perjelas pelat atau telepon pencarian.</p>
                    @endif
                    @if ($searchEmpty)
                        <div class="space-y-2 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-900">
                            <p role="status" class="text-sm">Tidak ada motor yang cocok.</p>
                            <flux:button type="button" wire:click="useNewVehicle(true)">{{ $searchedPlate ? 'Daftarkan '.$searchedPlate : 'Daftarkan motor baru' }}</flux:button>
                        </div>
                    @endif
                @endif
                @error('intake.vehicle_id')<p id="intake-vehicle-error" class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>@enderror
            </fieldset>

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-2 font-semibold">Rincian servis</legend>
                <flux:input id="intake-mileage" wire:model="intake.current_mileage" label="Kilometer saat diterima" type="number" min="{{ $selectedVehicle?->latest_mileage ?? 0 }}" max="2147483647" step="1" required />
                <flux:field>
                    <flux:label for="intake-mechanic">Mekanik (opsional)</flux:label>
                    <select id="intake-mechanic" wire:model="intake.mechanic_id" aria-invalid="{{ $errors->has('intake.mechanic_id') ? 'true' : 'false' }}" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-base sm:text-sm dark:border-zinc-600 dark:bg-zinc-900">
                        <option value="">Tanpa penugasan</option>
                        @foreach ($mechanics as $mechanic)<option value="{{ $mechanic->id }}">{{ $mechanic->name }}</option>@endforeach
                    </select>
                    <flux:error name="intake.mechanic_id" />
                </flux:field>
                <div class="sm:col-span-2"><flux:textarea wire:model="intake.complaint" label="Keluhan pelanggan" rows="3" maxlength="5000" required placeholder="Contoh: Rem belakang berbunyi saat motor pelan." /></div>
                <div class="sm:col-span-2"><flux:textarea wire:model="intake.notes" label="Catatan penerimaan (opsional)" rows="2" maxlength="5000" /></div>
            </fieldset>
            @if ($errors->any())
                <p role="alert" tabindex="-1" x-ref="errorSummary" class="rounded-lg border border-red-300 p-3 text-sm font-medium text-red-700 dark:border-red-800 dark:text-red-300">Periksa {{ $errors->count() }} kolom yang ditandai sebelum menerima motor.</p>
            @endif
            <div class="flex flex-wrap justify-end gap-3">
                <flux:button type="button" wire:click="closeIntake">Batal</flux:button>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="receiveWalkIn">Terima servis</flux:button>
            </div>
        </form>
    @endif

    </flux:modal>
</div>
