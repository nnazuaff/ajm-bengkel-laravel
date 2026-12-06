<?php

use App\Actions\ConvertBooking;
use App\Livewire\BookingRequest;
use App\Livewire\BookingReview;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('receives a scheduled booking with one atomic motor arrived action and an authorized retry', function (string $status) {
    $actor = User::factory()->create(['role' => 'owner']);
    $booking = Booking::factory()->create(['status' => $status]);
    $action = app(ConvertBooking::class);
    $order = $action->arriveAndConvert($actor, $booking, []);
    $retry = $action->arriveAndConvert($actor, $booking, []);

    expect($booking->fresh()->status->value)->toBe('converted_to_service')
        ->and($order->status->value)->toBe('waiting')->and($order->started_at)->toBeNull()
        ->and($retry->id)->toBe($order->id)->and(ServiceOrder::count())->toBe(1)
        ->and($order->source->value)->toBe('booking')->and($order->booking_id)->toBe($booking->id)
        ->and(AuditLog::where('action', 'booking.converted')->count())->toBe(1)
        ->and(AuditLog::where('action', 'booking.updated')->count())->toBe($status === 'arrived' ? 0 : 1);
    expect(fn () => $action->arriveAndConvert(User::factory()->create(['role' => 'mechanic']), $booking, []))
        ->toThrow(AuthorizationException::class);
})->with(['confirmed', 'rescheduled', 'arrived']);

it('rolls scheduled arrival back when a required booking audit is silently vetoed', function (string $event) {
    $actor = User::factory()->create(['role' => 'admin']);
    $booking = Booking::factory()->create(['status' => 'confirmed']);
    AuditLog::creating(fn ($audit) => $audit->action === $event ? false : null);
    try {
        expect(fn () => app(ConvertBooking::class)->arriveAndConvert($actor, $booking, []))->toThrow(RuntimeException::class);
    } finally {
        AuditLog::flushEventListeners();
    }
    expect($booking->fresh()->status->value)->toBe('confirmed')
        ->and(ServiceOrder::count())->toBe(0)->and(Customer::count())->toBe(0)->and(Vehicle::count())->toBe(0)
        ->and(AuditLog::count())->toBe(0);
})->with(['booking.updated', 'booking.converted']);

it('does not record an arrival when intake identity archive mileage or account guards reject it', function (string $guard) {
    $actor = User::factory()->create(['role' => 'owner']);
    $account = User::factory()->create();
    $booking = Booking::factory()->create(['status' => 'confirmed', 'submitted_by' => $account->id, 'current_mileage' => 1000]);
    $customer = Customer::factory()->create(['phone' => $guard === 'identity' ? '6281234567899' : $booking->phone]);
    $vehicle = Vehicle::factory()->create(['customer_id' => $customer->id, 'license_plate' => $booking->license_plate, 'latest_mileage' => $guard === 'mileage' ? 2000 : 0]);
    if ($guard === 'archive') {
        $vehicle->delete();
    }
    if ($guard === 'active') {
        ServiceOrder::factory()->create(['vehicle_id' => $vehicle->id, 'customer_id' => $customer->id]);
    }
    $options = $guard === 'account' ? ['link_account' => true] : [];
    expect(fn () => app(ConvertBooking::class)->arriveAndConvert($actor, $booking, $options))->toThrow(ValidationException::class);
    expect($booking->fresh()->status->value)->toBe('confirmed')
        ->and(ServiceOrder::count())->toBe($guard === 'active' ? 1 : 0)
        ->and($customer->fresh()->user_id)->toBeNull()
        ->and(AuditLog::where('action', 'booking.updated')->count())->toBe(0);
})->with(['identity', 'archive', 'mileage', 'account', 'active']);

it('rolls arrival and conversion back when a model event vetoes required linkage writes', function (string $target) {
    $actor = User::factory()->create(['role' => 'owner']);
    $booking = Booking::factory()->create(['status' => 'confirmed']);
    if ($target === 'order') {
        ServiceOrder::updating(fn ($order) => $order->isDirty('booking_id') ? false : null);
    } else {
        Booking::updating(fn ($current) => $current->status->value === 'converted_to_service' ? false : null);
    }
    try {
        expect(fn () => app(ConvertBooking::class)->arriveAndConvert($actor, $booking, []))->toThrow(RuntimeException::class);
    } finally {
        ServiceOrder::flushEventListeners();
        Booking::flushEventListeners();
    }
    expect($booking->fresh()->status->value)->toBe('confirmed')
        ->and(ServiceOrder::count())->toBe(0)->and(AuditLog::count())->toBe(0);
})->with(['order', 'booking']);

it('fills the booking snapshot only from a motor belonging to the linked account', function () {
    $account = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $account->id]);
    $vehicle = Vehicle::factory()->create(['customer_id' => $customer->id, 'license_plate' => 'B1234OWN', 'latest_mileage' => 1234]);
    $other = Vehicle::factory()->create();
    $component = Livewire::actingAs($account)->test(BookingRequest::class)->call('openForm')
        ->assertSee('Pilih motor saya')->call('useVehicle', $vehicle->id)
        ->assertSet('form.license_plate', 'B1234OWN')->assertSet('form.current_mileage', 1234)->assertSet('form.phone', $customer->phone);
    $component->call('useVehicle', $other->id)->assertNotFound();
});

it('receives a booking and links its account only after explicit ownership confirmation', function () {
    $actor = User::factory()->create(['role' => 'admin']);
    $account = User::factory()->create();
    $booking = Booking::factory()->create(['status' => 'arrived', 'submitted_by' => $account->id]);
    expect(fn () => app(ConvertBooking::class)->convert($actor, $booking, null, ['link_account' => true]))->toThrow(ValidationException::class);
    expect(ServiceOrder::count())->toBe(0)->and(Customer::count())->toBe(0);
    $order = app(ConvertBooking::class)->convert($actor, $booking, null, ['link_account' => true, 'ownership_verified' => true]);
    expect($order->customer->user_id)->toBe($account->id);
    expect(AuditLog::where('action', 'customer.account_linked')->count())->toBe(1);
    app(ConvertBooking::class)->convert($actor, $booking, null, ['link_account' => true, 'ownership_verified' => true]);
    expect(AuditLog::where('action', 'customer.account_linked')->count())->toBe(1);
});

it('requires explicit restoration of archived contact or vehicle and keeps history intact', function (bool $hasVehicle) {
    $actor = User::factory()->create(['role' => 'owner']);
    $booking = Booking::factory()->create(['status' => 'arrived']);
    $customer = Customer::factory()->create(['phone' => $booking->phone]);
    $vehicle = $hasVehicle ? Vehicle::factory()->create(['customer_id' => $customer->id, 'license_plate' => $booking->license_plate, 'latest_mileage' => 0]) : null;
    $vehicle?->delete();
    $customer->delete();
    expect(fn () => app(ConvertBooking::class)->convert($actor, $booking, null, ['restore_archived' => true]))->toThrow(ValidationException::class);
    $order = app(ConvertBooking::class)->convert($actor, $booking, null, ['restore_archived' => true, 'ownership_verified' => true]);
    expect($order->customer_id)->toBe($customer->id)->and($customer->fresh()->trashed())->toBeFalse();
    if ($vehicle) {
        expect($order->vehicle_id)->toBe($vehicle->id)->and($vehicle->fresh()->trashed())->toBeFalse();
    }
    expect(AuditLog::where('action', 'customer.restored')->count())->toBe(1);
})->with([false, true]);

it('does not replace another linked account or give one account two customer records', function (string $conflict) {
    $actor = User::factory()->create(['role' => 'admin']);
    $account = User::factory()->create();
    $booking = Booking::factory()->create(['status' => 'arrived', 'submitted_by' => $account->id]);
    if ($conflict === 'target') {
        Customer::factory()->create(['phone' => $booking->phone, 'user_id' => User::factory()->create()->id]);
    } else {
        Customer::factory()->create(['user_id' => $account->id]);
    }
    expect(fn () => app(ConvertBooking::class)->convert($actor, $booking, null, ['link_account' => true, 'ownership_verified' => true]))->toThrow(ValidationException::class);
    expect(ServiceOrder::count())->toBe(0)->and(Customer::count())->toBe(1);
})->with(['target', 'account']);

it('rolls restoration and intake back when account-link audit fails', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $booking = Booking::factory()->create(['status' => 'arrived', 'submitted_by' => User::factory()->create()->id]);
    $customer = Customer::factory()->create(['phone' => $booking->phone]);
    $customer->delete();
    AuditLog::creating(function ($audit) {
        if ($audit->action === 'customer.account_linked') {
            throw new RuntimeException('Audit failed');
        }
    });
    try {
        expect(fn () => app(ConvertBooking::class)->convert($actor, $booking, null, ['link_account' => true, 'restore_archived' => true, 'ownership_verified' => true]))->toThrow(RuntimeException::class);
    } finally {
        AuditLog::flushEventListeners();
    }
    expect($customer->fresh()->trashed())->toBeTrue()->and($customer->fresh()->user_id)->toBeNull()->and(ServiceOrder::count())->toBe(0)->and(Vehicle::count())->toBe(0);
});

it('shows restoration and linking controls and receives through the admin form', function () {
    $account = User::factory()->create();
    $booking = Booking::factory()->create(['status' => 'arrived', 'submitted_by' => $account->id]);
    $customer = Customer::factory()->create(['phone' => $booking->phone]);
    $customer->delete();
    Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(BookingReview::class)
        ->call('openBooking', $booking->id)->assertSee('Pulihkan data arsip')->assertSet('detail.link_account', false)
        ->set('detail.link_account', true)->set('detail.restore_archived', true)->call('convert')->assertHasErrors('detail.ownership_verified')
        ->set('detail.ownership_verified', true)->call('convert')->assertHasNoErrors();
    expect($customer->fresh()->user_id)->toBe($account->id)->and($customer->fresh()->trashed())->toBeFalse();
});
