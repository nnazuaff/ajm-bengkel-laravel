<?php

it('uses a short workshop message instead of photography or account instructions on auth pages', function (string $route) {
    $this->get(route($route))->assertOk()
        ->assertSee('Motor terasa beda?')
        ->assertSee('Bawa ke AJM. Kami cek dulu sebelum membahas apa yang perlu dikerjakan.')
        ->assertDontSee('images/workshop/ajm-front-960.webp')
        ->assertDontSee('Akses akun')
        ->assertDontSee('Untuk staf dan pelanggan')
        ->assertDontSee('Akun staf dibuat oleh owner.');
})->with(['login', 'register']);

use App\Models\User;

it('identifies the current guest page in both desktop and mobile navigation', function (string $name) {
    $document = new DOMDocument;
    @$document->loadHTML($this->get(route($name))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//nav//a[@aria-current="page" and @href="'.route($name).'"]'))->toHaveCount(2);
})->with(['home', 'booking.guest', 'login']);

it('provides one-click theme controls on public and authentication navigation', function (string $path) {
    $this->get($path)->assertOk()
        ->assertSee('data-theme-toggle', false)
        ->assertSee('Ganti ke tema siang')
        ->assertSee('data-theme-sun', false)
        ->assertSee('data-theme-moon', false);
})->with(['/', '/booking/guest', '/login', '/register', '/forgot-password']);

it('keeps theme controls in customer and staff navigation', function (string $role, string $path) {
    $this->actingAs(User::factory()->create(['role' => $role]))->get($path)
        ->assertOk()->assertSee('data-theme-toggle', false);
})->with([['customer', '/portal'], ['customer', '/booking'], ['customer', '/settings/profile'], ['owner', '/customers'], ['mechanic', '/services']]);

it('limits appearance settings to day and night', function () {
    $this->actingAs(User::factory()->create())->get(route('appearance.edit'))
        ->assertOk()->assertSee('Siang')->assertSee('Malam')->assertDontSee('value="system"', false);
});
