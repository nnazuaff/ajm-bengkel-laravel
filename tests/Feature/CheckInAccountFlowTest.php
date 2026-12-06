<?php

use App\Actions\SubmitCheckIn;
use App\Livewire\CustomerPortal;
use App\Models\CheckIn;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('never replaces or logs in a preexisting account using retired public contact fields', function () {
    $existing = User::factory()->create(['phone' => '6281234567890']);
    $customer = Customer::factory()->create(['user_id' => $existing->id, 'phone' => $existing->phone]);
    $before = $existing->fresh()->getRawOriginal();
    expect(fn () => app(SubmitCheckIn::class)->submit(['name' => 'Impostor', 'phone' => $existing->phone, 'email' => $existing->email, 'password' => 'new-password'], 'known-token'))->toThrow(HttpException::class);
    $this->assertGuest();
    expect($existing->fresh()->getRawOriginal())->toBe($before)->and($customer->fresh()->user_id)->toBe($existing->id)->and(User::count())->toBe(1)->and(CheckIn::count())->toBe(0);
});

it('keeps offline history inaccessible despite matching phone email and vehicle plate', function () {
    $user = User::factory()->create(['phone' => '6281234567890']);
    $customer = Customer::factory()->create(['phone' => $user->phone, 'email' => $user->email]);
    $vehicle = Vehicle::factory()->create(['customer_id' => $customer->id]);
    Livewire::actingAs($user)->test(CustomerPortal::class)->assertDontSee($vehicle->license_plate)->assertSee('Histori lama menunggu verifikasi identitas');
    expect($customer->fresh()->user_id)->toBeNull();
});

it('allows a passwordless phone customer to open profile without a fabricated email', function () {
    $user = User::factory()->create(['email' => null, 'identity_verified_at' => now()]);
    Livewire::actingAs($user)->test('pages::settings.profile')->assertSet('email', '')->assertDontSee('Your email address is unverified.');
});

it('preserves normal credential login for existing historical customers', function () {
    $user = User::factory()->create(['password' => 'safe-password-123']);
    $customer = Customer::factory()->create(['user_id' => $user->id]);
    CheckIn::create(['customer_id' => $customer->id, 'account_id' => $user->id, 'status' => 'processing', 'checked_in_at' => now()->subDays(5)]);
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'safe-password-123'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
    $this->get(route('portal'))->assertOk()->assertSee(route('booking.mine'));
});
