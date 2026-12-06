<?php

use App\Livewire\BookingReview;
use App\Livewire\Bookings;
use App\Livewire\ServiceHistory;
use App\Livewire\Services;
use App\Livewire\WalkInIntake;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    expect(app()->environment())->toBe('testing')
        ->and(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.sqlite.database'))->toBe(':memory:')
        ->and(storage_path())->toBe(getenv('LARAVEL_STORAGE_PATH'));

    Livewire::actingAs(User::factory()->create(['role' => 'owner']));
});

function customerWhatsappPageHtml(string $surface, ServiceOrder $order, Booking $booking): string
{
    $page = match ($surface) {
        'services list' => Livewire::test(Services::class),
        'service detail' => Livewire::test(Services::class, ['serviceOrder' => $order->id]),
        'bookings list' => Livewire::test(Bookings::class),
        'booking review' => Livewire::test(BookingReview::class)->call('openBooking', $booking->id),
        'walk in search' => Livewire::test(WalkInIntake::class)->call('openIntake')->set('intakeSearch', 'B7654WA'),
        'walk in selection' => Livewire::test(WalkInIntake::class)->call('openIntake')->call('selectVehicle', $order->vehicle_id),
        'service history list' => Livewire::test(ServiceHistory::class),
    };

    $page->assertOk();

    return $page->html();
}

/** @return array{Customer, Vehicle, ServiceOrder, Booking} */
function customerWhatsappRecords(string $phone): array
{
    $customer = Customer::factory()->create(['name' => 'Pelanggan Kontak']);
    // Simulate an existing legacy value without exercising the customer write normalizer.
    DB::table('customers')->where('id', $customer->id)->update(['phone' => $phone]);
    $customer->refresh();
    $vehicle = Vehicle::factory()->for($customer)->create(['license_plate' => 'B7654WA']);
    $order = ServiceOrder::factory()->for($customer)->for($vehicle)->create();
    $booking = Booking::factory()->create([
        'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
        'name' => 'Pemesan Kontak', 'phone' => $phone, 'status' => 'confirmed',
    ]);

    return [$customer, $vehicle, $order, $booking];
}

it('shows a safe whatsapp link at each existing customer phone without changing records', function (string $surface) {
    $phone = '0812 3456-7890';
    [$customer, $vehicle, $order, $booking] = customerWhatsappRecords($phone);
    $records = [$customer, $vehicle, $order, $booking];
    $before = array_map(fn ($record) => $record->fresh()->getRawOriginal(), $records);
    $html = customerWhatsappPageHtml($surface, $order, $booking);
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $links = $xpath->query('//a[starts-with(@href, "https://wa.me/")]');

    expect($links)->toHaveCount($surface === 'booking review' ? 2 : 1);
    /** @var DOMElement $link */
    foreach ($links as $link) {
        expect($link->getAttribute('href'))->toBe('https://wa.me/6281234567890')
            ->and($link->getAttribute('target'))->toBe('_blank')
            ->and($link->getAttribute('rel'))->toBe('noopener noreferrer')
            ->and($link->getAttribute('aria-label'))->toContain('WhatsApp', $phone, 'tab baru');
        expect($link->parentNode->textContent)->toContain($phone);
    }
    expect($xpath->query('//option//a | //input//a'))->toHaveCount(0);
    expect(array_map(fn ($record) => $record->fresh()->getRawOriginal(), $records))->toBe($before);
    expect(Customer::count())->toBe(1)->and(Vehicle::count())->toBe(1)
        ->and(ServiceOrder::count())->toBe(1)->and(Booking::count())->toBe(1);
})->with([
    'services list', 'service detail', 'bookings list', 'booking review',
    'walk in search', 'walk in selection', 'service history list',
]);

it('keeps unsafe legacy phone text escaped and unlinked on every contact surface', function (string $surface) {
    $phone = '6281234567890"><img data-wa-xss src=x onerror=alert(1)>';
    [$customer, $vehicle, $order, $booking] = customerWhatsappRecords($phone);
    $html = customerWhatsappPageHtml($surface, $order, $booking);
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);

    expect($document->textContent)->toContain($phone);
    expect($xpath->query('//a[starts-with(@href, "https://wa.me/")]'))->toHaveCount(0);
    expect($xpath->query('//*[@data-wa-xss]'))->toHaveCount(0);
    expect($customer->fresh()->getRawOriginal('phone'))->toBe($phone)
        ->and($booking->fresh()->getRawOriginal('phone'))->toBe($phone);
})->with([
    'services list', 'service detail', 'bookings list', 'booking review',
    'walk in search', 'walk in selection', 'service history list',
]);

it('links the booking snapshot and matching customer to their own phone numbers', function () {
    [$customer, $vehicle, $order, $booking] = customerWhatsappRecords('0812 3456-7890');
    $booking->update(['phone' => '+44 7700-900123']);
    $html = customerWhatsappPageHtml('booking review', $order, $booking);
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);

    expect($xpath->query('//a[@href="https://wa.me/447700900123"]'))->toHaveCount(1);
    expect($xpath->query('//a[@href="https://wa.me/6281234567890"]'))->toHaveCount(1);
    expect($booking->fresh()->getRawOriginal('phone'))->toBe('+44 7700-900123')
        ->and($customer->fresh()->getRawOriginal('phone'))->toBe('0812 3456-7890');
});

it('does not expose another mechanics customer phone or whatsapp link', function () {
    [$customer, $vehicle, $order, $booking] = customerWhatsappRecords('0812 3456-7890');
    $otherMechanic = User::factory()->create(['role' => 'mechanic']);
    $order->update(['mechanic_id' => $otherMechanic->id]);
    $mechanic = User::factory()->create(['role' => 'mechanic']);

    Livewire::actingAs($mechanic)->test(Services::class)
        ->assertDontSee($customer->name)->assertDontSee($customer->phone)
        ->assertDontSeeHtml('https://wa.me/6281234567890');
    Livewire::test(Services::class, ['serviceOrder' => $order->id])->assertForbidden();
});
