<?php

use App\Actions\ManageReceipt;
use App\Enums\PaymentMethod;
use App\Livewire\ReceiptEditor;
use App\Models\AuditLog;
use App\Models\Receipt;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Rupiah;
use Livewire\Livewire;

it('settles the exact reviewed balance in one confirmed action using the selected payment details', function () {
    $actor = User::factory()->create(['role' => 'admin']);
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.25']);
    $page = Livewire::actingAs($actor)->test(ReceiptEditor::class, ['receipt' => $receipt->id])
        ->set('amount', '30.00')->call('pay')->assertHasNoErrors()
        ->assertSee('Bayar sisa Rp 70,25')->set('method', 'qris')->set('reference', 'Kasir uji');
    $retry = clone $page;
    $page->call('payRemaining', '70.25')->assertHasNoErrors()->assertSee('Lunas')->assertDontSee('Bayar sisa');
    $retry->call('payRemaining', '70.25')->assertHasNoErrors();
    expect($receipt->payments()->count())->toBe(2)
        ->and($receipt->payments()->where('reference', 'Kasir uji')->sole()->only(['amount', 'method']))->toBe(['amount' => '70.25', 'method' => PaymentMethod::Qris]);
});

it('requires fresh confirmation when a payment or reversal changes the balance', function (bool $reverse) {
    $actor = User::factory()->create(['role' => 'owner']);
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.00']);
    $action = app(ManageReceipt::class);
    $input = ['amount' => '30.00', 'paid_at' => now()->toDateTimeString(), 'method' => 'cash'];
    $partial = $action->pay($actor, $receipt, $input);
    $page = Livewire::actingAs($actor)->test(ReceiptEditor::class, ['receipt' => $receipt->id])->assertSee('Bayar sisa Rp 70');
    $nonce = $page->get('paymentNonce');
    if ($reverse) {
        $action->reversePayment($actor, $partial, 'Koreksi');
    } else {
        $action->pay($actor, $receipt, $input);
    }
    $count = $receipt->payments()->count();
    $balance = $reverse ? '100.00' : '40.00';
    $page->call('payRemaining', '70.00')->assertHasErrors('receipt')->assertSee('Sisa tagihan berubah')
        ->assertSet('paymentNonce', $nonce)->assertSee('Bayar sisa '.Rupiah::format($balance));
    expect($receipt->payments()->count())->toBe($count);
    $page->call('payRemaining', $balance)->assertHasNoErrors();
    expect($receipt->fresh()->status->value)->toBe('paid');
})->with([true, false]);

it('rejects a replayed nonce for a different payment intent or amount', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.00']);
    $page = Livewire::actingAs($actor)->test(ReceiptEditor::class, ['receipt' => $receipt->id]);
    $retry = clone $page;
    $page->call('payRemaining', '100.00')->assertHasNoErrors();
    $retry->set('amount', '100.00')->call('pay')->assertHasErrors('receipt');
    $retry->call('payRemaining', '80.00')->assertHasErrors('receipt');
    expect($receipt->payments()->count())->toBe(1);
});

it('can hand over before or after settlement and does not couple the events', function (string $status, string $serviceStatus) {
    $order = ServiceOrder::factory()->create(['status' => $serviceStatus]);
    $receipt = Receipt::factory()->create(['service_order_id' => $order->id, 'status' => 'final', 'grand_total' => '200.50']);
    $actor = User::factory()->create(['role' => 'owner']);
    $page = Livewire::actingAs($actor)->test(ReceiptEditor::class, ['receipt' => $receipt->id])
        ->assertSee('Motor sudah diambil')->assertSee($order->vehicle->license_plate);
    if ($status === 'paid') {
        $page->call('payRemaining', '200.50')->assertHasNoErrors();
        expect($order->fresh()->delivered_at)->toBeNull();
    }
    $replay = clone $page;
    $page->call('deliverService')->assertHasNoErrors()->assertDontSee('Motor sudah diambil');
    $replay->call('deliverService')->assertHasNoErrors();
    expect($order->fresh()->status->value)->toBe('delivered')
        ->and($order->fresh()->delivered_at)->not->toBeNull()
        ->and(AuditLog::where('action', 'service.updated')->count())->toBe(1)
        ->and($receipt->fresh()->status->value)->toBe($status)
        ->and($receipt->payments()->count())->toBe($status === 'paid' ? 1 : 0);
    if ($status === 'final') {
        $page->assertSee('Bayar sisa Rp 200,50')->call('payRemaining', '200.50')->assertHasNoErrors();
        expect($receipt->fresh()->status->value)->toBe('paid');
    }
})->with([['paid', 'completed'], ['final', 'ready_for_pickup']]);

it('rejects handover outside a final service receipt with a completed order', function (string $receiptStatus, ?string $serviceStatus) {
    $order = $serviceStatus ? ServiceOrder::factory()->create(['status' => $serviceStatus]) : null;
    $receipt = Receipt::factory()->create(['service_order_id' => $order?->id, 'status' => $receiptStatus]);
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(ReceiptEditor::class, ['receipt' => $receipt->id])
        ->assertDontSee('Motor sudah diambil');
    $page->call('deliverService')->assertHasErrors($serviceStatus === 'in_progress' ? 'status' : 'receipt');
    expect($order?->fresh()->delivered_at)->toBeNull()->and($receipt->payments()->count())->toBe(0);
})->with([['draft', 'completed'], ['voided', 'completed'], ['final', null], ['paid', 'in_progress']]);

it('refuses counter actions after workshop access is revoked', function (string $method) {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'completed']);
    $receipt = Receipt::factory()->create(['service_order_id' => $order->id, 'status' => 'final', 'grand_total' => '100.00']);
    $page = Livewire::actingAs($actor)->test(ReceiptEditor::class, ['receipt' => $receipt->id]);
    User::whereKey($actor->id)->update(['role' => 'customer']);
    $page->call($method, ...($method === 'payRemaining' ? ['100.00'] : []))->assertForbidden();
    expect($order->fresh()->delivered_at)->toBeNull()->and($receipt->payments()->count())->toBe(0);
})->with(['payRemaining', 'deliverService']);

it('shows independent payment and handover confirmations before invoice line items', function () {
    $order = ServiceOrder::factory()->create(['status' => 'completed']);
    $receipt = Receipt::factory()->create(['service_order_id' => $order->id, 'status' => 'final', 'grand_total' => '100.00']);
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))->test(ReceiptEditor::class, ['receipt' => $receipt->id]);
    $dom = new DOMDocument;
    @$dom->loadHTML($page->html());
    $confirmations = [];
    foreach ($dom->getElementsByTagName('button') as $button) {
        $confirmations[$button->getAttribute('wire:click')] = $button->getAttribute('wire:confirm');
    }
    expect($confirmations["payRemaining('100.00')"])->toContain('Rp 100')->toContain('Tunai')
        ->and($confirmations['deliverService'])->toContain('sudah diambil');
    $page->assertSeeInOrder(['Bayar sisa Rp 100', 'Motor sudah diambil', 'Baris bon tersimpan']);
});
