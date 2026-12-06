<?php

use App\Support\WhatsappContact;

it('builds a direct whatsapp url from an Indonesian customer number', function () {
    expect(class_exists(WhatsappContact::class))->toBeTrue();
    expect(WhatsappContact::url('0812 3456-7890'))->toBe('https://wa.me/6281234567890');
});

it('normalizes supported phone formats without changing the raw value', function (string $phone, string $digits) {
    $original = $phone;

    expect(WhatsappContact::url($phone))->toBe('https://wa.me/'.$digits)
        ->and($phone)->toBe($original);
})->with([
    'local' => ['081234567890', '6281234567890'],
    'local formatted' => [' 0812 3456-7890 ', '6281234567890'],
    'local parentheses' => ['(0812) 3456.7890', '6281234567890'],
    'country code' => ['6281234567890', '6281234567890'],
    'country code formatted' => ['62 812-3456-7890', '6281234567890'],
    'international Indonesia' => ['+6281234567890', '6281234567890'],
    'international Indonesia formatted' => ['+62 812-3456-7890', '6281234567890'],
    'United Kingdom' => ['+44 7700-900123', '447700900123'],
    'United States' => ['+1 (202) 555-0123', '12025550123'],
    'Singapore' => ['+65 8123-4567', '6581234567'],
    'Germany' => ['+49 151-23456789', '4915123456789'],
]);

it('does not build a url from an empty invalid or unsafe phone', function (?string $phone) {
    expect(WhatsappContact::url($phone))->toBeNull();
})->with([
    'null' => [null],
    'empty' => [''],
    'spaces' => ['   '],
    'punctuation' => ['()- .'],
    'short local' => ['0812'],
    'short country code' => ['62812'],
    'short international' => ['+123'],
    'long international' => ['+1234567890123456'],
    'long Indonesia' => ['62812345678901234'],
    'international trunk zero' => ['+62081234567890'],
    'country starts zero' => ['+081234567890'],
    'international dialing prefix' => ['006281234567890'],
    'ambiguous local' => ['81234567890'],
    'missing international prefix' => ['447700900123'],
    'misplaced plus' => ['62+81234567890'],
    'duplicate plus' => ['++6281234567890'],
    'split country plus' => ['+6+281234567890'],
    'embedded newline' => ["62812\n34567890"],
    'trailing newline' => ["6281234567890\n"],
    'tab' => ["62812\t34567890"],
    'extension' => ['6281234567890 ext 99'],
    'url' => ['https://wa.me/6281234567890'],
    'script scheme' => ['javascript:6281234567890'],
    'query injection' => ['6281234567890?text=secret'],
    'fragment injection' => ['6281234567890#secret'],
    'html injection' => ['6281234567890"><script>alert(1)</script>'],
    'unicode digits' => ['６２８１２３４５６７８９０'],
]);
