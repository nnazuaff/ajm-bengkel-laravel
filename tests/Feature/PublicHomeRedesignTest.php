<?php

use App\Models\User;
use App\Models\WorkshopSetting;

it('renders a scoped dark homepage with local workshop photos and simple service copy', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee('class="ajm-home ajm-customer"', false)
        ->assertSee('Motor mulai nggak enak dipakai?')
        ->assertSee('Booking servis')->assertSee('Tune up')->assertSee('Kelistrikan')
        ->assertSee('Dudukan shockbreaker custom')
        ->assertSee('/images/workshop/ajm-front-960.webp', false)
        ->assertSee('data-home-menu', false)
        ->assertDontSee('gsap')->assertDontSee('lenis');
});

it('places the visit and booking guidance before the workshop gallery', function () {
    $document = new DOMDocument;
    @$document->loadHTML($this->get(route('home'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//section[@id="cara-booking"][following-sibling::section[@id="bengkel"]]//a[@href="'.route('booking.guest').'"]'))->toHaveCount(1);
});

it('explains booking and staff reception in an accessible homepage FAQ', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee('Yang sering ditanyakan')
        ->assertSee('Bagaimana cara booking servis?')
        ->assertSee('Booking untuk mengajukan jadwal sebelum datang.')
        ->assertSee('Kalau mau booking, perlu punya akun?')
        ->assertSee('Sudah sampai di bengkel, harus bagaimana?')
        ->assertSee('Bisa langsung datang tanpa booking?')
        ->assertSee('Apa yang harus disiapkan sebelum motor dicek?')
        ->assertSee('Setelah servis, catatannya bisa dilihat di mana?')
        ->assertSee('href="'.route('booking.guest').'"', false)
        ->assertDontSee('/check-in')
        ->assertSee('data-slot="faq"', false)
        ->assertSee('data-slot="faq-question"', false)
        ->assertSee('data-slot="faq-answer"', false);
});

it('renders closed FAQ questions that browsers can open without JavaScript', function () {
    $document = new DOMDocument;
    @$document->loadHTML($this->get(route('home'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//section[@id="faq"]//details'))->toHaveCount(6)
        ->and($xpath->query('//section[@id="faq"]//details[not(@open)]/summary[normalize-space()]'))->toHaveCount(6)
        ->and($xpath->query('//section[@id="faq"]//details/*[@data-slot="faq-answer" and not(@hidden)]'))->toHaveCount(6);
});

it('uses configured contact for working whatsapp and location links without fictional business data', function () {
    WorkshopSetting::current()->update(['phone' => '081234567890', 'address' => 'Alamat Bengkel Uji']);
    $this->get(route('home'))->assertOk()
        ->assertSee('https://wa.me/6281234567890', false)
        ->assertSee('https://www.google.com/maps?q=-6.998307%2C107.5428932', false)
        ->assertSee('Alamat Bengkel Uji')->assertSee('Chat AJM')
        ->assertDontSee('08.00')->assertDontSee('Jl. Kp. Cipongporang');
});

it('omits unconfigured whatsapp without inventing a contact or changing the supplied map pin', function () {
    WorkshopSetting::current()->update(['phone' => '', 'address' => '']);
    $this->get(route('home'))->assertOk()->assertDontSee('wa.me')
        ->assertSee('https://www.google.com/maps?q=-6.998307%2C107.5428932', false);
});

it('embeds the supplied workshop coordinates with accessible lazy loading', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee('https://www.google.com/maps?q=-6.998307%2C107.5428932&amp;z=17&amp;output=embed', false)
        ->assertSee('https://www.google.com/maps?q=-6.998307%2C107.5428932', false)
        ->assertSee('title="Peta lokasi AJM Bengkel"', false)
        ->assertSee('class="ajm-location-map"', false)
        ->assertSee('referrerpolicy="no-referrer-when-downgrade"', false)
        ->assertSee('Lihat rute');
});

it('keeps staff navigation out of customer-only checkin and sends existing customers to their booking', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']))->get(route('home'))
        ->assertOk()->assertSee(route('dashboard'))->assertDontSee('Check-in di bengkel');
    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertOk()->assertSee(route('booking.mine'))->assertDontSee('/check-in');
});
