<?php

namespace App\Actions;

use App\Models\CheckIn;
use App\Models\User;

class SubmitCheckIn
{
    /** @param array<string,mixed> $input */
    public function submit(array $input, ?string $browserToken = null, ?User $actor = null): CheckIn
    {
        // Permanent retirement, including trusted internal/stale callers. Historical rows are read-only.
        abort(410, 'Check-in mandiri sudah tidak tersedia. Temui petugas untuk penerimaan motor.');
    }
}
