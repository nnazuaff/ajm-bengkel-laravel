<?php

use App\Livewire\ServiceJobs;
use App\Models\AuditLog;
use App\Models\ServiceJob;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\WorkshopSetting;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('sets a real oil labor rate once and adds it to another motorcycle with one tap', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress', 'diagnosis' => null]);
    $page = Livewire::actingAs($owner)->test(ServiceJobs::class, ['serviceOrderId' => $order->id])
        ->assertSee('Ganti oli')->call('addOilChange', null, null)->assertSet('showForm', true)
        ->assertSet('form.labor_price', '')->call('save')->assertHasErrors('form.labor_price')
        ->set('form.labor_price', '15000')->call('save')->assertHasNoErrors()->assertSet('showForm', false);
    $first = $order->jobs()->sole();
    expect($first->name)->toBe('Ganti oli')->and($first->labor_price)->toBe('15000.00')
        ->and($order->fresh()->diagnosis)->toBeNull()->and($order->parts()->count())->toBe(0);
    $next = ServiceOrder::factory()->create();
    Livewire::actingAs($owner)->test(ServiceJobs::class, ['serviceOrderId' => $next->id])
        ->call('addOilChange', '15000.00', null)->call('addOilChange', '15000.00', null)->assertHasNoErrors();
    expect($next->jobs()->sole()->labor_price)->toBe('15000.00');
    $page->call('edit', $first->id)->set('form.name', 'Ganti oli gratis khusus hari ini')->set('form.labor_price', '0')
        ->call('save')->call('addOilChange', '15000.00', null)->assertHasNoErrors();
    expect($order->jobs()->sole()->labor_price)->toBe('0.00')
        ->and(WorkshopSetting::current()->oil_change_labor_price)->toBe('15000.00')
        ->and(ServiceJob::count())->toBe(2);
});

it('accepts an explicit free rate and blocks stale quick adds or tariff edits', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $first = ServiceOrder::factory()->create();
    $second = ServiceOrder::factory()->create();
    $tab = Livewire::actingAs($owner)->test(ServiceJobs::class, ['serviceOrderId' => $first->id])
        ->call('openOilRate')->set('form.labor_price', '0')->call('save')->assertHasNoErrors()
        ->call('openOilRate')->assertSet('form.labor_price', '0.00');
    $other = Livewire::actingAs($owner)->test(ServiceJobs::class, ['serviceOrderId' => $second->id])
        ->call('addOilChange', '0.00', null)->assertHasNoErrors()
        ->call('openOilRate')->set('form.labor_price', '12000.50')->call('save')->assertHasNoErrors();
    $tab->set('form.labor_price', '22000')->call('save')->assertHasErrors('form.oil_rate')
        ->call('closeForm')->call('addOilChange', '0.00', null)->assertHasErrors('form.oil_rate');
    expect($first->jobs()->count())->toBe(0)->and($second->jobs()->sole()->labor_price)->toBe('0.00')
        ->and(WorkshopSetting::current()->oil_change_labor_price)->toBe('12000.50');
});

it('requires a fresh tap after cancellation and retains both service snapshots', function () {
    $owner = User::factory()->create(['role' => 'admin']);
    $order = ServiceOrder::factory()->create();
    $page = Livewire::actingAs($owner)->test(ServiceJobs::class, ['serviceOrderId' => $order->id])
        ->call('addOilChange', null, null)->set('form.labor_price', '8900')->call('save')->assertHasNoErrors();
    $job = $order->jobs()->sole();
    $page->call('cancel', $job->id)->call('addOilChange', '8900.00', null)->assertHasErrors('form.status');
    expect($order->jobs()->count())->toBe(1);
    $page->call('addOilChange', '8900.00', $job->id)->call('addOilChange', '8900.00', $job->id)->assertHasNoErrors();
    expect($order->jobs()->count())->toBe(2)->and($job->fresh()->status->value)->toBe('cancelled')
        ->and($order->jobs()->where('status', 'pending')->sole()->labor_price)->toBe('8900.00');
});

it('preserves an existing manually entered oil change without duplication', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create();
    $manual = ServiceJob::factory()->for($order)->create(['name' => 'GANTI OLI', 'labor_price' => '2500.00']);
    Livewire::actingAs($owner)->test(ServiceJobs::class, ['serviceOrderId' => $order->id])
        ->assertSee('Jasa ganti oli sudah tercatat.')->call('openOilRate')->set('form.labor_price', '7500')->call('save')
        ->call('addOilChange', '7500.00', null)->assertHasNoErrors();
    expect($order->jobs()->sole()->id)->toBe($manual->id)->and($manual->fresh()->labor_price)->toBe('2500.00');
});

it('denies mechanic and revoked manager shortcut calls', function (bool $revoked) {
    $actor = User::factory()->create(['role' => $revoked ? 'owner' : 'mechanic']);
    $order = ServiceOrder::factory()->create(['mechanic_id' => $actor->id]);
    $page = Livewire::actingAs($actor)->test(ServiceJobs::class, ['serviceOrderId' => $order->id]);
    if ($revoked) {
        $page->call('addOilChange', null, null)->set('form.labor_price', '9500');
        User::whereKey($actor->id)->update(['role' => 'mechanic']);
        $page->call('save')->assertForbidden();
    } else {
        $page->assertDontSee('Ubah tarif')->call('addOilChange', '999.00', null)->assertForbidden();
    }
    expect($order->jobs()->count())->toBe(0)->and(WorkshopSetting::current()->oil_change_labor_price)->toBeNull();
})->with([false, true]);

it('prevents saving a shortcut and tariff on an order closed after opening the form', function () {
    $actor = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create(['status' => 'in_progress']);
    $page = Livewire::actingAs($actor)->test(ServiceJobs::class, ['serviceOrderId' => $order->id])
        ->call('addOilChange', null, null)->set('form.labor_price', '12500');
    $order->update(['status' => 'completed']);
    $page->call('save')->assertHasErrors('form.status');
    expect(WorkshopSetting::current()->oil_change_labor_price)->toBeNull()->and($order->jobs()->count())->toBe(0);
});

it('rolls back shortcut price, audit and job if the job audit fails', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create();
    $page = Livewire::actingAs($owner)->test(ServiceJobs::class, ['serviceOrderId' => $order->id])
        ->call('addOilChange', null, null)->set('form.labor_price', '5555');
    AuditLog::creating(fn ($audit) => $audit->action !== 'service_job.created');
    try {
        expect(fn () => $page->call('save'))->toThrow(RuntimeException::class);
    } finally {
        AuditLog::flushEventListeners();
    }
    expect($order->jobs()->count())->toBe(0)->and(WorkshopSetting::current()->oil_change_labor_price)->toBeNull()
        ->and(AuditLog::where('action', 'workshop.oil_change_rate_updated')->exists())->toBeFalse();
});

it('binds preset changes to the locked order and previous job id', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $order = ServiceOrder::factory()->create();
    $foreign = ServiceJob::factory()->create(['name' => 'Ganti oli', 'status' => 'cancelled']);
    $page = Livewire::actingAs($owner)->test(ServiceJobs::class, ['serviceOrderId' => $order->id])
        ->call('openOilRate')->set('form.labor_price', '4500')->call('save')->assertHasNoErrors();
    expect(fn () => $page->set('serviceOrderId', $foreign->service_order_id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    $page->call('addOilChange', '4500.00', $foreign->id)->assertHasErrors('form.status');
    expect($order->jobs()->count())->toBe(0)->and($foreign->fresh()->status->value)->toBe('cancelled');
});
