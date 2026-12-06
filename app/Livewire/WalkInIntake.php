<?php

namespace App\Livewire;

use App\Actions\ReceiveWalkIn;
use App\Enums\Role;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\WorkshopInput;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class WalkInIntake extends Component
{
    use AuthorizesRequests;

    public bool $showIntake = false;

    public bool $newVehicle = false;

    public string $intakeSearch = '';

    #[Locked]
    public ?int $selectedVehicleId = null;

    /** @var array<string, mixed> */
    public array $intake = [
        'current_mileage' => '',
        'complaint' => '',
        'notes' => '',
        'mechanic_id' => '',
        'customer' => ['name' => '', 'phone' => '', 'email' => '', 'address' => '', 'notes' => ''],
        'vehicle' => ['license_plate' => '', 'brand' => '', 'model' => '', 'year' => '', 'color' => ''],
    ];

    public function boot(): void
    {
        $this->authorize('create', ServiceOrder::class);
    }

    public function mount(): void
    {
        $this->authorize('create', ServiceOrder::class);
    }

    public function updatedShowIntake(bool $visible): void
    {
        $this->authorize('create', ServiceOrder::class);
        if (! $visible) {
            $this->closeIntake();
        }
    }

    #[On('open-walk-in-intake')]
    public function openIntake(): void
    {
        $this->authorize('create', ServiceOrder::class);
        $this->reset('intake', 'intakeSearch', 'selectedVehicleId', 'newVehicle');
        $this->resetValidation();
        $this->showIntake = true;
    }

    public function closeIntake(): void
    {
        $this->authorize('create', ServiceOrder::class);
        $this->reset('intake', 'intakeSearch', 'selectedVehicleId', 'showIntake', 'newVehicle');
        $this->resetValidation();
    }

    public function selectVehicle(int $id): void
    {
        $this->authorize('create', ServiceOrder::class);
        $vehicle = Vehicle::query()->whereHas('customer', fn (Builder $query) => $query->whereNull('deleted_at'))->findOrFail($id);
        $this->selectedVehicleId = $vehicle->id;
        $this->newVehicle = false;
        $this->intake['current_mileage'] = $vehicle->latest_mileage;
        $this->resetValidation();
    }

    public function useNewVehicle(bool $fromSearch = false): void
    {
        $this->authorize('create', ServiceOrder::class);
        if ($fromSearch || ($this->selectedVehicleId === null && blank($this->intake['vehicle']['license_plate'] ?? null))) {
            $this->intake['vehicle']['license_plate'] = $this->searchedPlate() ?? '';
        }
        $this->selectedVehicleId = null;
        $this->newVehicle = true;
        $this->intake['current_mileage'] = '';
        $this->resetValidation();
    }

    private function searchedPlate(): ?string
    {
        $plate = WorkshopInput::plate($this->intakeSearch);

        return preg_match('/\A[A-Z]{1,2}[0-9]{1,4}[A-Z]{0,3}\z/', $plate) ? $plate : null;
    }

    public function useExistingVehicle(): void
    {
        $this->authorize('create', ServiceOrder::class);
        $this->selectedVehicleId = null;
        $this->newVehicle = false;
        $this->resetValidation();
    }

    public function receiveWalkIn(): void
    {
        $this->authorize('create', ServiceOrder::class);
        /** @var User $actor */
        $actor = Auth::user();
        $this->resetValidation();
        if (! $this->newVehicle && $this->selectedVehicleId === null) {
            $this->addError('intake.vehicle_id', 'Pilih motor terdaftar atau gunakan motor baru.');
            $this->dispatch('walk-in-invalid');

            return;
        }

        try {
            $order = app(ReceiveWalkIn::class)->receive($actor, [
                ...($this->newVehicle ? ['customer' => $this->intake['customer'] ?? null, 'vehicle' => $this->intake['vehicle'] ?? null] : []),
                'vehicle_id' => $this->selectedVehicleId,
                'current_mileage' => $this->intake['current_mileage'] ?? '',
                'complaint' => $this->intake['complaint'] ?? '',
                'notes' => $this->intake['notes'] ?? null,
                'mechanic_id' => ($this->intake['mechanic_id'] ?? '') === '' ? null : $this->intake['mechanic_id'],
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                $this->addError('intake.'.$key, $messages[0]);
            }
            if (isset($exception->errors()['vehicle_id'])) {
                $this->selectedVehicleId = null;
            }
            $this->dispatch('walk-in-invalid');

            return;
        }

        $this->closeIntake();
        session()->flash('status', 'Servis '.$order->service_number.' berhasil diterima.');
        $this->dispatch('walk-in-received');
        $this->redirectRoute('services.detail', ['serviceOrder' => $order->id], navigate: true);
    }

    public function render(): View
    {
        $this->authorize('create', ServiceOrder::class);
        $matches = collect();
        $term = Str::squish(Str::substr($this->intakeSearch, 0, 120));
        $vehicles = Vehicle::query()->with('customer')->whereHas('customer', fn (Builder $query) => $query->whereNull('deleted_at'));
        $selectedVehicle = $this->showIntake && $this->selectedVehicleId !== null ? (clone $vehicles)->find($this->selectedVehicleId) : null;
        $searching = $this->showIntake && ! $this->newVehicle && Str::length($term) >= 2 && $selectedVehicle === null;
        if ($searching) {
            $matches = $vehicles->where(fn (Builder $query) => $query
                ->whereRaw("license_plate LIKE ? ESCAPE '!'", [WorkshopInput::like(WorkshopInput::plate($term))])
                ->orWhereHas('customer', fn (Builder $query) => $query->whereRaw("phone LIKE ? ESCAPE '!'", [WorkshopInput::like(WorkshopInput::phone($term))])))
                ->orderBy('license_plate')->limit(11)->get();
        }

        return view('livewire.walk-in-intake', [
            'mechanics' => $this->showIntake ? User::query()->where('role', Role::Mechanic)->orderBy('name')->get(['id', 'name']) : collect(),
            'vehicleMatches' => $matches->take(10),
            'refineIntakeSearch' => $matches->count() > 10,
            'searchEmpty' => $searching && $matches->isEmpty(),
            'searchedPlate' => $this->searchedPlate(),
            'selectedVehicle' => $selectedVehicle,
        ]);
    }
}
