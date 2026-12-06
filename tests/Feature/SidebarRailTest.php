<?php

use App\Models\User;

it('offers the owner a persistent native desktop rail without removing the mobile drawer', function () {
    $html = $this->actingAs(User::factory()->create(['role' => 'owner']))
        ->get('/dashboard')->assertOk()->getContent();

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $sidebar = $xpath->query('//*[@data-flux-sidebar]')->item(0);

    expect($sidebar)->not->toBeNull()
        ->and($sidebar->getAttribute('collapsible'))->toBe('true')
        ->and($sidebar->getAttribute('persist'))->toBe('true')
        ->and($xpath->query('//*[@data-flux-sidebar-backdrop]')->length)->toBe(1)
        ->and($xpath->query('//*[@data-flux-sidebar]//button[@data-sidebar-desktop-toggle][@data-flux-sidebar-toggle]')->length)->toBe(1);
});

it('keeps compact branding and utility controls in separate rail regions', function () {
    $html = $this->actingAs(User::factory()->create(['role' => 'owner']))
        ->get('/dashboard')->assertOk()->getContent();

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $brand = $xpath->query('//*[@data-flux-sidebar]//*[@data-workshop-brand]')->item(0);
    $toggle = $xpath->query('//*[@data-sidebar-desktop-toggle]')->item(0);

    expect($brand->getAttribute('aria-label'))->toBe('AJM Bengkel')
        ->and($xpath->query('.//*[@data-sidebar-brand-full]', $brand)->length)->toBe(1)
        ->and($xpath->query('.//*[@data-sidebar-brand-compact]', $brand)->length)->toBe(1)
        ->and($toggle->getAttribute('aria-label'))->toBe('Ciutkan atau bentangkan navigasi')
        ->and($toggle->getAttribute('aria-controls'))->toBe('workshop-sidebar-navigation')
        ->and($xpath->query('//*[@data-flux-sidebar-header]//*[@data-theme-toggle]')->length)->toBe(0)
        ->and($xpath->query('//*[@data-sidebar-footer]//*[@data-theme-toggle]')->length)->toBe(1)
        ->and($xpath->query('//*[@data-sidebar-footer]//button[@data-test="sidebar-menu-button"]')->length)->toBe(1)
        ->and($xpath->query('//*[@data-sidebar-footer]//a[@href="'.route('profile.edit').'"]')->length)->toBe(1)
        ->and($xpath->query('//*[@data-sidebar-footer]//form[@method="POST"][@action="'.route('logout').'"]//*[@data-test="logout-button"]')->length)->toBe(1);
});

it('labels rail utility actions with native hover and keyboard tooltips', function () {
    $html = $this->actingAs(User::factory()->create(['role' => 'owner']))
        ->get('/dashboard')->assertOk()->getContent();

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $toggle = $xpath->query('//*[@data-sidebar-desktop-toggle]')->item(0);
    $account = $xpath->query('//*[@data-sidebar-footer]//button[@data-test="sidebar-menu-button"]')->item(0);

    expect($toggle->parentNode->nodeName)->toBe('ui-tooltip')
        ->and($xpath->query('.//*[@data-sidebar-collapse-label]', $toggle->parentNode)->length)->toBe(1)
        ->and($xpath->query('.//*[@data-sidebar-expand-label]', $toggle->parentNode)->length)->toBe(1)
        ->and($account->parentNode->nodeName)->toBe('ui-tooltip')
        ->and(trim($xpath->query('./*[@data-flux-tooltip-content]', $account->parentNode)->item(0)->textContent))->toBe('Menu akun');
});

it('keeps every permitted owner destination named and directly usable in the icon rail', function () {
    $html = $this->actingAs(User::factory()->create(['role' => 'owner']))
        ->get('/dashboard')->assertOk()->getContent();

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $groups = $xpath->query('//*[@data-flux-sidebar]//*[@data-sidebar-section]');

    foreach ($groups as $group) {
        // Flux heading groups hide their entire subtree in rail mode by default.
        expect($group->getAttribute('class'))->not->toContain('in-data-flux-sidebar-collapsed-desktop:hidden');
        expect($group->getAttribute('role'))->toBe('group');
        expect($group->getAttribute('aria-label'))->not->toBeEmpty();
        expect($xpath->query('./*[@data-sidebar-heading]', $group)->length)->toBe(1);
    }

    $destinations = [
        'Dashboard' => 'dashboard',
        'Booking' => 'bookings.index',
        'Servis' => 'services.index',
        'Riwayat servis' => 'history.index',
        'Pelanggan' => 'customers.index',
        'Kendaraan' => 'vehicles.index',
        'Inventori' => 'inventory.index',
        'Mekanik / staf' => 'mechanics.index',
        'Bon / penjualan' => 'receipts.index',
        'Pembayaran' => 'payments.index',
        'Laporan' => 'reports.index',
        'Audit log' => 'audit.index',
        'Identitas bengkel' => 'workshop-settings.edit',
    ];

    $links = $xpath->query('//*[@data-flux-sidebar]//a[@data-flux-sidebar-item]');
    expect($links->length)->toBe(count($destinations));

    foreach ($destinations as $label => $route) {
        $link = $xpath->query('//*[@data-flux-sidebar]//a[@data-flux-sidebar-item][@href="'.route($route).'"]')->item(0);
        expect($link)->not->toBeNull()
            ->and($link->hasAttribute('wire:navigate'))->toBeTrue()
            ->and($link->getAttribute('aria-label'))->toBe($label)
            ->and($xpath->query('.//*[local-name()="svg"]', $link)->length)->toBeGreaterThan(0)
            ->and($link->parentNode->nodeName)->toBe('ui-tooltip')
            ->and(trim($xpath->query('./*[@data-flux-tooltip-content]', $link->parentNode)->item(0)->textContent))->toBe($label);
    }
});

it('renders only the staff destinations permitted to the current role', function (string $role, array $labels) {
    $html = $this->actingAs(User::factory()->create(['role' => $role]))
        ->get('/dashboard')->assertOk()->getContent();

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $links = $xpath->query('//*[@data-flux-sidebar]//a[@data-flux-sidebar-item]');
    $actualLabels = [];

    foreach ($links as $link) {
        $actualLabels[] = $link->getAttribute('aria-label');
    }

    expect($actualLabels)->toBe($labels);
})->with([
    'owner' => ['owner', ['Dashboard', 'Booking', 'Servis', 'Riwayat servis', 'Pelanggan', 'Kendaraan', 'Inventori', 'Mekanik / staf', 'Bon / penjualan', 'Pembayaran', 'Laporan', 'Audit log', 'Identitas bengkel']],
    'admin' => ['admin', ['Dashboard', 'Booking', 'Servis', 'Riwayat servis', 'Pelanggan', 'Kendaraan', 'Inventori', 'Mekanik / staf', 'Bon / penjualan', 'Pembayaran', 'Laporan', 'Audit log']],
    'mechanic' => ['mechanic', ['Dashboard', 'Servis']],
]);

it('recomputes the active destination when Livewire navigation requests a different page', function (string $route, string $label) {
    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner)->get(route('dashboard'))->assertOk();

    $html = $this->get(route($route), ['X-Livewire-Navigate' => 'true'])
        ->assertOk()->getContent();
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $current = $xpath->query('//*[@data-flux-sidebar]//a[@data-flux-sidebar-item][@data-current]');
    $sidebar = $xpath->query('//*[@data-flux-sidebar]')->item(0);

    expect($current->length)->toBe(1)
        ->and($current->item(0)->getAttribute('aria-label'))->toBe($label)
        ->and($xpath->query('ancestor-or-self::*[@x-persist]', $sidebar)->length)->toBe(0);
})->with([
    'services' => ['services.index', 'Servis'],
    'inventory' => ['inventory.index', 'Inventori'],
]);

it('retains distinct mobile drawer open and close controls alongside the desktop mode switch', function () {
    $html = $this->actingAs(User::factory()->create(['role' => 'mechanic']))
        ->get('/dashboard')->assertOk()->getContent();

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $open = $xpath->query('//*[@data-flux-header]//button[@data-flux-sidebar-toggle][@aria-label="Buka navigasi"]')->item(0);
    $close = $xpath->query('//*[@data-flux-sidebar-header]//button[@data-flux-sidebar-toggle][@aria-label="Tutup navigasi"]')->item(0);
    $desktop = $xpath->query('//*[@data-sidebar-desktop-toggle]')->item(0);
    $skip = $xpath->query('//a[@href="#main-content"]')->item(0);

    expect($open)->not->toBeNull()
        ->and($close)->not->toBeNull()
        ->and($close->getAttribute('class'))->toContain('lg:hidden')
        ->and($desktop->getAttribute('class'))->toContain('hidden lg:inline-flex')
        ->and($xpath->query('//*[@data-flux-sidebar-backdrop]')->length)->toBe(1)
        ->and($skip)->not->toBeNull()
        ->and($xpath->query('//*[@id="main-content"][@tabindex="-1"]')->length)->toBe(1);
});

it('preserves the separate customer shell without leaking staff rail destinations', function (string $route) {
    $this->actingAs(User::factory()->create(['role' => 'customer']))
        ->get(route($route))->assertOk()
        ->assertSee('ajm-customer-nav', false)
        ->assertDontSee('data-flux-sidebar', false)
        ->assertDontSee('data-sidebar-section="operations"', false)
        ->assertDontSee('data-sidebar-section="finance"', false)
        ->assertDontSee('data-sidebar-section="management"', false);
})->with(['portal', 'booking.mine']);
