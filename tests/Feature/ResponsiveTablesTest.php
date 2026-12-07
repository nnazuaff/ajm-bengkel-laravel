<?php

use App\Models\User;

it('provides a named keyboard focus target for scrolling operational tables', function (string $route, string $caption) {
    $document = new DOMDocument;
    @$document->loadHTML($this->actingAs(User::factory()->create(['role' => 'owner']))->get(route($route))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    $regions = $xpath->query('//div[@role="region" and @tabindex="0"][table/caption[normalize-space()="'.$caption.'" and @id=../../@aria-labelledby]]');
    expect($regions)->toHaveCount(1);
})->with([
    ['services.index', 'Daftar servis bengkel'],
    ['inventory.index', 'Daftar inventori'],
    ['receipts.index', 'Daftar bon'],
    ['payments.index', 'Daftar pembayaran'],
    ['bookings.index', 'Antrean booking bengkel'],
    ['customers.index', 'Daftar pelanggan bengkel'],
    ['vehicles.index', 'Daftar kendaraan bengkel'],
    ['history.index', 'Kendaraan dan pemilik'],
    ['mechanics.index', 'Daftar staf aktif'],
    ['reports.index', 'Rekap harian penerimaan bengkel'],
    ['audit.index', 'Riwayat audit bengkel'],
]);

it('provides mobile labels for every table cell without removing desktop headers', function () {
    $paths = [...glob(resource_path('views/livewire/*.blade.php')), resource_path('views/dashboard.blade.php'), resource_path('views/receipts/show.blade.php')];
    $tables = 0;
    foreach ($paths as $path) {
        $source = file_get_contents($path);
        preg_match_all('/<table\b[^>]*>.*?<\/table>/s', $source, $matches);
        foreach ($matches[0] as $table) {
            $tables++;
            expect($table)->toContain('workshop-responsive-table')->toContain('<thead');
            preg_match_all('/<td\b[^>]*>/', $table, $cells);
            foreach ($cells[0] as $cell) {
                if (! str_contains($cell, 'colspan=')) {
                    expect($cell)->toContain('data-label=');
                }
            }
        }
    }
    // Check-in is retired and service parts now use cards; all remaining table cells retain labels.
    expect($tables)->toBeGreaterThanOrEqual(15);
});
