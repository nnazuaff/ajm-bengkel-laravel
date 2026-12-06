<?php

use App\Enums\ServiceStatus;
use App\Livewire\ServiceCompletion;
use App\Models\AuditLog;
use App\Models\Receipt;
use App\Models\ServiceJob;
use App\Models\ServiceOrder;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('opens a read only completion review with the actual source version', function () {
    $order = ServiceOrder::factory()->create(['status' => ServiceStatus::InProgress, 'diagnosis' => null]);
    ServiceJob::factory()->for($order)->create(['name' => 'Bersihkan rem', 'labor_price' => '25000.00']);
    $audits = AuditLog::count();
    Livewire::actingAs(User::factory()->create(['role' => 'owner']))
        ->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])
        ->call('openReview')->assertSet('showReview', true)->assertSee('Bersihkan rem')
        ->assertSee('Diagnosis hasil pemeriksaan')->assertSee('Selesaikan servis & terbitkan nota')
        ->assertSet('review.review_version', fn ($value) => is_string($value) && $value !== '');
    expect(Receipt::count())->toBe(0)->and(AuditLog::count())->toBe($audits)
        ->and($order->fresh()->status)->toBe(ServiceStatus::InProgress);
});

it('does not discard completion input when sources change', function () {
    $order = ServiceOrder::factory()->create(['status' => ServiceStatus::InProgress, 'diagnosis' => 'Kampas tipis.']);
    $job = ServiceJob::factory()->for($order)->create(['labor_price' => '25000.00']);
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))
        ->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])->call('openReview')
        ->set('discount', '1000.00')->set('notes', 'Potongan pelanggan')->call('refreshReview');
    $version = $page->get('review.review_version');
    $job->update(['labor_price' => '30000.00']);
    $page->call('confirm')->assertHasErrors()->assertSet('showReview', true)
        ->assertSet('discount', '1000.00')->assertSet('notes', 'Potongan pelanggan')
        ->assertSet('review.review_version', $version);
    expect(Receipt::count())->toBe(0)->and($order->fresh()->status)->toBe(ServiceStatus::InProgress);
});

it('updates a discount review without bypassing the required diagnosis', function () {
    $order = ServiceOrder::factory()->create(['status' => ServiceStatus::InProgress, 'diagnosis' => null]);
    ServiceJob::factory()->for($order)->create(['labor_price' => '25000.00']);
    Livewire::actingAs(User::factory()->create(['role' => 'owner']))
        ->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])->call('openReview')
        ->set('discount', '1000.00')->assertSet('discount', '1000.00')
        ->assertSet('review.grand_total', bcsub('25000.00', '1000.00', 2))
        ->call('confirm')->assertHasErrors(['diagnosis']);
    expect(Receipt::count())->toBe(0);
});

it('blocks completion while a work editor is open', function () {
    $order = ServiceOrder::factory()->create(['status' => ServiceStatus::InProgress]);
    Livewire::actingAs(User::factory()->create(['role' => 'owner']))
        ->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])
        ->dispatch('service-editor-state', serviceOrderId: $order->id, editor: 'jobs', open: true)
        ->call('openReview')->assertHasErrors(['review_version'])->assertSet('showReview', false)
        ->dispatch('service-editor-state', serviceOrderId: $order->id, editor: 'jobs', open: false)
        ->call('openReview')->assertSet('showReview', true);
});

it('completes pending jobs and opens the issued receipt with one confirmation', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => ServiceStatus::InProgress, 'diagnosis' => null]);
    $job = ServiceJob::factory()->for($order)->create(['labor_price' => '25000.00']);
    $page = Livewire::actingAs($owner)->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])
        ->call('openReview')->set('diagnosis', 'Kampas rem diperiksa dan dibersihkan.')
        ->set('notes', 'Simpan nota ini.')->call('confirm')->assertHasNoErrors();
    $receipt = Receipt::sole();
    $page->assertRedirect(route('receipts.edit', $receipt))->call('confirm')
        ->assertHasNoErrors()->assertRedirect(route('receipts.edit', $receipt));
    expect($order->fresh()->status)->toBe(ServiceStatus::Completed)
        ->and($order->fresh()->delivered_at)->toBeNull()
        ->and($order->fresh()->diagnosis)->toBe('Kampas rem diperiksa dan dibersihkan.')
        ->and($job->fresh()->status->value)->toBe('completed')
        ->and($receipt->status->value)->toBe('final')->and($receipt->payments()->count())->toBe(0)
        ->and(Receipt::count())->toBe(1);
});

it('locks completion order nonce and reviewed snapshot', function (string $property) {
    $order = ServiceOrder::factory()->create();
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))
        ->test(ServiceCompletion::class, ['serviceOrderId' => $order->id]);
    expect(fn () => $page->set($property, $property === 'serviceOrderId' ? 99999 : 'forged'))
        ->toThrow(CannotUpdateLockedPropertyException::class);
})->with(['serviceOrderId', 'operationId', 'review.review_version']);

it('rejects mechanics and freshly revoked finance access', function () {
    $mechanic = User::factory()->create(['role' => 'mechanic']);
    $order = ServiceOrder::factory()->create(['mechanic_id' => $mechanic->id]);
    Livewire::actingAs($mechanic)->test(ServiceCompletion::class, ['serviceOrderId' => $order->id])->assertForbidden();
    $owner = User::factory()->create(['role' => 'owner']);
    $page = Livewire::actingAs($owner)->test(ServiceCompletion::class, ['serviceOrderId' => $order->id]);
    User::whereKey($owner->id)->update(['role' => 'customer']);
    $page->call('openReview')->assertForbidden();
});
