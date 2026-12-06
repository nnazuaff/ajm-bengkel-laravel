<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

// Keep the legacy component name to reject signed snapshots, not to revive the retired workflow.
class CheckInIntake extends Component
{
    public function boot(): void
    {
        abort(410, 'Check-in sudah tidak tersedia. Temui petugas untuk penerimaan motor.');
    }

    public function openForm(int $id): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function submit(): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function closeForm(): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function render(): View
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }
}
