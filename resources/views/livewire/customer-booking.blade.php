<section class="mx-auto w-full max-w-5xl space-y-6">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">Booking saya</flux:heading>
            <flux:text class="mt-1">Ajukan jadwal baru atau cek apakah jadwalmu sudah dikonfirmasi.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" x-on:booking-request-closed.window="$nextTick(() => $el.focus())" wire:click="createBooking" wire:loading.attr="disabled">Buat booking</flux:button>
    </header>
    @if (session('status'))
        <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</p>
    @endif
    <livewire:booking-request />
    <section class="space-y-4" aria-labelledby="my-bookings-heading">
        <flux:heading id="my-bookings-heading" level="2" size="lg">Permintaan kamu</flux:heading>
        @forelse ($bookings as $booking)
            <article wire:key="my-booking-{{ $booking->id }}" class="workshop-panel space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="wrap-anywhere font-semibold">{{ $booking->license_plate }} · {{ $booking->brand }} {{ $booking->model }}</h3>
                        <p class="mt-1 wrap-anywhere text-sm text-zinc-600 tabular-nums dark:text-zinc-400">{{ $booking->booking_number }}</p>
                    </div>
                    <flux:badge :color="$booking->status->color()">{{ $booking->status->label() }}</flux:badge>
                </header>
                <p class="text-sm"><span class="font-medium tabular-nums">{{ $booking->booking_date->format('d/m/Y') }} · {{ substr($booking->arrival_time, 0, 5) }} WIB</span> · {{ $booking->service_type }}</p>
                <p class="wrap-anywhere text-sm whitespace-pre-line">{{ $booking->complaint }}</p>
                @if ($booking->status->customerCanCancel())
                    <flux:button size="sm" wire:click="cancel({{ $booking->id }})" wire:confirm="Batalkan permintaan booking ini?" wire:loading.attr="disabled" aria-label="Batalkan {{ $booking->booking_number }}">Batalkan booking</flux:button>
                @endif
            </article>
        @empty
            <p class="workshop-panel text-sm text-zinc-500">Belum ada booking. Pilih Buat booking untuk mengajukan jadwal kedatangan kamu.</p>
        @endforelse
        {{ $bookings->links() }}
    </section>
</section>
