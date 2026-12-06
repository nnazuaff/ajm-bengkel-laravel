<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="workshop-shell min-h-screen bg-zinc-50 text-zinc-800 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <a href="#main-content" class="workshop-skip-link">{{ __('Langsung ke konten') }}</a>

        <flux:sidebar sticky :collapsible="true" persist="true" class="workshop-sidebar border-e border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:tooltip position="right" class="hidden lg:block">
                    <flux:sidebar.toggle class="hidden lg:inline-flex" icon="chevron-double-left" :aria-label="__('Ciutkan atau bentangkan navigasi')" aria-controls="workshop-sidebar-navigation" data-sidebar-desktop-toggle />
                    <flux:tooltip.content>
                        <span class="in-data-flux-sidebar-collapsed-desktop:hidden" data-sidebar-collapse-label>{{ __('Ciutkan navigasi') }}</span>
                        <span class="hidden in-data-flux-sidebar-collapsed-desktop:inline" data-sidebar-expand-label>{{ __('Bentangkan navigasi') }}</span>
                    </flux:tooltip.content>
                </flux:tooltip>
                <flux:sidebar.toggle class="lg:hidden" icon="x-mark" :aria-label="__('Tutup navigasi')" />
            </flux:sidebar.header>

            <flux:sidebar.nav id="workshop-sidebar-navigation" :aria-label="__('Navigasi utama')" class="gap-4 [&_[data-flux-sidebar-group]>div:first-child]:text-xs [&_[data-flux-sidebar-group]>div:first-child]:tracking-wide [&_[data-flux-sidebar-group]>div:first-child]:text-zinc-500 dark:[&_[data-flux-sidebar-group]>div:first-child]:text-zinc-400">
                @can('customer-portal')
                    <div role="group" aria-label="Akun pelanggan" class="flex min-w-0 flex-col" data-flux-sidebar-group data-sidebar-section="customer">
                        <div class="px-3 py-2 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden" data-sidebar-heading>Akun pelanggan</div>
                        <flux:sidebar.item icon="home" aria-label="Dashboard" :href="route('dashboard')" :current="request()->routeIs('dashboard', 'portal')" wire:navigate>Dashboard</flux:sidebar.item>
                        <flux:sidebar.item icon="calendar" aria-label="Booking saya" :href="route('booking.mine')" :current="request()->routeIs('booking.mine')" wire:navigate>Booking saya</flux:sidebar.item>
                    </div>
                @else
                    <div role="group" aria-label="Ringkasan" class="flex min-w-0 flex-col" data-flux-sidebar-group data-sidebar-section="summary">
                        <div class="px-3 py-2 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden" data-sidebar-heading>Ringkasan</div>
                        <flux:sidebar.item icon="home" aria-label="Dashboard" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Dashboard</flux:sidebar.item>
                    </div>
                @endcan

                @can('work-services')
                    <div role="group" aria-label="Operasional" class="flex min-w-0 flex-col" data-flux-sidebar-group data-sidebar-section="operations">
                        <div class="px-3 py-2 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden" data-sidebar-heading>Operasional</div>
                        @can('manage-workshop')
                            <flux:sidebar.item icon="calendar" aria-label="Booking" :href="route('bookings.index')" :current="request()->routeIs('bookings.*')" wire:navigate>Booking</flux:sidebar.item>
                        @endcan
                        <flux:sidebar.item icon="wrench" aria-label="Servis" :href="route('services.index')" :current="request()->routeIs('services.*')" wire:navigate>Servis</flux:sidebar.item>
                        @can('manage-workshop')
                            <flux:sidebar.item icon="clock" aria-label="Riwayat servis" :href="route('history.index')" :current="request()->routeIs('history.*')" wire:navigate>Riwayat servis</flux:sidebar.item>
                        @endcan
                    </div>
                @endcan

                @can('manage-workshop')
                    <div role="group" aria-label="Data bengkel" class="flex min-w-0 flex-col" data-flux-sidebar-group data-sidebar-section="masters">
                        <div class="px-3 py-2 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden" data-sidebar-heading>Data bengkel</div>
                        <flux:sidebar.item icon="users" aria-label="Pelanggan" :href="route('customers.index')" :current="request()->routeIs('customers.*')" wire:navigate>Pelanggan</flux:sidebar.item>
                        <flux:sidebar.item icon="truck" aria-label="Kendaraan" :href="route('vehicles.index')" :current="request()->routeIs('vehicles.*')" wire:navigate>Kendaraan</flux:sidebar.item>
                        <flux:sidebar.item icon="archive-box" aria-label="Inventori" :href="route('inventory.index')" :current="request()->routeIs('inventory.*')" wire:navigate>Inventori</flux:sidebar.item>
                        <flux:sidebar.item icon="users" aria-label="Mekanik / staf" :href="route('mechanics.index')" :current="request()->routeIs('mechanics.*')" wire:navigate>Mekanik / staf</flux:sidebar.item>
                    </div>
                    <div role="group" aria-label="Keuangan" class="flex min-w-0 flex-col" data-flux-sidebar-group data-sidebar-section="finance">
                        <div class="px-3 py-2 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden" data-sidebar-heading>Keuangan</div>
                        <flux:sidebar.item icon="document-text" aria-label="Bon / penjualan" :href="route('receipts.index')" :current="request()->routeIs('receipts.*')" wire:navigate>Bon / penjualan</flux:sidebar.item>
                        <flux:sidebar.item icon="banknotes" aria-label="Pembayaran" :href="route('payments.index')" :current="request()->routeIs('payments.*')" wire:navigate>Pembayaran</flux:sidebar.item>
                        <flux:sidebar.item icon="chart-bar" aria-label="Laporan" :href="route('reports.index')" :current="request()->routeIs('reports.*')" wire:navigate>Laporan</flux:sidebar.item>
                    </div>
                    <div role="group" aria-label="Pengelolaan" class="flex min-w-0 flex-col" data-flux-sidebar-group data-sidebar-section="management">
                        <div class="px-3 py-2 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden" data-sidebar-heading>Pengelolaan</div>
                        <flux:sidebar.item icon="clipboard-document-list" aria-label="Audit log" :href="route('audit.index')" :current="request()->routeIs('audit.*')" wire:navigate>Audit log</flux:sidebar.item>
                        @can('manage-users')
                            <flux:sidebar.item icon="cog" aria-label="Identitas bengkel" :href="route('workshop-settings.edit')" :current="request()->routeIs('workshop-settings.*')" wire:navigate>Identitas bengkel</flux:sidebar.item>
                        @endcan
                    </div>
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

            <div class="hidden min-w-0 items-center gap-2 border-t border-zinc-200 pt-3 lg:flex dark:border-zinc-800" data-sidebar-footer>
                <x-desktop-user-menu class="min-w-0 flex-1" />
                <x-theme-toggle class="shrink-0" />
            </div>
        </flux:sidebar>

        <flux:header class="border-b border-zinc-200 bg-white px-4 lg:hidden dark:border-zinc-800 dark:bg-zinc-900">
            <flux:sidebar.toggle icon="bars-2" inset="left" :aria-label="__('Buka navigasi')" />
            <x-app-logo class="ms-2 !w-auto !max-w-32" href="{{ route('dashboard') }}" wire:navigate />
            <flux:spacer />

            <x-theme-toggle class="me-2" />
            <flux:dropdown position="bottom" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon:trailing="chevron-down"
                    :aria-label="__('Menu akun')"
                />

                <flux:menu>
                    <div class="flex min-w-0 items-center gap-3 px-2 py-2 text-start text-sm">
                        <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" size="sm" />
                        <div class="grid min-w-0 flex-1 gap-0.5">
                            <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                            <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                        </div>
                    </div>
                    <flux:menu.separator />
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        {{ __('Pengaturan akun') }}
                    </flux:menu.item>
                    <flux:menu.separator />
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Keluar') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
