<?php

use App\Livewire\CheckInIntake;
use App\Livewire\CheckIns;
use App\Livewire\PublicCheckIn;
use App\Models\CheckIn;
use App\Models\Customer;
use App\Models\User;
use Livewire\Features\SupportReleaseTokens\ReleaseToken;
use Livewire\Mechanisms\HandleComponents\Checksum;
use Livewire\Mechanisms\HandleComponents\ComponentContext;
use Livewire\Mechanisms\HandleComponents\HandleComponents;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('blocks valid old signed Livewire snapshots before any mutation or handoff', function (string $class, string $method) {
    $owner = User::factory()->create(['role' => 'owner']);
    if ($class !== PublicCheckIn::class) {
        $this->actingAs($owner);
    }
    $handler = app(HandleComponents::class);
    $component = app('livewire')->new($class);
    $context = new ComponentContext($component);
    $context->addMemo('release', ReleaseToken::generate($component));
    $context->addMemo('children', []);
    $context->addMemo('locale', app()->getLocale());
    $snapshot = $handler->snapshot($component, $context);
    // An old, validly signed browser snapshot may still contain removed form fields.
    $snapshot['data'] = [...$snapshot['data'], 'name' => 'Legacy visitor', 'phone' => '6281234567890', 'password' => 'old-snapshot-secret', 'submitted' => true];
    unset($snapshot['checksum']);
    $snapshot['checksum'] = Checksum::generate($snapshot);
    try {
        $handler->update($snapshot, [], [['method' => $method, 'params' => []]]);
        $this->fail('Retired signed snapshot was accepted');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(410);
    }
    expect(CheckIn::count())->toBe(0)->and(Customer::count())->toBe(0)->and(User::count())->toBe(1);
    if ($class === PublicCheckIn::class) {
        $this->assertGuest();
    }
})->with([[PublicCheckIn::class, 'submit'], [PublicCheckIn::class, 'refreshStatus'], [CheckIns::class, 'generateCode'], [CheckIns::class, 'cancel'], [CheckInIntake::class, 'submit']]);

it('never consumes a historical browser token or logs into its account', function () {
    $user = User::factory()->create();
    $customer = Customer::factory()->create(['user_id' => $user->id]);
    $entry = CheckIn::create(['customer_id' => $customer->id, 'account_id' => $user->id, 'status' => 'converted_to_service', 'checked_in_at' => now(), 'browser_token_hash' => hash('sha256', 'known-old-token'), 'browser_access_expires_at' => now()->addDay()]);
    session(['check_in.id' => $entry->id, 'check_in.token' => 'known-old-token']);
    $before = $entry->fresh()->getRawOriginal();
    expect(fn () => (new PublicCheckIn)->refreshStatus())->toThrow(HttpException::class);
    $this->assertGuest();
    expect($entry->fresh()->getRawOriginal())->toBe($before);
});
