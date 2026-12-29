<?php

namespace App\Livewire\StockOpnames;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Warehouse;
use App\Traits\SortsReportCategories;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class GlobalRecap extends Component
{
    use SortsReportCategories;

    #[Url]
    public string $date = '';

    #[Url]
    public $selected_category_id = null;

    public function mount(): void
    {
        Gate::authorize('stock_mutations:read');

        if (empty($this->date)) {
            $this->date = now()->format('Y-m-d');
        }
        if (!$this->selected_category_id) {
            $this->selected_category_id = ItemCategory::where('name', 'TNE')->value('id')
                ?? ItemCategory::where('name', '!=', 'Bahan Baku Petis')->orderBy('name')->value('id');
        }
    }

    #[Computed]
    public function categories(): array
    {
        return ItemCategory::where('name', '!=', 'Bahan Baku Petis')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    #[Computed]
    public function items()
    {
        if (!$this->selected_category_id) {
            return collect();
        }
        $cat = ItemCategory::find($this->selected_category_id);
        $items = Item::where('item_category_id', $this->selected_category_id)->get();
        return $cat ? $this->sortItems($items, $cat->name) : $items;
    }

    #[Computed]
    public function warehouses()
    {
        $query = Warehouse::query()->orderBy('name');
        $user = auth()->user();
        if ($user && $user->isWarehouseRestricted()) {
            $query->where('id', $user->warehouse_id);
        }
        return $query->get();
    }

    #[Computed]
    public function matrix(): array
    {
        if (!$this->selected_category_id || empty($this->date)) {
            return ['rows' => [], 'colTotals' => [], 'grandTotal' => 0, 'reportedCount' => 0];
        }

        $catId = (int) $this->selected_category_id;
        $date = $this->date;
        $user = auth()->user();
        $restrictedWhId = ($user && $user->isWarehouseRestricted()) ? (int) $user->warehouse_id : 0;
        $v = Cache::get('dashboard_cache_version', 1);

        return Cache::rememberForever("opname_global_daily_{$date}_{$catId}_{$restrictedWhId}_v{$v}", function () use ($date, $catId, $restrictedWhId) {
            $whQuery = Warehouse::query()->orderBy('name');
            if ($restrictedWhId > 0) {
                $whQuery->where('id', $restrictedWhId);
            }
            $warehouses = $whQuery->get();

            $records = DB::table('stock_opnames')
                ->join('items', 'items.id', '=', 'stock_opnames.item_id')
                ->where('items.item_category_id', $catId)
                ->whereDate('stock_opnames.date', $date)
                ->when($restrictedWhId > 0, fn ($q) => $q->where('stock_opnames.warehouse_id', $restrictedWhId))
                ->selectRaw('stock_opnames.warehouse_id, stock_opnames.item_id, stock_opnames.actual_stock, stock_opnames.system_stock, stock_opnames.difference')
                ->get();

            $map = [];
            foreach ($records as $r) {
                $map[(int) $r->warehouse_id][(int) $r->item_id] = [
                    'actual' => (float) $r->actual_stock,
                    'system' => (float) $r->system_stock,
                    'diff' => (float) $r->difference,
                ];
            }

            $rows = [];
            $colTotals = [];
            $grandTotal = 0.0;
            $reportedCount = 0;

            foreach ($warehouses as $wh) {
                $whData = $map[(int) $wh->id] ?? [];
                $rowTotal = 0.0;
                $itemsMap = [];

                foreach ($whData as $itemId => $entry) {
                    $itemsMap[$itemId] = $entry;
                    $rowTotal += $entry['actual'];
                    $colTotals[$itemId] = ($colTotals[$itemId] ?? 0.0) + $entry['actual'];
                }

                $hasData = !empty($whData);
                if ($hasData) {
                    $reportedCount++;
                }

                $rows[] = [
                    'warehouse_id' => $wh->id,
                    'warehouse_name' => $wh->name,
                    'items' => $itemsMap,
                    'row_total' => $rowTotal,
                    'has_data' => $hasData,
                ];
                $grandTotal += $rowTotal;
            }

            return [
                'rows' => $rows,
                'colTotals' => $colTotals,
                'grandTotal' => $grandTotal,
                'reportedCount' => $reportedCount,
            ];
        });
    }

    #[Computed]
    public function latestMatrix(): array
    {
        if (!$this->selected_category_id || empty($this->date)) {
            return ['rows' => [], 'colTotals' => [], 'grandTotal' => 0, 'month_label' => ''];
        }

        $catId = (int) $this->selected_category_id;
        $endDate = $this->date;
        $dt = Carbon::parse($endDate);
        $startDate = $dt->copy()->startOfMonth()->format('Y-m-d');
        $monthLabel = $dt->translatedFormat('F Y');
        $user = auth()->user();
        $restrictedWhId = ($user && $user->isWarehouseRestricted()) ? (int) $user->warehouse_id : 0;
        $v = Cache::get('dashboard_cache_version', 1);

        return Cache::rememberForever("opname_global_latest_{$startDate}_{$endDate}_{$catId}_{$restrictedWhId}_v{$v}", function () use ($startDate, $endDate, $catId, $restrictedWhId, $monthLabel) {
            $whQuery = Warehouse::query()->orderBy('name');
            if ($restrictedWhId > 0) {
                $whQuery->where('id', $restrictedWhId);
            }
            $warehouses = $whQuery->get();

            $records = DB::table('stock_opnames')
                ->join('items', 'items.id', '=', 'stock_opnames.item_id')
                ->where('items.item_category_id', $catId)
                ->whereBetween('stock_opnames.date', [$startDate, $endDate])
                ->when($restrictedWhId > 0, fn ($q) => $q->where('stock_opnames.warehouse_id', $restrictedWhId))
                ->orderBy('stock_opnames.date')
                ->selectRaw('stock_opnames.warehouse_id, stock_opnames.item_id, stock_opnames.date, stock_opnames.actual_stock, stock_opnames.difference')
                ->get();

            $latest = [];
            $lastDateByWh = [];
            foreach ($records as $r) {
                $whId = (int) $r->warehouse_id;
                $itemId = (int) $r->item_id;
                $latest[$whId][$itemId] = [
                    'actual' => (float) $r->actual_stock,
                    'date' => $r->date,
                    'day' => (int) Carbon::parse($r->date)->format('j'),
                    'diff' => (float) $r->difference,
                ];
                $lastDateByWh[$whId] = $r->date;
            }

            $rows = [];
            $colTotals = [];
            $grandTotal = 0.0;

            foreach ($warehouses as $wh) {
                $whId = (int) $wh->id;
                $whData = $latest[$whId] ?? [];
                $rowTotal = 0.0;
                foreach ($whData as $itemId => $entry) {
                    $rowTotal += $entry['actual'];
                    $colTotals[$itemId] = ($colTotals[$itemId] ?? 0.0) + $entry['actual'];
                }

                $rows[] = [
                    'warehouse_id' => $wh->id,
                    'warehouse_name' => $wh->name,
                    'last_date_label' => isset($lastDateByWh[$whId]) ? Carbon::parse($lastDateByWh[$whId])->translatedFormat('d M') : null,
                    'items' => $whData,
                    'row_total' => $rowTotal,
                    'has_data' => !empty($whData),
                ];
                $grandTotal += $rowTotal;
            }

            return [
                'rows' => $rows,
                'colTotals' => $colTotals,
                'grandTotal' => $grandTotal,
                'month_label' => $monthLabel,
            ];
        });
    }

    public function render()
    {
        return view('livewire.stock-opnames.global-recap')
            ->title('Rekap Stok Gudang Global');
    }
}
