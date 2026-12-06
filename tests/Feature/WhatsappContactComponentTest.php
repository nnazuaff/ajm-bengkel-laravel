<?php

use Illuminate\Support\Facades\Blade;

it('renders an accessible direct whatsapp icon next to the unchanged phone', function () {
    expect(view()->exists('components.whatsapp-contact'))->toBeTrue();

    $html = Blade::render('<x-whatsapp-contact :phone="$phone" :name="$name" />', [
        'phone' => '0812 3456-7890',
        'name' => 'Sari Wulandari',
    ]);
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $links = $xpath->query('//a');

    expect($document->textContent)->toContain('0812 3456-7890');
    expect($links)->toHaveCount(1);
    /** @var DOMElement $link */
    $link = $links->item(0);
    expect($link->getAttribute('href'))->toBe('https://wa.me/6281234567890')
        ->and($link->getAttribute('target'))->toBe('_blank')
        ->and($link->getAttribute('rel'))->toBe('noopener noreferrer')
        ->and($link->getAttribute('aria-label'))->toBe('Chat WhatsApp Sari Wulandari di 0812 3456-7890 (tab baru)')
        ->and($link->getAttribute('title'))->toBe($link->getAttribute('aria-label'))
        ->and($link->getAttribute('class'))->toContain('size-11', 'focus-visible:', 'dark:');
    expect($xpath->query('//a//*[local-name()="svg"]'))->toHaveCount(1);
    /** @var DOMElement $icon */
    $icon = $xpath->query('//a//*[local-name()="svg"]')->item(0);
    expect($icon->getAttribute('aria-hidden'))->toBe('true');
    expect($xpath->query('//script | //img | //a[@onclick]'))->toHaveCount(0);
});

it('preserves an international number and escapes the customer name in accessible attributes', function () {
    $phone = '+44 7700-900123';
    $name = 'Sari "><img data-wa-xss src=x onerror=alert(1)>';
    $html = Blade::render('<x-whatsapp-contact :phone="$phone" :name="$name" />', compact('phone', 'name'));
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    /** @var DOMElement $link */
    $link = $xpath->query('//a')->item(0);

    expect($document->textContent)->toContain($phone);
    expect($link->getAttribute('href'))->toBe('https://wa.me/447700900123')
        ->and($link->getAttribute('aria-label'))->toBe('Chat WhatsApp '.$name.' di '.$phone.' (tab baru)');
    expect($xpath->query('//img | //script | //*[@onerror]'))->toHaveCount(0);
});

it('renders invalid or empty phone text without an actionable whatsapp icon', function (?string $phone) {
    $html = Blade::render('<x-whatsapp-contact :phone="$phone" />', compact('phone'));
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);

    expect($document->textContent)->toContain($phone ?? '');
    expect($xpath->query('//a | //*[local-name()="svg"] | //script | //img'))->toHaveCount(0);
})->with([
    'null' => [null], 'empty' => [''], 'short' => ['0812'],
    'unsafe scheme' => ['javascript:6281234567890'],
    'unsafe markup' => ['6281234567890"><img src=x onerror=alert(1)>'],
]);
