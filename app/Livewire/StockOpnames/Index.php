<?php

namespace App\Livewire\StockOpnames;

use App\Models\Warehouse;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public function mount(): void
    {
        Gate::authorize('stock_mutations:read');
    }

    #[Computed]
    public function warehouses()
    {
        $query = Warehouse::query()->orderBy('name');
        $user = auth()->user();
        if ($user->hasRole('checker') && !$user->hasRole('kepala_checker') && !$user->hasRole('superadmin') && $user->warehouse_id) {
            $query->where('id', $user->warehouse_id);
        }
        return $query->get();
    }

    public function render()
    {
        return view('livewire.stock-opnames.index')->title('Stok Gudang');
    }
}
