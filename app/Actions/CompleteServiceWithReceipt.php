<?php

namespace App\Actions;

use App\Enums\ReceiptStatus;
use App\Enums\ServiceJobStatus;
use App\Enums\ServiceStatus;
use App\Models\AuditLog;
use App\Models\Receipt;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CompleteServiceWithReceipt
{
    private const MONEY = '/\A(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?\z/';

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function preview(User $actor, ServiceOrder $order, array $input = []): array
    {
        $actor = $this->actor($actor);
        $current = ServiceOrder::findOrFail($order->id);
        $this->authorize($actor, $current);

        return $this->review($current, Receipt::where('service_order_id', $current->id)->first(), $this->input($input));
    }

    /** @param array<string, mixed> $review */
    public function complete(User $actor, ServiceOrder $order, array $review, string $operationId): Receipt
    {
        $input = $this->input($review);
        Validator::make(['operation_id' => $operationId, 'review_version' => $review['review_version'] ?? null], [
            'operation_id' => ['required', 'uuid'], 'review_version' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ])->validate();

        $payload = [...$input, 'review_version' => $review['review_version']];
        ksort($payload);
        $requestHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $order, $input, $operationId, $requestHash, $review): Receipt {
            $actor = $this->actor($actor);
            $current = ServiceOrder::query()->lockForUpdate()->findOrFail($order->id);
            $this->authorize($actor, $current);
            $receipt = Receipt::where('service_order_id', $current->id)->lockForUpdate()->first();
            $marker = AuditLog::where('action', 'service.completed_with_receipt')
                ->where('entity_type', ServiceOrder::class)->where('entity_id', $current->id)
                ->where('context->operation_id', $operationId)->lockForUpdate()->first();
            if ($marker) {
                $context = $marker->getAttribute('context');
                if (! is_array($context) || ! is_string($context['request_hash'] ?? null)
                    || $marker->actor_id !== $actor->id || ! hash_equals($context['request_hash'], $requestHash)
                    || ! $receipt || $receipt->id !== ($context['receipt_id'] ?? null)
                    || ! in_array($receipt->status, [ReceiptStatus::Final, ReceiptStatus::Paid], true)) {
                    throw ValidationException::withMessages(['receipt' => 'Konfirmasi ini telah digunakan dengan data berbeda atau bon tidak lagi berlaku.']);
                }

                return $receipt;
            }
            $state = $this->review($current, $receipt, $input, lock: true);
            if (! hash_equals($state['review_version'], $review['review_version'])) {
                throw ValidationException::withMessages(['review_version' => 'Rincian servis berubah. Periksa ulang rincian sebelum konfirmasi; input Anda tetap tersedia.']);
            }
            if (! $state['can_complete']) {
                throw ValidationException::withMessages(['receipt' => 'Mulai atau lanjutkan servis terlebih dahulu; bon final tidak dapat diterbitkan ulang.']);
            }
            if (blank($state['diagnosis'])) {
                throw ValidationException::withMessages(['diagnosis' => 'Catat diagnosis sebelum menyelesaikan servis.']);
            }
            foreach ($current->jobs()->whereIn('status', ['pending', 'in_progress'])->orderBy('id')->lockForUpdate()->get() as $job) {
                app(SaveServiceJob::class)->completeForReceipt($actor, $current, $job);
            }
            app(UpdateServiceOrder::class)->update($actor, $current, [
                'status' => $current->status === ServiceStatus::InProgress ? ServiceStatus::Completed->value : $current->status->value,
                'diagnosis' => $state['diagnosis'],
            ]);
            $finance = app(ManageReceipt::class);
            $fields = ['discount' => $state['discount'], 'notes' => $state['notes']];
            $receipt = $receipt ? $finance->saveDraft($actor, $receipt, $fields) : $finance->create($actor, [...$fields, 'service_order_id' => $current->id]);

            $receipt = $finance->finalize($actor, $receipt);
            $marker = AuditLog::create(['actor_id' => $actor->id, 'action' => 'service.completed_with_receipt',
                'entity_type' => ServiceOrder::class, 'entity_id' => $current->id,
                'context' => ['operation_id' => $operationId, 'request_hash' => $requestHash, 'receipt_id' => $receipt->id]]);
            if (! $marker->exists) {
                throw new \RuntimeException('Bukti konfirmasi servis gagal disimpan.');
            }

            return $receipt;
        }, attempts: 5);
    }

    private function actor(User $actor): User
    {
        return User::findOrFail($actor->id);
    }

    private function authorize(User $actor, ServiceOrder $order): void
    {
        Gate::forUser($actor)->authorize('update', $order);
        Gate::forUser($actor)->authorize('create', Receipt::class);
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function input(array $input): array
    {
        return Validator::make($input, [
            'discount' => ['sometimes', 'required', 'string', 'regex:'.self::MONEY],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'diagnosis' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => ['prohibited'], 'subtotal' => ['prohibited'], 'grand_total' => ['prohibited'],
            'jobs' => ['prohibited'], 'parts' => ['prohibited'], 'custom' => ['prohibited'], 'items' => ['prohibited'],
            'service_order_id' => ['prohibited'], 'customer_id' => ['prohibited'], 'receipt_id' => ['prohibited'],
        ])->validate();
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function review(ServiceOrder $order, ?Receipt $receipt, array $input, bool $lock = false): array
    {
        $jobs = $order->jobs()->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $parts = $order->parts()->whereNull('returned_at')->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $custom = $receipt?->items()->where('type', 'custom')->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $subtotal = '0.00';
        foreach ($jobs as $job) {
            if ($job->status !== ServiceJobStatus::Cancelled) {
                $subtotal = bcadd($subtotal, $this->money($job->labor_price), 2);
            }
        }
        foreach ($parts as $part) {
            $subtotal = bcadd($subtotal, bcmul($this->money($part->unit_price), (string) $part->quantity, 2), 2);
        }
        foreach ($custom ?? [] as $line) {
            $subtotal = bcadd($subtotal, bcmul($this->money($line->unit_price), (string) $line->quantity, 2), 2);
        }
        if (bccomp($subtotal, '999999999999.99', 2) > 0) {
            throw ValidationException::withMessages(['items' => 'Total bon melebihi batas nilai.']);
        }
        $discount = $input['discount'] ?? ($receipt ? $receipt->discount : '0.00');
        if (bccomp($discount, $subtotal, 2) > 0) {
            throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
        }
        $source = [$order->getAttributes(), $jobs->toArray(), $parts->toArray(), $receipt?->getAttributes(), $custom?->toArray()];

        return [
            'review_version' => hash('sha256', json_encode($source, JSON_THROW_ON_ERROR)),
            'jobs' => $jobs->map(fn ($job) => ['id' => $job->id, 'name' => $job->name, 'labor_price' => $job->labor_price, 'status' => $job->status->value])->all(),
            'parts' => $parts->map(fn ($part) => ['id' => $part->id, 'description' => $part->description, 'quantity' => $part->quantity, 'unit_price' => $part->unit_price, 'subtotal' => bcmul($part->unit_price, (string) $part->quantity, 2)])->all(),
            'custom' => $custom?->map(fn ($line) => ['id' => $line->id, 'description' => $line->description, 'quantity' => $line->quantity, 'unit_price' => $line->unit_price, 'subtotal' => bcmul($line->unit_price, (string) $line->quantity, 2)])->all() ?? [],
            'subtotal' => $subtotal, 'discount' => bcadd($discount, '0', 2), 'grand_total' => bcsub($subtotal, $discount, 2),
            'notes' => array_key_exists('notes', $input) ? ($input['notes'] ?? '') : ($receipt ? ($receipt->notes ?? '') : ''),
            'diagnosis' => array_key_exists('diagnosis', $input) ? ($input['diagnosis'] ?? '') : ($order->diagnosis ?? ''),
            'receipt_id' => $receipt?->id, 'receipt_status' => $receipt?->status->value,
            'can_complete' => in_array($order->status, [ServiceStatus::InProgress, ServiceStatus::Completed, ServiceStatus::ReadyForPickup], true)
                && ($receipt === null || $receipt->status === ReceiptStatus::Draft),
        ];
    }

    /** @return numeric-string */
    private function money(string $value): string
    {
        if (! is_numeric($value) || ! preg_match(self::MONEY, $value)) {
            throw ValidationException::withMessages(['items' => 'Harga rincian servis tidak valid. Perbaiki rincian sebelum konfirmasi.']);
        }

        return $value;
    }
}
