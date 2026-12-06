<?php

use App\Livewire\ServiceCompletion;
use App\Models\Receipt;
use App\Models\ServiceJob;
use App\Models\ServiceOrder;
use App\Models\User;
use Livewire\Livewire;

it('updates the reviewed total when discount changes without a manual refresh', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Pemeriksaan rutin selesai.']);
    $job = ServiceJob::factory()->create(['service_order_id' => $order->id, 'status' => 'pending', 'labor_price' => '25000.00']);

    $component = Livewire::actingAs($owner)->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])
        ->call('openReview')->set('notes', 'Catatan pemilik tetap disimpan.')
        ->set('discount', '5000.00')
        ->assertSet('review.discount', '5000.00')
        ->assertSet('review.grand_total', bcsub($job->labor_price, '5000.00', 2));
    $component->call('confirm')->assertHasNoErrors();

    expect($order->fresh()->receipt->discount)->toBe('5000.00')
        ->and($order->fresh()->receipt->notes)->toBe('Catatan pemilik tetap disimpan.');
});

it('does not silently accept changed source items while recalculating a discount', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => 'Pemeriksaan rutin selesai.']);
    $job = ServiceJob::factory()->create(['service_order_id' => $order->id, 'status' => 'pending', 'labor_price' => '25000.00']);
    $component = Livewire::actingAs($owner)->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])->call('openReview');
    $version = $component->get('review.review_version');
    $job->update(['labor_price' => '35000.00']);

    $component->set('discount', '5000.00')->assertSet('review.review_version', $version)
        ->assertSet('review.subtotal', '25000.00')->call('confirm')->assertHasErrors('review_version');

    expect(Receipt::count())->toBe(0)->and($order->fresh()->status->value)->toBe('in_progress');
});

it('shows completion diagnosis validation only once beside the field', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => null]);
    ServiceJob::factory()->create(['service_order_id' => $order->id, 'status' => 'pending', 'labor_price' => '25000.00']);
    $component = Livewire::actingAs($owner)->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])
        ->call('openReview')->call('confirm')->assertHasErrors('diagnosis');
    $message = $component->instance()->getErrorBag()->first('diagnosis');

    expect(substr_count($component->html(), e($message)))->toBe(1);
});

it('preserves native disclosure open state during reactive workspace updates', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress']);
    $response = $this->actingAs($owner)->get(route('services.detail', $order))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $details = $document->getElementsByTagName('details');

    expect($details->length)->toBeGreaterThanOrEqual(2);
    foreach ($details as $disclosure) {
        expect($disclosure->hasAttribute('wire:ignore.self'))->toBeTrue();
    }
});
