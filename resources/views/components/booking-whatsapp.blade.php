@props(['guest' => false])

<div x-data="{
    busy: false, number: '', url: null, notice: '',
    async send(wire, form) {
        if (this.busy) return;
        this.busy = true;
        this.number = '';
        this.url = null;
        this.notice = '';
        let tab = null;
        try {
            // Open during the user's submit gesture; navigating after await can be blocked.
            tab = window.open('about:blank', '_blank');
            if (tab) {
                tab.opener = null;
                tab.document.title = 'Menyiapkan konfirmasi booking';
                tab.document.body.textContent = 'Menyimpan booking. WhatsApp dibuka setelah berhasil.';
            }
            const result = await wire.submit();
            if (!result) {
                tab?.close();
                this.$nextTick(() => form.querySelector('[aria-invalid=true]')?.focus());
                return;
            }
            this.number = result.number;
            this.url = result.url;
            if (!this.url) {
                tab?.close();
                this.notice = 'Booking tersimpan. Nomor WhatsApp bengkel belum tersedia; tunggu petugas menghubungi kamu.';
            } else if (tab && !tab.closed) {
                tab.location.replace(this.url);
                this.notice = 'WhatsApp sudah dibuka. Tekan Kirim untuk meneruskan detail booking kamu.';
            } else {
                this.notice = 'Tab WhatsApp tidak terbuka. Tekan tombol konfirmasi di bawah.';
            }
        } catch {
            tab?.close();
            this.notice = 'Permintaan belum dapat dipastikan. Periksa koneksi dan booking kamu sebelum mengajukan ulang.';
        } finally {
            this.busy = false;
        }
    }
}">
    <div x-cloak x-show="number || notice" class="workshop-panel mb-5 space-y-5" @if($guest) x-bind:class="number ? 'mx-auto w-full max-w-xl' : ''" @endif>
        <header x-show="number" class="space-y-2">
            <flux:heading :level="$guest ? 1 : 2" size="xl" tabindex="-1" x-effect="if (number) $nextTick(() => $el.focus())">Booking berhasil diajukan</flux:heading>
            <flux:badge color="amber">Menunggu konfirmasi bengkel</flux:badge>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">Nomor booking: <span x-text="number" class="wrap-anywhere font-semibold text-zinc-900 tabular-nums dark:text-zinc-100"></span></p>
        </header>
        <div class="space-y-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
            <p role="status" x-text="notice"></p>
            <p x-show="number">Tunggu konfirmasi AJM sebelum datang ke bengkel.</p>
        </div>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
         <a x-show="url" x-bind:href="url" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white">Konfirmasi via WhatsApp</a>
        @if($guest)
            <a x-show="number" href="{{ route('home') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-lg px-4 py-2 text-sm font-medium text-zinc-700 underline-offset-4 hover:underline dark:text-zinc-300">Kembali ke beranda</a>
        @endif
        </div>
    </div>
    {{ $slot }}
</div>
