<?php

namespace App\Livewire;

use App\Actions\CompleteServiceWithReceipt;
use App\Enums\ServiceStatus;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class ServiceCompletion extends Component
{
    #[Locked]
    public int $serviceOrderId = 0;

    #[Locked]
    public string $operationId = '';

    /** @var array<string, mixed> */
    #[Locked]
    public array $review = [];

    /** @var array<string, bool> */
    #[Locked]
    public array $pendingEditors = [];

    public bool $showReview = false;

    public string $discount = '0.00';

    public string $notes = '';

    public string $diagnosis = '';

    public function boot(): void
    {
        $this->actor();
        if ($this->serviceOrderId !== 0) {
            $this->order();
        }
    }

    public function mount(int $serviceOrderId): void
    {
        $this->serviceOrderId = $serviceOrderId;
        $this->order();
        $this->operationId = (string) Str::uuid();
    }

    private function actor(): User
    {
        $actor = User::query()->find(Auth::id());
        abort_unless($actor instanceof User && $actor->role->managesWorkshop(), 403);
        Gate::forUser($actor)->authorize('manage-workshop');

        return $actor;
    }

    private function order(): ServiceOrder
    {
        $order = ServiceOrder::query()->findOrFail($this->serviceOrderId);
        Gate::forUser($this->actor())->authorize('update', $order);

        return $order;
    }

    public function openReview(): void
    {
        $order = $this->order();
        $this->resetValidation();
        if ($this->hasPendingEditors()) {
            return;
        }
        if ($this->review !== []) {
            $this->showReview = true;

            return;
        }
        try {
            $this->review = app(CompleteServiceWithReceipt::class)->preview($this->actor(), $order);
        } catch (ValidationException $exception) {
            $this->reviewErrors($exception);

            return;
        }
        $this->discount = $this->review['discount'];
        $this->notes = $this->review['notes'];
        $this->diagnosis = $this->review['diagnosis'];
        $this->showReview = true;
    }

    public function refreshReview(): void
    {
        $order = $this->order();
        $this->resetValidation();
        try {
            $this->review = app(CompleteServiceWithReceipt::class)->preview($this->actor(), $order, [
                'discount' => $this->discount, 'notes' => $this->notes, 'diagnosis' => $this->diagnosis,
            ]);
        } catch (ValidationException $exception) {
            $this->reviewErrors($exception);
        }
    }

    public function updatedDiscount(): void
    {
        $this->order();
        if ($this->review === [] || ! $this->showReview) {
            return;
        }
        $this->resetValidation('discount');
        $this->validateOnly('discount', [
            'discount' => ['required', 'string', 'regex:/\A(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?\z/'],
        ]);
        $subtotal = $this->review['subtotal'] ?? null;
        if (! is_string($subtotal) || ! is_numeric($subtotal)) {
            throw ValidationException::withMessages(['review_version' => 'Periksa ulang rincian servis sebelum mengonfirmasi.']);
        }
        $discount = $this->discount;
        if (! is_numeric($discount)) {
            throw ValidationException::withMessages(['discount' => 'Nominal diskon tidak valid.']);
        }
        if (bccomp($discount, $subtotal, 2) > 0) {
            throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
        }
        // Recalculate only the displayed snapshot. Do not silently accept changed source rows.
        $this->review['discount'] = bcadd($discount, '0', 2);
        $this->review['grand_total'] = bcsub($subtotal, $discount, 2);
    }

    public function closeReview(): void
    {
        $this->order();
        // Keep review fields on dismissal; an explicit source refresh is separate.
        $this->showReview = false;
        $this->resetValidation();
    }

    public function updatedShowReview(bool $value): void
    {
        if (! $value) {
            $this->closeReview();
        }
    }

    #[On('service-editor-state')]
    public function editorState(int $serviceOrderId, string $editor, bool $open): void
    {
        $this->order();
        if ($serviceOrderId === $this->serviceOrderId && in_array($editor, ['jobs', 'parts', 'photos', 'order'], true)) {
            $this->pendingEditors[$editor] = $open;
        }
    }

    #[On('service-work-updated')]
    public function sourceChanged(int $serviceOrderId): void
    {
        $this->order();
        if ($serviceOrderId === $this->serviceOrderId && $this->showReview) {
            $this->addError('review_version', 'Rincian berubah. Muat ulang review sebelum mengonfirmasi. Input Anda tetap tersimpan.');
        }
    }

    private function hasPendingEditors(): bool
    {
        if (in_array(true, $this->pendingEditors, true)) {
            $this->addError('review_version', 'Simpan atau tutup perubahan jasa, part, foto, dan catatan terlebih dahulu.');

            return true;
        }

        return false;
    }

    public function confirm(): void
    {
        $order = $this->order();
        $this->resetValidation();
        if ($this->hasPendingEditors()) {
            return;
        }
        if (! $this->showReview || empty($this->review['review_version'])) {
            $this->addError('review_version', 'Buka dan periksa review terlebih dahulu.');

            return;
        }
        $this->validate(['discount' => ['required', 'string', 'regex:/\A(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?\z/']]);
        $discount = $this->discount;
        $reviewDiscount = $this->review['discount'];
        if (! is_numeric($discount) || ! is_string($reviewDiscount) || ! is_numeric($reviewDiscount)) {
            $this->addError('discount', 'Nominal diskon tidak valid.');

            return;
        }
        if (bccomp($discount, $reviewDiscount, 2) !== 0) {
            $this->addError('discount', 'Tunggu total diperbarui sebelum mengonfirmasi.');

            return;
        }
        try {
            $receipt = app(CompleteServiceWithReceipt::class)->complete($this->actor(), $order, [
                'review_version' => $this->review['review_version'],
                'discount' => $this->discount,
                'notes' => $this->notes,
                'diagnosis' => $this->diagnosis,
            ], $this->operationId);
        } catch (ValidationException $exception) {
            $this->reviewErrors($exception);

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('review_version', 'Servis dan nota belum berhasil disimpan. Input tetap tersimpan; periksa lalu coba lagi.');

            return;
        }
        $this->redirectRoute('receipts.edit', ['receipt' => $receipt->id], navigate: true);
    }

    private function reviewErrors(ValidationException $exception): void
    {
        foreach ($exception->errors() as $key => $messages) {
            foreach ($messages as $message) {
                $this->addError($key, $message);
            }
        }
    }

    public function formatMoney(string $decimal): string
    {
        return Rupiah::format($decimal);
    }

    public function render(): View
    {
        $order = $this->order();
        $subtotal = '0.00';
        foreach ($order->jobs()->where('status', '!=', 'cancelled')->get() as $job) {
            $laborPrice = $job->labor_price;
            if (! is_numeric($laborPrice)) {
                throw ValidationException::withMessages(['receipt' => 'Harga jasa tidak valid.']);
            }
            $subtotal = bcadd($subtotal, $laborPrice, 2);
        }
        foreach ($order->parts()->whereNull('returned_at')->get() as $part) {
            $subtotal = bcadd($subtotal, $part->subtotal, 2);
        }
        $receipt = $order->receipt()->first();
        $canReview = in_array($order->status, [ServiceStatus::InProgress, ServiceStatus::Completed, ServiceStatus::ReadyForPickup], true)
            && ($receipt === null || $receipt->status->value === 'draft');

        return view('livewire.service-completion', compact('order', 'subtotal', 'receipt', 'canReview'));
    }
}
