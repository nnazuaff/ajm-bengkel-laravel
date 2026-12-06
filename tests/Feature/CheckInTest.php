<?php

use App\Actions\ManageCheckInCode;
use App\Actions\ProcessCheckIn;
use App\Actions\SubmitCheckIn;
use App\Models\AuditLog;
use App\Models\CheckIn;
use App\Models\CheckInCode;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('rejects retired checkin submission without creating accounts or contacts', function () {
    expect(fn () => app(SubmitCheckIn::class)->submit(['name' => 'Tamu', 'phone' => '081234567890', 'code' => '123456'], 'old-browser-token'))
        ->toThrow(HttpException::class);
    expect(CheckIn::count())->toBe(0)->and(Customer::count())->toBe(0)->and(User::count())->toBe(0);
});

it('preserves every historical entry when conversion cancellation or retry is attempted', function (string $status) {
    $actor = User::factory()->create(['role' => 'owner']);
    $entry = CheckIn::create(['customer_id' => Customer::factory()->create()->id, 'status' => $status, 'checked_in_at' => now()->subDays(10)]);
    $before = $entry->fresh()->getRawOriginal();
    expect(fn () => app(ProcessCheckIn::class)->process($actor, $entry, ['identity_verified' => true]))->toThrow(HttpException::class);
    expect(fn () => app(ProcessCheckIn::class)->cancel($actor, $entry))->toThrow(HttpException::class);
    expect($entry->fresh()->getRawOriginal())->toBe($before)->and(ServiceOrder::count())->toBe(0)->and(AuditLog::count())->toBe(0);
})->with(['waiting', 'processing', 'converted_to_service', 'cancelled']);

it('never rotates or disables historical checkin codes', function (string $role) {
    $actor = User::factory()->create(['role' => $role]);
    $code = CheckInCode::findOrFail(1);
    $code->update(['code' => '123456', 'active' => true]);
    $before = $code->fresh()->getRawOriginal();
    expect(fn () => app(ManageCheckInCode::class)->generate($actor))->toThrow(HttpException::class);
    expect(fn () => app(ManageCheckInCode::class)->disable($actor))->toThrow(HttpException::class);
    expect($code->fresh()->getRawOriginal())->toBe($before)->and($code->toArray())->not->toHaveKey('code')
        ->and($code->getRawOriginal('code'))->not->toBe('123456')->and(AuditLog::count())->toBe(0);
})->with(['owner', 'admin', 'mechanic', 'customer']);
