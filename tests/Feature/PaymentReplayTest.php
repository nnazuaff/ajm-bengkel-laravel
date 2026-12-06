<?php

use App\Actions\ManageReceipt;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

it('binds a payment request to its exact actor and submitted payment fields', function (string $field) {
    $actor = User::factory()->create(['role' => 'admin']);
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.00']);
    $nonce = (string) Str::uuid();
    $input = ['amount' => '40.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d H:i:s'), 'reference' => 'Asli'];
    $action = app(ManageReceipt::class);
    $original = $action->payOnce($actor, $receipt, $input, $nonce);
    expect($action->payOnce($actor, $receipt, $input, $nonce)->id)->toBe($original->id);
    if ($field === 'actor') {
        $actor = User::factory()->create(['role' => 'owner']);
    } else {
        $input[$field] = match ($field) {
            'amount' => '40.0',
            'method' => 'transfer',
            'paid_at' => now()->subMinute()->format('Y-m-d H:i:s'),
            'reference' => 'Berbeda',
        };
    }
    expect(fn () => $action->payOnce($actor, $receipt, $input, $nonce))->toThrow(ValidationException::class);
    expect($receipt->payments()->count())->toBe(1)
        ->and(AuditLog::where('action', 'payment.requested')->count())->toBe(1);
})->with(['actor', 'amount', 'method', 'paid_at', 'reference']);

it('rolls back payment balance and request marker on audit exception or silent veto', function (string $event, bool $veto) {
    $actor = User::factory()->create(['role' => 'admin']);
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.00']);
    $nonce = (string) Str::uuid();
    $input = ['amount' => '100.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d H:i:s')];
    $seen = [];
    AuditLog::creating(function (AuditLog $audit) use ($event, $veto, &$seen) {
        $seen[] = $audit->action;
        if ($audit->action === $event) {
            return $veto ? false : throw new RuntimeException('Audit unavailable');
        }
    });
    try {
        expect(fn () => app(ManageReceipt::class)->payOnce($actor, $receipt, $input, $nonce))->toThrow(RuntimeException::class);
    } finally {
        AuditLog::flushEventListeners();
    }
    expect($seen)->toContain($event)
        ->and(Payment::count())->toBe(0)
        ->and(AuditLog::count())->toBe(0)
        ->and($receipt->fresh()->status->value)->toBe('final')
        ->and($receipt->fresh()->payment_status->value)->toBe('unpaid');
    $payment = app(ManageReceipt::class)->payOnce($actor, $receipt, $input, $nonce);
    expect($payment->exists)->toBeTrue()
        ->and($receipt->payments()->count())->toBe(1)
        ->and($receipt->fresh()->status->value)->toBe('paid')
        ->and(AuditLog::where('action', 'payment.requested')->count())->toBe(1);
})->with([
    'payment audit exception' => ['payment.created', false],
    'payment audit veto' => ['payment.created', true],
    'late marker exception' => ['payment.requested', false],
    'late marker veto' => ['payment.requested', true],
]);

it('does not persist a request marker when payment creation is silently cancelled', function () {
    $actor = User::factory()->create(['role' => 'admin']);
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.00']);
    Payment::creating(fn () => false);
    try {
        expect(fn () => app(ManageReceipt::class)->payOnce($actor, $receipt, [
            'amount' => '40.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d H:i:s'),
        ], (string) Str::uuid()))->toThrow(RuntimeException::class);
    } finally {
        Payment::flushEventListeners();
    }
    expect(Payment::count())->toBe(0)->and(AuditLog::count())->toBe(0)
        ->and($receipt->fresh()->payment_status->value)->toBe('unpaid');
});

it('does not reapply an original request after its payment was reversed', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.00']);
    $input = ['amount' => '40.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d H:i:s')];
    $nonce = (string) Str::uuid();
    $action = app(ManageReceipt::class);
    $payment = $action->payOnce($actor, $receipt, $input, $nonce);
    $action->reversePayment($actor, $payment, 'Koreksi');
    expect($action->payOnce($actor, $receipt, $input, $nonce)->id)->toBe($payment->id)
        ->and($receipt->payments()->count())->toBe(1)
        ->and($receipt->payments()->sole()->reversed_at)->not->toBeNull();
    $action->payOnce($actor, $receipt, $input, (string) Str::uuid());
    expect($receipt->payments()->count())->toBe(2);
});

it('rechecks current permissions before payments and accepted replays', function () {
    $actor = User::factory()->create(['role' => 'admin']);
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.00']);
    $input = ['amount' => '40.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d H:i:s')];
    $nonce = (string) Str::uuid();
    $action = app(ManageReceipt::class);
    $action->payOnce($actor, $receipt, $input, $nonce);
    User::whereKey($actor->id)->update(['role' => 'customer']);

    expect(fn () => $action->payOnce($actor, $receipt, $input, $nonce))
        ->toThrow(AuthorizationException::class);
    expect(fn () => $action->payOnce($actor, $receipt, $input, (string) Str::uuid()))
        ->toThrow(AuthorizationException::class);
    expect($receipt->payments()->count())->toBe(1);
});
