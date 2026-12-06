<?php

use App\Models\ServiceOrder;
use App\Models\User;

it('groups completed and legacy ready vehicles in one pickup count without changing history', function () {
    $done = ServiceOrder::factory()->create(['status' => 'completed']);
    $legacy = ServiceOrder::factory()->create(['status' => 'ready_for_pickup']);
    ServiceOrder::factory()->create(['status' => 'delivered']);
    $expected = ServiceOrder::whereIn('status', ['completed', 'ready_for_pickup'])->count();

    $response = $this->actingAs(User::factory()->create(['role' => 'owner']))->get('/dashboard')->assertOk()
        ->assertViewHas('metrics', fn (array $metrics) => ($metrics['uncollected'] ?? -1) === $expected);
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//div[contains(@class,"workshop-panel")]/p[normalize-space()="Siap diambil"]')->length)->toBe(0)
        ->and($done->fresh()->status->value)->toBe('completed')
        ->and($legacy->fresh()->status->value)->toBe('ready_for_pickup');
});

it('does not present self assignment as a missing task on the solo owner dashboard', function () {
    ServiceOrder::factory()->create(['status' => 'waiting', 'mechanic_id' => null]);
    $response = $this->actingAs(User::factory()->create(['role' => 'owner']))->get('/dashboard')->assertOk()
        ->assertDontSee('Belum ditugaskan');
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//th[normalize-space()="Mekanik"]')->length)->toBe(0);
});
