<?php

namespace App\Actions;

use App\Enums\ServiceJobStatus;
use App\Enums\ServiceStatus;
use App\Models\AuditLog;
use App\Models\ServiceJob;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\WorkshopSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApplyOilChangePreset
{
    public function apply(User $actor, ServiceOrder $order, ?string $displayedRate, ?int $previousJobId, bool $addJob, ?string $newRate = null): void
    {
        DB::transaction(function () use ($actor, $order, $displayedRate, $previousJobId, $addJob, $newRate): void {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('manage-workshop');
            $current = ServiceOrder::query()->lockForUpdate()->findOrFail($order->id);
            Gate::forUser($actor)->authorize('create', [ServiceJob::class, $current]);
            if (in_array($current->status, [ServiceStatus::Completed, ServiceStatus::ReadyForPickup, ServiceStatus::Delivered, ServiceStatus::Cancelled], true)
                || $current->receipt()->whereIn('status', ['final', 'paid'])->exists()) {
                throw ValidationException::withMessages(['status' => 'Pekerjaan terkunci karena servis sudah selesai atau bon sudah diterbitkan.']);
            }

            if ($addJob) {
                // Serialize shortcuts, ordinary job edits/cancellations and completion on the same order lock.
                $jobs = $current->jobs()->orderByDesc('id')->lockForUpdate()->get()->filter(fn (ServiceJob $job) => $job->isOilChange());
                if ($jobs->contains(fn (ServiceJob $job) => $job->status !== ServiceJobStatus::Cancelled)) {
                    return;
                }
                if ($jobs->first()?->id !== $previousJobId) {
                    throw ValidationException::withMessages(['status' => 'Pekerjaan sebelumnya berubah. Periksa daftar sebelum menambah jasa lagi.']);
                }
            }

            $setting = WorkshopSetting::query()->lockForUpdate()->findOrFail(WorkshopSetting::current()->id);
            $rate = $setting->oil_change_labor_price;
            if ($rate !== $displayedRate) {
                throw ValidationException::withMessages(['oil_rate' => 'Tarif bengkel berubah. Periksa tarif terbaru lalu coba lagi.']);
            }
            if ($newRate !== null) {
                if (! is_numeric($newRate) || ! preg_match('/\A(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?\z/', $newRate)) {
                    throw ValidationException::withMessages(['labor_price' => 'Isi tarif jasa dengan angka 0 atau lebih, maksimal dua angka desimal.']);
                }
                $rate = bcadd($newRate, '0', 2);
                if ($rate !== $displayedRate) {
                    $setting->oil_change_labor_price = $rate;
                    if (! $setting->save()) {
                        throw new \RuntimeException('Tarif jasa gagal disimpan.');
                    }
                    $audit = AuditLog::create(['actor_id' => $actor->id, 'action' => 'workshop.oil_change_rate_updated',
                        'entity_type' => WorkshopSetting::class, 'entity_id' => $setting->id,
                        'context' => ['before' => $displayedRate, 'after' => $rate]]);
                    if (! $audit->exists) {
                        throw new \RuntimeException('Audit tarif jasa gagal disimpan.');
                    }
                }
            }
            if ($addJob) {
                if ($rate === null) {
                    throw ValidationException::withMessages(['oil_rate' => 'Isi tarif jasa bengkel terlebih dahulu.']);
                }
                $job = app(SaveServiceJob::class)->save($actor, $current, [
                    'name' => 'Ganti oli', 'labor_price' => $rate, 'status' => ServiceJobStatus::Pending->value,
                    'mechanic_id' => $current->mechanic_id,
                ]);
                $job->preset_key = ServiceJob::OIL_CHANGE;
                if (! $job->save()) {
                    throw new \RuntimeException('Pintasan jasa gagal disimpan.');
                }
            }
        }, attempts: 5);
    }
}
