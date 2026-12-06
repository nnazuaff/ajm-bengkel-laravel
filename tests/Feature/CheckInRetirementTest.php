<?php

use App\Models\User;

it('retires public staff and QR checkin routes for everyone', function () {
    foreach ([null, 'customer', 'owner', 'mechanic'] as $role) {
        if ($role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
        } else {
            auth()->logout();
        }
        foreach (['/check-in', '/check-ins', '/check-ins/qr'] as $path) {
            $this->get($path)->assertGone();
        }
    }
});

it('removes checkin entry points while preserving booking and workshop assets', function () {
    $this->get('/')->assertOk()->assertDontSee('/check-in')->assertDontSee('Scan QR')
        ->assertSee(route('booking.guest'))->assertSee('/images/workshop/ajm-front-960.webp', false);
    $this->actingAs(User::factory()->create())->get('/portal')->assertOk()
        ->assertDontSee('/check-in')->assertDontSee('Check-in')->assertSee(route('booking.mine'));
    $this->actingAs(User::factory()->create(['role' => 'owner']))->get('/dashboard')->assertOk()
        ->assertDontSee('/check-ins')->assertSee(route('services.index'))->assertSee(route('bookings.index'));
});
