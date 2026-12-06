<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

// Keep the legacy component name to reject signed snapshots, not to revive the retired workflow.
class PublicCheckIn extends Component
{
    public function boot(): void
    {
        abort(410, 'Check-in sudah tidak tersedia. Temui petugas untuk penerimaan motor.');
    }

    public function submit(): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function refreshStatus(): void
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }

    public function render(): View
    {
        abort(410, 'Check-in sudah tidak tersedia.');
    }
}
