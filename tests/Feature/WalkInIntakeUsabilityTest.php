<?php

use App\Enums\ServiceStatus;
use App\Livewire\WalkInIntake;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

it('offers to register the unmatched searched plate without guessing plates from contacts or names', function (string $search, string $plate) {
    Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(WalkInIntake::class)
        ->call('openIntake')->set('intakeSearch', $search)
        ->assertSee('Tidak ada motor yang cocok.')
        ->assertSee($plate !== '' ? 'Daftarkan '.$plate : 'Daftarkan motor baru')
        ->call('useNewVehicle', true)
        ->assertSet('intake.vehicle.license_plate', $plate)
        ->assertSet('intake.customer.name', '')->assertSet('intake.customer.phone', '');
})->with([['d 7123 qa', 'D7123QA'], ['0812 3456 7890', ''], ['Rizki', '']]);

it('offers registration only after an actual empty search', function () {
    $vehicle = Vehicle::factory()->create(['license_plate' => 'D7123QA']);
    Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(WalkInIntake::class)
        ->call('openIntake')->set('intakeSearch', 'D')->assertDontSee('Tidak ada motor yang cocok.')
        ->set('intakeSearch', 'D7123')->assertSee($vehicle->license_plate)->assertDontSee('Daftarkan D7123');
});

it('associates a missing vehicle error with the vehicle search field', function () {
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(WalkInIntake::class)
        ->call('openIntake')->call('receiveWalkIn')->assertHasErrors(['intake.vehicle_id']);
    $document = new DOMDocument;
    @$document->loadHTML($page->html());
    $xpath = new DOMXPath($document);
    $search = $xpath->query('//input[@type="search" and @aria-invalid="true"]')->item(0);

    expect($search)->toBeInstanceOf(DOMElement::class);
    $descriptions = collect(explode(' ', $search->getAttribute('aria-describedby')))
        ->map(fn (string $id) => $document->getElementById($id)?->textContent)->implode(' ');

    expect($descriptions)->toContain('Pilih motor terdaftar atau gunakan motor baru.');
});

it('shows one actionable Indonesian error per invalid intake field without erasing the draft or writing records', function () {
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(WalkInIntake::class)
        ->call('openIntake')->call('useNewVehicle')
        ->set('intake.customer.name', 'Ani')->set('intake.customer.phone', 'abc')
        ->set('intake.vehicle.license_plate', 'D1234QA')->set('intake.vehicle.brand', 'Honda')->set('intake.vehicle.model', 'Beat')
        ->set('intake.current_mileage', '-1')->set('intake.complaint', 'Periksa rem.')
        ->call('receiveWalkIn')->assertHasErrors(['intake.customer.phone', 'intake.current_mileage'])
        ->assertDispatched('walk-in-invalid')->assertSee('Periksa 2 kolom')
        ->assertSet('showIntake', true)->assertSet('intake.complaint', 'Periksa rem.');
    $document = new DOMDocument;
    @$document->loadHTML($page->html());
    $elements = new DOMXPath($document);
    $firstInvalidField = $elements->evaluate('string((//form//*[@aria-invalid="true"])[1]/@name)');

    expect($firstInvalidField)->toBe('intake.customer.phone')
        ->and(substr_count($page->html(), 'Masukkan nomor WhatsApp yang valid'))->toBe(1)
        ->and(Customer::count())->toBe(0)->and(Vehicle::count())->toBe(0)->and(ServiceOrder::count())->toBe(0);
});

it('opens the received service directly while leaving its start to the owner', function () {
    $vehicle = Vehicle::factory()->create(['latest_mileage' => 80]);
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(WalkInIntake::class)
        ->call('openIntake')->call('selectVehicle', $vehicle->id)->set('intake.complaint', 'Cek rem.')
        ->call('receiveWalkIn')->assertHasNoErrors();
    $order = ServiceOrder::sole();
    $page->assertRedirect(route('services.detail', $order));
    expect($order->status)->toBe(ServiceStatus::Waiting)->and($order->started_at)->toBeNull();
});

it('keeps the operational reason when intake is blocked by an active service', function () {
    $order = ServiceOrder::factory()->create(['status' => 'waiting']);
    Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(WalkInIntake::class)
        ->call('openIntake')->call('selectVehicle', $order->vehicle_id)->set('intake.complaint', 'Periksa rem.')
        ->call('receiveWalkIn')->assertHasErrors(['intake.vehicle_id'])->assertDispatched('walk-in-invalid')
        ->assertSee('Kendaraan masih memiliki servis aktif.')->assertSet('showIntake', true);
    expect(ServiceOrder::count())->toBe(1);
});

it('keeps the intake open when a selected owner or motor is archived before acceptance', function (string $archived) {
    $vehicle = Vehicle::factory()->create();
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(WalkInIntake::class)
        ->call('openIntake')->call('selectVehicle', $vehicle->id)->set('intake.complaint', 'Periksa rem.');
    ($archived === 'customer' ? $vehicle->customer : $vehicle)->delete();
    $page->call('receiveWalkIn')->assertHasErrors(['intake.vehicle_id'])->assertDispatched('walk-in-invalid')
        ->assertSet('showIntake', true)->assertSet('selectedVehicleId', null)->assertSet('intake.complaint', 'Periksa rem.');
    expect(ServiceOrder::count())->toBe(0);
})->with(['customer', 'vehicle']);
