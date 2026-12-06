<?php

use App\Actions\UpdateServiceOrder;
use App\Enums\ServiceStatus;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Receipt;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

it('starts real work in one action without inventing approval or diagnosis', function (string $status) {
    $owner = User::factory()->create(['role' => 'owner']);
    $knownStart = $status === 'waiting_part' ? now()->subDay()->startOfSecond() : null;
    $order = ServiceOrder::factory()->create(['status' => $status, 'diagnosis' => null, 'started_at' => $knownStart]);

    $started = app(UpdateServiceOrder::class)->start($owner, $order);
    $timestamp = $started->started_at->toDateTimeString();
    $this->travel(2)->minutes();
    $retry = app(UpdateServiceOrder::class)->start($owner, $order);

    expect($retry->status)->toBe(ServiceStatus::InProgress)
        ->and($retry->started_at->toDateTimeString())->toBe($timestamp)
        ->and($retry->diagnosis)->toBeNull()
        ->and($retry->completed_at)->toBeNull()
        ->and(AuditLog::where('action', 'service.updated')->count())->toBe(1);
    if ($knownStart !== null) {
        expect($retry->started_at->toDateTimeString())->toBe($knownStart->toDateTimeString());
    }
})->with(['waiting', 'inspection', 'approved', 'waiting_part']);

it('hands over a completed motor independently of payment without fabricating legacy times', function (string $status) {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => $status, 'diagnosis' => null, 'started_at' => null, 'completed_at' => null]);
    $receipt = Receipt::factory()->create(['service_order_id' => $order->id, 'status' => 'final', 'payment_status' => 'unpaid', 'grand_total' => '50000.00']);

    $delivered = app(UpdateServiceOrder::class)->deliver($owner, $order);
    $this->travel(2)->minutes();
    $retry = app(UpdateServiceOrder::class)->deliver($owner, $order);

    expect($retry->status)->toBe(ServiceStatus::Delivered)
        ->and($retry->delivered_at->toDateTimeString())->toBe($delivered->delivered_at->toDateTimeString())
        ->and($retry->started_at)->toBeNull()->and($retry->completed_at)->toBeNull()
        ->and($receipt->fresh()->payment_status->value)->toBe('unpaid')
        ->and($receipt->payments()->count())->toBe(0)
        ->and(AuditLog::where('action', 'service.updated')->count())->toBe(1);
})->with(['completed', 'ready_for_pickup']);

it('rolls back a service update when the required audit is silently vetoed', function (string $method) {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => $method === 'deliver' ? 'completed' : 'waiting']);
    AuditLog::creating(fn () => false);
    try {
        expect(fn () => $method === 'update'
            ? app(UpdateServiceOrder::class)->update($owner, $order, ['status' => 'inspection'])
            : app(UpdateServiceOrder::class)->{$method}($owner, $order))->toThrow(RuntimeException::class);
    } finally {
        AuditLog::flushEventListeners();
    }
    expect($order->fresh()->status->value)->toBe($method === 'deliver' ? 'completed' : 'waiting')
        ->and($order->fresh()->started_at)->toBeNull()->and($order->fresh()->delivered_at)->toBeNull();
})->with(['start', 'deliver', 'update']);

it('restricts one click lifecycle actions to fresh authorized staff without finance access', function () {
    $mechanic = User::factory()->create(['role' => 'mechanic']);
    $other = User::factory()->create(['role' => 'mechanic']);
    $order = ServiceOrder::factory()->create(['mechanic_id' => $mechanic->id]);
    expect(fn () => app(UpdateServiceOrder::class)->start($other, $order))->toThrow(AuthorizationException::class);
    app(UpdateServiceOrder::class)->start($mechanic, $order);
    $order->update(['status' => 'completed']);
    expect(fn () => app(UpdateServiceOrder::class)->deliver($mechanic, $order))->toThrow(AuthorizationException::class);
    $staleOwner = User::factory()->create(['role' => 'owner']);
    User::whereKey($staleOwner->id)->update(['role' => 'customer']);
    expect(fn () => app(UpdateServiceOrder::class)->deliver($staleOwner, $order))->toThrow(AuthorizationException::class)
        ->and(fn () => app(UpdateServiceOrder::class)->start($staleOwner, $order))->toThrow(AuthorizationException::class)
        ->and(fn () => app(UpdateServiceOrder::class)->update($staleOwner, $order, ['status' => 'ready_for_pickup', 'diagnosis' => 'Diperiksa.']))->toThrow(AuthorizationException::class)
        ->and(Gate::forUser($mechanic)->allows('manage-workshop'))->toBeFalse();
});

it('keeps legacy status values with plain language normal lifecycle labels', function () {
    expect(ServiceStatus::Waiting->label())->toBe('Antre')
        ->and(ServiceStatus::Delivered->label())->toBe('Sudah diambil')
        ->and(ServiceStatus::Inspection->label())->toBe('Pemeriksaan')
        ->and(ServiceStatus::Approved->value)->toBe('approved')
        ->and(ServiceStatus::Waiting->canTransitionTo(ServiceStatus::InProgress))->toBeTrue()
        ->and(ServiceStatus::Inspection->canTransitionTo(ServiceStatus::InProgress))->toBeTrue()
        ->and(ServiceStatus::Completed->canTransitionTo(ServiceStatus::Delivered))->toBeTrue();
});

it('records a service start with a distinct diagnosis and audit event', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $order = ServiceOrder::factory()->create(['status' => ServiceStatus::Approved]);
    app(UpdateServiceOrder::class)->update($admin, $order, [
        'status' => ServiceStatus::InProgress->value,
        'diagnosis' => 'Kampas rem tipis.',
        'notes' => 'Pelanggan menyetujui penggantian.',
    ]);

    expect($order->fresh()->status)->toBe(ServiceStatus::InProgress)
        ->and($order->fresh()->started_at)->not->toBeNull()
        ->and($order->fresh()->diagnosis)->toBe('Kampas rem tipis.')
        ->and($order->fresh()->complaint)->toBe($order->complaint)
        ->and(AuditLog::where('action', 'service.updated')->count())->toBe(1);
});

it('rejects illegal jumps and final record edits', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $order = ServiceOrder::factory()->create(['status' => ServiceStatus::Waiting]);
    expect(fn () => app(UpdateServiceOrder::class)->update($admin, $order, ['status' => 'delivered']))
        ->toThrow(ValidationException::class);

    $order->update(['status' => ServiceStatus::Delivered]);
    expect(fn () => app(UpdateServiceOrder::class)->update($admin, $order, ['status' => 'delivered', 'diagnosis' => 'Ubah']))
        ->toThrow(ValidationException::class);
});

it('restricts mechanics to assigned orders and work-only changes', function () {
    $mechanic = User::factory()->create(['role' => 'mechanic']);
    $other = User::factory()->create(['role' => 'mechanic']);
    $order = ServiceOrder::factory()->create(['mechanic_id' => $mechanic->id, 'status' => 'in_progress']);

    expect(fn () => app(UpdateServiceOrder::class)->update($other, $order, ['status' => 'completed']))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(UpdateServiceOrder::class)->update($mechanic, $order, ['status' => 'cancelled']))
        ->toThrow(ValidationException::class);
    expect(fn () => app(UpdateServiceOrder::class)->update($mechanic, $order, ['status' => 'in_progress', 'mechanic_id' => $other->id]))
        ->toThrow(ValidationException::class);

    app(UpdateServiceOrder::class)->update($mechanic, $order, ['status' => 'completed', 'diagnosis' => 'Rem diperiksa.']);
    expect($order->fresh()->completed_at)->not->toBeNull();
});

it('rejects explicitly cleared cancellation reasons instead of reusing old notes', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $order = ServiceOrder::factory()->create(['notes' => 'Catatan lama']);
    expect(fn () => app(UpdateServiceOrder::class)->update($admin, $order, ['status' => 'cancelled', 'notes' => null]))
        ->toThrow(ValidationException::class);
    expect($order->fresh()->status)->toBe(ServiceStatus::Waiting);
});

it('preserves required diagnosis throughout post-approval stages', function (string $current, string $next) {
    $admin = User::factory()->create(['role' => 'admin']);
    $order = ServiceOrder::factory()->create(['status' => $current, 'diagnosis' => 'Kampas tipis.']);
    expect(fn () => app(UpdateServiceOrder::class)->update($admin, $order, ['status' => $next, 'diagnosis' => null]))
        ->toThrow(ValidationException::class);
    expect($order->fresh()->diagnosis)->toBe('Kampas tipis.');
})->with([['approved', 'in_progress'], ['in_progress', 'waiting_part'], ['completed', 'ready_for_pickup'], ['ready_for_pickup', 'delivered']]);

it('keeps service ownership separate from unrelated customer accounts', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $owner->id]);
    $vehicle = Vehicle::factory()->create(['customer_id' => $customer->id]);
    $order = ServiceOrder::factory()->create(['vehicle_id' => $vehicle->id, 'customer_id' => $customer->id]);

    expect(Gate::forUser($owner)->allows('view', $order))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $order))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('update', $order))->toBeFalse();
});
