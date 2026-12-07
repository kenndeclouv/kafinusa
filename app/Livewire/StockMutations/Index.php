<?php

namespace App\Livewire\StockMutations;

use App\Models\StockOpnameConfirmation;
use App\Models\Warehouse;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public function mount()
    {
        abort_unless(
            auth()->user() && auth()->user()->can('stock_mutations:read'),
            403
        );
    }

    #[Computed]
    public function warehouses()
    {
        $query = Warehouse::query()->withCount('stocks')->orderBy('name');

        // Checker biasa hanya melihat gudangnya sendiri
        if (
            auth()->user()->hasRole('checker') &&
            !auth()->user()->hasRole('kepala_checker') &&
            !auth()->user()->hasRole('superadmin')
        ) {
            $query->where('id', auth()->user()->warehouse_id);
        }

        return $query->get();
    }

    #[Computed]
    public function todayConfirmedWarehouseIds(): array
    {
        if (!auth()->user()?->can('stock_mutations:read-global')) {
            return [];
        }

        return StockOpnameConfirmation::whereDate('date', Carbon::today()->format('Y-m-d'))
            ->distinct()
            ->pluck('warehouse_id')
            ->toArray();
    }

    public function render()
    {
        return view('livewire.stock-mutations.index');
    }
}
