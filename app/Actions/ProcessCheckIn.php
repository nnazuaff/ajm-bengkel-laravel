<?php

namespace App\Actions;

use App\Models\CheckIn;
use App\Models\ServiceOrder;
use App\Models\User;

class ProcessCheckIn
{
    /** @param array<string,mixed> $input */
    public function process(User $actor, CheckIn $checkIn, array $input): ServiceOrder
    {
        abort(410, 'Penerimaan check-in sudah tidak tersedia. Gunakan penerimaan motor atau booking.');
    }

    public function cancel(User $actor, CheckIn $checkIn): void
    {
        // Do not silently cancel historical waiting/processing records during retirement.
        abort(410, 'Check-in sudah tidak tersedia. Catatan lama tetap disimpan.');
    }
}
