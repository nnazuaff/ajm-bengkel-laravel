<?php

use App\Actions\CompleteServiceWithReceipt;
use App\Actions\ManageReceipt;
use App\Livewire\ServiceCompletion;
use App\Models\AuditLog;
use App\Models\Receipt;
use App\Models\ServiceJob;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('reviews every custom legacy draft line before issuing the same final totals', function (string $status) {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => $status, 'diagnosis' => 'Pemeriksaan sudah selesai.', 'started_at' => null]);
    ServiceJob::factory()->create(['service_order_id' => $order->id, 'status' => 'completed', 'labor_price' => '25000.00']);
    $draft = app(ManageReceipt::class)->create($owner, ['service_order_id' => $order->id, 'items' => [
        ['type' => 'custom', 'description' => 'Biaya antar motor sesuai kesepakatan', 'quantity' => 2, 'unit_price' => '5000.00'],
    ]]);
    $audits = AuditLog::count();
    $review = app(CompleteServiceWithReceipt::class)->preview($owner, $order);
    expect($review['custom'] ?? [])->toHaveCount(1)
        ->and($review['custom'][0]['description'])->toBe('Biaya antar motor sesuai kesepakatan')
        ->and($review['custom'][0]['quantity'])->toBe(2)
        ->and($review['custom'][0]['unit_price'])->toBe('5000.00')
        ->and($review['custom'][0]['subtotal'])->toBe(bcmul('5000.00', '2', 2));
    $page = Livewire::actingAs($owner)->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])
        ->call('openReview')->assertSee('Biaya antar motor sesuai kesepakatan')->assertSee('Rp 5.000');
    expect(AuditLog::count())->toBe($audits)->and($draft->fresh()->status->value)->toBe('draft');
    $page->call('confirm')->assertHasNoErrors();

    expect($draft->fresh()->status->value)->toBe('final')
        ->and($draft->fresh()->grand_total)->toBe($review['grand_total'])
        ->and($draft->fresh()->items()->where('type', 'custom')->sole()->total)->toBe($review['custom'][0]['subtotal'])
        ->and($order->fresh()->started_at)->toBeNull()
        ->and($order->fresh()->status->value)->toBe($status);
})->with(['completed', 'ready_for_pickup']);

it('rejects a custom review payload instead of accepting browser supplied charges', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Pemeriksaan selesai.']);
    ServiceJob::factory()->create(['service_order_id' => $order->id, 'labor_price' => '25000.00']);
    $action = app(CompleteServiceWithReceipt::class);
    $input = ['review_version' => $action->preview($owner, $order)['review_version'],
        'custom' => [['description' => 'Biaya dari browser', 'quantity' => 1, 'unit_price' => '0.00']]];

    expect(fn () => $action->complete($owner, $order, $input, (string) Str::uuid()))->toThrow(ValidationException::class);
    expect(Receipt::count())->toBe(0)->and($order->fresh()->status->value)->toBe('in_progress');
});
