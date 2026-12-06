<?php

use App\Actions\CompleteServiceWithReceipt;
use App\Actions\ManageReceipt;
use App\Actions\UseServicePart;
use App\Enums\PaymentStatus;
use App\Enums\ReceiptStatus;
use App\Enums\ServiceJobStatus;
use App\Enums\ServiceStatus;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Receipt;
use App\Models\ServiceJob;
use App\Models\ServiceOrder;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\ReceiptImage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

it('issues one final receipt from a read-only review without money or handover', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Kampas rem menipis.']);
    $job = ServiceJob::factory()->create(['service_order_id' => $order->id, 'status' => 'pending', 'labor_price' => '25000.25']);
    $cancelled = ServiceJob::factory()->create(['service_order_id' => $order->id, 'status' => 'cancelled', 'labor_price' => '999.00']);
    $action = app(CompleteServiceWithReceipt::class);
    $review = $action->preview($actor, $order, ['discount' => '5000.25', 'notes' => 'Potongan pelanggan', 'diagnosis' => 'Kampas rem diganti setelah diperiksa.']);
    expect(Receipt::count())->toBe(0)->and(AuditLog::count())->toBe(0)
        ->and($job->fresh()->status)->toBe(ServiceJobStatus::Pending)
        ->and($order->fresh()->status)->toBe(ServiceStatus::InProgress)
        ->and($review['subtotal'])->toBe('25000.25')->and($review['grand_total'])->toBe('20000.00')
        ->and($review['receipt_id'])->toBeNull()->and($review['can_complete'])->toBeTrue();
    $receipt = $action->complete($actor, $order, array_intersect_key($review, array_flip(['review_version', 'discount', 'notes', 'diagnosis'])), (string) Str::uuid());
    expect($receipt->status)->toBe(ReceiptStatus::Final)->and($receipt->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($receipt->grand_total)->toBe('20000.00')->and($receipt->notes)->toBe('Potongan pelanggan')
        ->and($receipt->payments()->count())->toBe(0)->and(Receipt::count())->toBe(1)
        ->and($job->fresh()->status)->toBe(ServiceJobStatus::Completed)
        ->and($cancelled->fresh()->status)->toBe(ServiceJobStatus::Cancelled)
        ->and($order->fresh()->status)->toBe(ServiceStatus::Completed)
        ->and($order->fresh()->diagnosis)->toBe('Kampas rem diganti setelah diperiksa.')
        ->and($order->fresh()->started_at)->toBeNull()->and($order->fresh()->delivered_at)->toBeNull();
});

it('replays the original operation before freshness checks but rejects changed payloads', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Rem aus.']);
    ServiceJob::factory()->create(['service_order_id' => $order->id, 'labor_price' => '50000.00']);
    $action = app(CompleteServiceWithReceipt::class);
    $input = ['review_version' => $action->preview($actor, $order)['review_version'], 'discount' => '1000.00', 'notes' => 'Disepakati'];
    $token = (string) Str::uuid();
    $first = $action->complete($actor, $order, $input, $token);
    $auditCount = AuditLog::count();
    $second = $action->complete($actor, $order, $input, $token);
    expect($second->id)->toBe($first->id)->and(Receipt::count())->toBe(1)->and(AuditLog::count())->toBe($auditCount)
        ->and(AuditLog::where('action', 'service.completed_with_receipt')->count())->toBe(1);
    expect(fn () => $action->complete($actor, $order, [...$input, 'notes' => 'Berbeda'], $token))
        ->toThrow(ValidationException::class);
    expect(fn () => $action->complete($actor, $order, $input, (string) Str::uuid()))
        ->toThrow(ValidationException::class);
    expect($first->fresh()->notes)->toBe('Disepakati');
});

it('rejects source changes after review without completing any work', function () {
    $actor = User::factory()->create(['role' => 'admin']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Rem aus.']);
    $job = ServiceJob::factory()->create(['service_order_id' => $order->id, 'labor_price' => '50000.00']);
    $action = app(CompleteServiceWithReceipt::class);
    $review = ['review_version' => $action->preview($actor, $order)['review_version'], 'discount' => '1000.00', 'notes' => 'Tetap di form'];
    $job->update(['labor_price' => '60000.00']);
    expect(fn () => $action->complete($actor, $order, $review, (string) Str::uuid()))
        ->toThrow(ValidationException::class);
    expect(Receipt::count())->toBe(0)->and(AuditLog::count())->toBe(0)
        ->and($order->fresh()->status)->toBe(ServiceStatus::InProgress)->and($job->fresh()->status)->toBe(ServiceJobStatus::Pending);
});

it('rolls the entire completion back if a required individual audit is silently cancelled', function (string $actionName) {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Rem aus.']);
    $job = ServiceJob::factory()->create(['service_order_id' => $order->id]);
    $action = app(CompleteServiceWithReceipt::class);
    $review = ['review_version' => $action->preview($actor, $order)['review_version']];
    AuditLog::creating(fn ($log) => $log->action === $actionName ? false : null);
    try {
        expect(fn () => $action->complete($actor, $order, $review, (string) Str::uuid()))->toThrow(RuntimeException::class);
    } finally {
        AuditLog::flushEventListeners();
    }
    expect(Receipt::count())->toBe(0)->and(AuditLog::count())->toBe(0)
        ->and($job->fresh()->status)->toBe(ServiceJobStatus::Pending)->and($order->fresh()->status)->toBe(ServiceStatus::InProgress);
})->with(['service_job.updated', 'service.updated', 'receipt.created', 'receipt.finalized', 'service.completed_with_receipt']);

it('finishes legacy completed draft receipts without fabricating a start', function (string $status) {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => $status, 'diagnosis' => 'Rem aus.', 'started_at' => null]);
    $job = ServiceJob::factory()->create(['service_order_id' => $order->id, 'status' => 'pending', 'labor_price' => '50000.00']);
    $draft = app(ManageReceipt::class)->create($actor, ['service_order_id' => $order->id]);
    $action = app(CompleteServiceWithReceipt::class);
    $version = $action->preview($actor, $order)['review_version'];
    $receipt = $action->complete($actor, $order, ['review_version' => $version, 'discount' => '5000.00', 'notes' => 'Terbaru', 'diagnosis' => 'Diagnosis baru yang nyata.'], (string) Str::uuid());
    expect($receipt->id)->toBe($draft->id)->and($receipt->grand_total)->toBe('45000.00')->and($receipt->notes)->toBe('Terbaru')
        ->and($job->fresh()->status)->toBe(ServiceJobStatus::Completed)->and($order->fresh()->started_at)->toBeNull()
        ->and($order->fresh()->status->value)->toBe($status)->and($order->fresh()->diagnosis)->toBe('Diagnosis baru yang nyata.');
})->with(['completed', 'ready_for_pickup']);

it('rejects forged or invalid review fields without partial completion', function (array $fields) {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Diagnosis tersimpan.']);
    $job = ServiceJob::factory()->create(['service_order_id' => $order->id, 'labor_price' => '100.00']);
    $action = app(CompleteServiceWithReceipt::class);
    $review = ['review_version' => $action->preview($actor, $order)['review_version'], ...$fields];
    expect(fn () => $action->complete($actor, $order, $review, (string) Str::uuid()))->toThrow(ValidationException::class);
    expect(Receipt::count())->toBe(0)->and($job->fresh()->status)->toBe(ServiceJobStatus::Pending);
})->with([
    'forged status' => [['status' => 'paid']], 'forged total' => [['grand_total' => '0.01']],
    'forged subtotal' => [['subtotal' => '0.01']], 'negative discount' => [['discount' => '-1']],
    'excessive discount' => [['discount' => '101.00']], 'malformed discount' => [['discount' => []]],
    'blank diagnosis' => [['diagnosis' => '']], 'cleared diagnosis' => [['diagnosis' => null]],
    'malformed notes' => [['notes' => []]],
]);

it('rolls back completion after a late render or finalization audit exception', function (string $failure) {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Rem aus.']);
    $job = ServiceJob::factory()->create(['service_order_id' => $order->id]);
    $action = app(CompleteServiceWithReceipt::class);
    $review = ['review_version' => $action->preview($actor, $order)['review_version'], 'diagnosis' => 'Diagnosis diperbarui.'];
    if ($failure === 'render') {
        $this->mock(ReceiptImage::class)->shouldReceive('render')->once()->andThrow(new RuntimeException('renderer unavailable'));
    } else {
        AuditLog::creating(function ($audit) {
            if ($audit->action === 'receipt.finalized') {
                throw new RuntimeException('audit unavailable');
            }
        });
    }
    try {
        expect(fn () => $action->complete($actor, $order, $review, (string) Str::uuid()))->toThrow(RuntimeException::class);
    } finally {
        AuditLog::flushEventListeners();
    }
    expect(Receipt::count())->toBe(0)->and(AuditLog::count())->toBe(0)->and($job->fresh()->status)->toBe(ServiceJobStatus::Pending)
        ->and($order->fresh()->status)->toBe(ServiceStatus::InProgress)->and($order->fresh()->diagnosis)->toBe('Rem aus.');
})->with(['render', 'audit']);

it('uses installed part snapshots once and ignores returned parts', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Oli perlu diganti.']);
    $product = InventoryItem::factory()->create(['current_stock' => 10, 'selling_price' => '10000.25']);
    $part = app(UseServicePart::class)->use($actor, $order, $product->id, 2);
    $returned = app(UseServicePart::class)->use($actor, $order, $product->id, 1);
    app(UseServicePart::class)->returnPart($actor, $order, $returned);
    $product->update(['selling_price' => '99999.00']);
    $stock = $product->fresh()->current_stock;
    $movements = StockMovement::count();
    $action = app(CompleteServiceWithReceipt::class);
    $review = $action->preview($actor, $order);
    expect($review['parts'])->toHaveCount(1)->and($review['parts'][0]['id'])->toBe($part->id)->and($review['subtotal'])->toBe('20000.50');
    $receipt = $action->complete($actor, $order, ['review_version' => $review['review_version']], (string) Str::uuid());
    expect($receipt->grand_total)->toBe('20000.50')->and($receipt->items()->count())->toBe(1)
        ->and($product->fresh()->current_stock)->toBe($stock)->and(StockMovement::count())->toBe($movements);
    $png = app(ReceiptImage::class)->render($receipt);
    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");
});

it('requires genuine diagnosis and an explicitly started lifecycle', function (string $status) {
    $actor = User::factory()->create(['role' => 'admin']);
    $order = ServiceOrder::factory()->create(['status' => $status]);
    ServiceJob::factory()->create(['service_order_id' => $order->id]);
    $action = app(CompleteServiceWithReceipt::class);
    $preview = $action->preview($actor, $order);
    expect($preview['can_complete'])->toBe($status === 'in_progress');
    expect(fn () => $action->complete($actor, $order, ['review_version' => $preview['review_version']], (string) Str::uuid()))
        ->toThrow(ValidationException::class);
    expect(Receipt::count())->toBe(0)->and($order->fresh()->started_at)->toBeNull()->and($order->fresh()->diagnosis)->toBeNull();
})->with(['waiting', 'inspection', 'approved', 'waiting_part', 'in_progress', 'delivered', 'cancelled']);

it('reauthorizes stale actor objects for preview and completion', function (string $role) {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Rem aus.']);
    $action = app(CompleteServiceWithReceipt::class);
    $review = ['review_version' => $action->preview($actor, $order)['review_version']];
    User::whereKey($actor->id)->update(['role' => $role]);
    expect(fn () => $action->preview($actor, $order))->toThrow(AuthorizationException::class);
    expect(fn () => $action->complete($actor, $order, $review, (string) Str::uuid()))->toThrow(AuthorizationException::class);
    expect(Receipt::count())->toBe(0);
})->with(['mechanic', 'customer']);

it('settles zero totals without inventing payments and rejects an empty invoice', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Periksa rem garansi.']);
    $action = app(CompleteServiceWithReceipt::class);
    $review = ['review_version' => $action->preview($actor, $order)['review_version']];
    expect(fn () => $action->complete($actor, $order, $review, (string) Str::uuid()))->toThrow(ValidationException::class);
    expect($order->fresh()->status)->toBe(ServiceStatus::InProgress)->and(Receipt::count())->toBe(0);
    ServiceJob::factory()->create(['service_order_id' => $order->id, 'labor_price' => '100.00']);
    $review = ['review_version' => $action->preview($actor, $order)['review_version'], 'discount' => '100.00'];
    $receipt = $action->complete($actor, $order, $review, (string) Str::uuid());
    expect($receipt->status)->toBe(ReceiptStatus::Paid)->and($receipt->grand_total)->toBe('0.00')->and($receipt->payments()->count())->toBe(0)
        ->and($order->fresh()->delivered_at)->toBeNull();
});

it('rejects corrupted negative source prices during read-only review', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress']);
    ServiceJob::factory()->create(['service_order_id' => $order->id, 'labor_price' => '500.00']);
    ServiceJob::factory()->create(['service_order_id' => $order->id, 'labor_price' => '-1.00']);
    expect(fn () => app(CompleteServiceWithReceipt::class)->preview($actor, $order))->toThrow(ValidationException::class);
    expect(Receipt::count())->toBe(0);
});
