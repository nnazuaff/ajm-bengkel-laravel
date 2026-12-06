<?php

use App\Actions\ReceiveWalkIn;
use App\Enums\ServiceSource;
use App\Enums\ServiceStatus;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

it('rejects the retired check-in intake action without creating a service', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $vehicle = Vehicle::factory()->create(['latest_mileage' => 1000]);
    $input = [
        'vehicle_id' => $vehicle->id,
        'current_mileage' => 1001,
        'complaint' => 'Pemeriksaan motor untuk uji jalur lama.',
    ];

    expect(fn () => app(ReceiveWalkIn::class)->receiveFromCheckIn($owner, $input))
        ->toThrow(NotFoundHttpException::class);

    expect(ServiceOrder::count())->toBe(0)
        ->and($vehicle->fresh()->latest_mileage)->toBe(1000);
});

it('keeps ordinary walk-in reception available without check-in', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $vehicle = Vehicle::factory()->create(['latest_mileage' => 1000]);

    $order = app(ReceiveWalkIn::class)->receive($owner, [
        'vehicle_id' => $vehicle->id,
        'current_mileage' => 1001,
        'complaint' => 'Ganti oli melalui penerimaan langsung.',
    ]);

    expect($order->status)->toBe(ServiceStatus::Waiting)
        ->and($order->source)->toBe(ServiceSource::WalkIn)
        ->and($order->vehicle_id)->toBe($vehicle->id)
        ->and(ServiceOrder::count())->toBe(1);
});
