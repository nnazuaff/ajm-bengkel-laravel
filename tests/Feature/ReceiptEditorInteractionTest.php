<?php

use App\Livewire\ReceiptEditor;
use App\Models\Receipt;
use App\Models\User;
use Livewire\Livewire;

it('attaches payment confirmation to the actual submit action', function () {
    $receipt = Receipt::factory()->create(['status' => 'final', 'grand_total' => '100.00']);
    $page = Livewire::actingAs(User::factory()->create(['role' => 'owner']))
        ->test(ReceiptEditor::class, ['receipt' => $receipt->id]);
    $document = new DOMDocument;
    @$document->loadHTML($page->html());
    $form = null;
    foreach ($document->getElementsByTagName('form') as $candidate) {
        if ($candidate->getAttribute('wire:submit') === 'pay') {
            $form = $candidate;
        }
    }
    expect($form)->not->toBeNull();
    expect($form->getAttribute('wire:confirm'))->toContain('Catat pembayaran');
});

it('describes finalization as using current draft inputs', function () {
    $receipt = Receipt::factory()->create(['status' => 'draft']);
    Livewire::actingAs(User::factory()->create(['role' => 'owner']))
        ->test(ReceiptEditor::class, ['receipt' => $receipt->id])
        ->assertDontSee('Perubahan yang belum disimpan tidak digunakan.')
        ->assertSee('Input yang ditampilkan disimpan');
});
