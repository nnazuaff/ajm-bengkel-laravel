<header class="ajm-customer-header">
    <nav class="ajm-customer-nav" aria-label="Navigasi utama">
        @php
            $branding = \App\Models\WorkshopSetting::current();
            $role = auth()->user()?->role;
            $navigation = ['home' => 'Beranda'] + match (true) {
                $role === \App\Enums\Role::Customer => ['portal' => 'Portal pelanggan', 'booking.mine' => 'Booking saya'],
                $role !== null => ['dashboard' => 'Dashboard'],
                default => ['booking.guest' => 'Booking', 'login' => 'Masuk'],
            };
        @endphp
        @if (! $branding->horizontalLogoUrl() && $branding->publicLogoUrl())
            <a href="{{ route('home') }}" wire:navigate class="flex min-w-0 items-center gap-2 text-sm font-semibold" data-workshop-brand>
                <img src="{{ $branding->publicLogoUrl() }}" alt="" width="32" height="32" class="size-8 object-contain" />
                <span>AJM Bengkel</span>
            </a>
        @else
            <x-app-logo href="{{ route('home') }}" wire:navigate class="!w-auto !max-w-40" />
        @endif
        <div class="ajm-customer-links">
            @foreach ($navigation as $routeName => $label)
                <a href="{{ route($routeName) }}" wire:navigate @if (request()->routeIs($routeName)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        <div class="ajm-customer-tools">
            <x-theme-toggle />
            @auth
                <details class="ajm-customer-account" data-account-menu>
                    <summary aria-label="Buka menu akun">Akun <span aria-hidden="true">+</span></summary>
                    <div class="ajm-customer-menu-content">
                        <a href="{{ route('profile.edit') }}" wire:navigate>Pengaturan akun</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" data-test="logout-button">Keluar</button></form>
                    </div>
                </details>
            @endauth
            <details class="ajm-customer-menu" data-home-menu>
                <summary aria-label="Buka menu navigasi">Menu <span aria-hidden="true">+</span></summary>
                <div class="ajm-customer-menu-content">
                    @foreach ($navigation as $routeName => $label)
                        <a href="{{ route($routeName) }}" wire:navigate @if (request()->routeIs($routeName)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    @auth
                        <a href="{{ route('profile.edit') }}" wire:navigate>Pengaturan akun</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" data-test="logout-button">Keluar</button></form>
                    @endauth
                </div>
            </details>
        </div>
    </nav>
</header>
