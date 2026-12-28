<?php

namespace App\Livewire\DailySales;

use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public string $date = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('daily_sales:read'), 403);
        $this->date = now()->format('Y-m-d');
    }

    #[Computed]
    public function warehouses()
    {
        $query = Warehouse::query()->orderBy('name');

        if (auth()->user()->isWarehouseRestricted()) {
            $query->where('id', auth()->user()->warehouse_id);
        }

        return $query->get();
    }

    #[Computed]
    public function warehouseStats(): array
    {
        $whIds = $this->warehouses->pluck('id')->all();
        if (empty($whIds) || !$this->date) {
            return ['byWarehouse' => [], 'global' => ['muat' => 0, 'retur' => 0, 'gt' => 0]];
        }

        $rows = DB::table('daily_sale_items')
            ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
            ->whereIn('daily_sales.warehouse_id', $whIds)
            ->whereDate('daily_sales.date', $this->date)
            ->selectRaw('daily_sales.warehouse_id, COALESCE(SUM(daily_sale_items.quantity), 0) as muat, COALESCE(SUM(COALESCE(daily_sale_items.return_quantity, 0)), 0) as retur')
            ->groupBy('daily_sales.warehouse_id')
            ->get();

        $byWarehouse = [];
        $gMuat = 0.0;
        $gRetur = 0.0;

        foreach ($rows as $r) {
            $m = (float) $r->muat;
            $ret = (float) $r->retur;
            $byWarehouse[(int) $r->warehouse_id] = [
                'muat' => $m + 0,
                'retur' => $ret + 0,
                'gt' => ($m - $ret) + 0,
            ];
            $gMuat += $m;
            $gRetur += $ret;
        }

        return [
            'byWarehouse' => $byWarehouse,
            'global' => [
                'muat' => $gMuat + 0,
                'retur' => $gRetur + 0,
                'gt' => ($gMuat - $gRetur) + 0,
            ],
        ];
    }

    public function render()
    {
        return view('livewire.daily-sales.index')
            ->title('Penjualan Harian');
    }
}
