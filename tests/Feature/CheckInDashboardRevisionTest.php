<?php

use App\Livewire\CustomerPortal;
use App\Models\CheckIn;
use App\Models\Customer;
use App\Models\User;
use Livewire\Livewire;

it('does not let retired pending checkins block the customer portal or booking access', function () {
    $user = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $user->id]);
    $entry = CheckIn::create(['customer_id' => $customer->id, 'status' => 'waiting', 'checked_in_at' => now()->subDays(20)]);
    $before = $entry->fresh()->getRawOriginal();
    Livewire::actingAs($user)->test(CustomerPortal::class)->assertDontSee('Check-in')->assertSee(route('booking.mine'));
    $this->actingAs($user)->get(route('booking.mine'))->assertOk();
    expect($entry->fresh()->getRawOriginal())->toBe($before);
});

it('removes the account configuration action from customer list', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']))->get(route('customers.index'))->assertOk()->assertDontSee('Akses akun');
});
