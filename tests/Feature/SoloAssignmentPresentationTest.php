<?php

use App\Livewire\CustomerPortal;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

it('does not present optional assignment as unfinished work in the owner queue', function () {
    $order = ServiceOrder::factory()->create(['status' => 'waiting', 'mechanic_id' => null]);
    $this->actingAs(User::factory()->create(['role' => 'owner']))->get('/services')->assertOk()
        ->assertSee($order->service_number)->assertDontSee('Belum ditugaskan');
});

it('keeps completed solo work honest while preserving real mechanic attribution', function (bool $assigned) {
    $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now(), 'identity_verified_at' => now()]);
    $customer = Customer::factory()->create(['user_id' => $user->id]);
    $vehicle = Vehicle::factory()->create(['customer_id' => $customer->id]);
    $mechanic = $assigned ? User::factory()->create(['role' => 'mechanic', 'name' => 'Teknisi Uji Nyata']) : null;
    $order = ServiceOrder::factory()->create(['customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
        'status' => 'delivered', 'mechanic_id' => $mechanic?->id]);
    $page = Livewire::actingAs($user)->test(CustomerPortal::class)->call('selectOrder', $order->id)
        ->assertSee('Sudah diambil')->assertDontSee('Belum ditugaskan');
    if ($assigned) {
        $page->assertSee('Teknisi Uji Nyata');
    }
})->with([false, true]);
