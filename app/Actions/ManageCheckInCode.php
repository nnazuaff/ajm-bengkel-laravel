<?php

namespace App\Actions;

use App\Models\CheckInCode;
use App\Models\User;

class ManageCheckInCode
{
    public function generate(User $actor): CheckInCode
    {
        abort(410, 'Kode check-in sudah tidak tersedia.');
    }

    public function disable(User $actor): CheckInCode
    {
        abort(410, 'Kode check-in sudah tidak tersedia.');
    }
}
