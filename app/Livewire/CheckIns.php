<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

// Keep the legacy component name to reject signed snapshots, not to revive the retired workflow.
class CheckIns extends Component
{
    public function boot(): void
    {
        abort(410, 'Check-in sudah tidak tersedia. Temui petugas untuk penerimaan motor.');
    }

    public function generateCode(): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function disableCode(): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function openIntake(int $id): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function cancel(int $id): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function render(): View
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }
}
