<?php

namespace App\Livewire\Productions;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Traits\SortsReportCategories;
use Illuminate\Support\Facades\DB;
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
        abort_unless(auth()->user()->can('productions:read'), 403);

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
    public function matrix(): array
    {
        if (!$this->selected_category_id || !$this->date) {
            return ['rows' => [], 'colTotals' => [], 'grandTotal' => 0];
        }

        $rowsRaw = DB::table('production_results')
            ->join('productions', 'productions.id', '=', 'production_results.production_id')
            ->join('warehouses', 'warehouses.id', '=', 'productions.warehouse_id')
            ->where('productions.item_category_id', $this->selected_category_id)
            ->whereDate('productions.date', $this->date)
            ->selectRaw('productions.warehouse_id, warehouses.name as warehouse_name, productions.team_name, production_results.item_id, SUM(production_results.quantity) as total_qty')
            ->groupBy('productions.warehouse_id', 'warehouses.name', 'productions.team_name', 'production_results.item_id')
            ->orderBy('warehouses.name')
            ->orderBy('productions.team_name')
            ->get();

        $rows = [];
        $colTotals = [];
        $grandTotal = 0;

        foreach ($rowsRaw as $r) {
            $key = $r->warehouse_id . '_' . ($r->team_name ?: '-');
            $itemId = (int) $r->item_id;
            $qty = (float) $r->total_qty;

            if (!isset($rows[$key])) {
                $rows[$key] = [
                    'warehouse_name' => $r->warehouse_name,
                    'team_name' => $r->team_name ?: '-',
                    'items' => [],
                    'row_total' => 0,
                ];
            }

            $rows[$key]['items'][$itemId] = $qty;
            $rows[$key]['row_total'] += $qty;
            $colTotals[$itemId] = ($colTotals[$itemId] ?? 0) + $qty;
            $grandTotal += $qty;
        }

        return [
            'rows' => array_values($rows),
            'colTotals' => $colTotals,
            'grandTotal' => $grandTotal,
        ];
    }

    #[Computed]
    public function balanceMatrix(): array
    {
        if (!$this->selected_category_id || !$this->date) {
            return ['days' => 30, 'month_label' => '', 'rows' => [], 'total_bj' => 0, 'total_bb' => 0, 'total_diff' => 0];
        }

        $dt = \Carbon\Carbon::parse($this->date)->startOfMonth();
        $daysInMonth = $dt->daysInMonth;
        $startDate = $dt->format('Y-m-d');
        $endDate = $dt->copy()->endOfMonth()->format('Y-m-d');
        $monthLabel = $dt->translatedFormat('F Y');
        $catId = (int) $this->selected_category_id;
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("prod_global_balance_{$dt->format('Y-m')}_{$catId}_v{$v}", function () use ($startDate, $endDate, $daysInMonth, $monthLabel, $catId) {
            $productions = DB::table('productions')
                ->leftJoin('warehouses', 'warehouses.id', '=', 'productions.warehouse_id')
                ->leftJoin('items as raw_items', 'raw_items.id', '=', 'productions.raw_item_id')
                ->leftJoin('item_categories as raw_cats', 'raw_cats.id', '=', 'raw_items.item_category_id')
                ->where('productions.item_category_id', $catId)
                ->whereBetween('productions.date', [$startDate, $endDate])
                ->selectRaw("productions.id, DAY(productions.date) as day_num, COALESCE(warehouses.name, '-') as warehouse_name, raw_cats.name as raw_cat_name, raw_items.name as raw_item_name, COALESCE(productions.raw_quantity * raw_items.weight / 1000, 0) as bb_kg")
                ->get();

            $bjByDay = [];
            $bbByDay = [];
            $rawTotalsByDay = [];
            $warehousesByDay = [];

            if ($productions->isNotEmpty()) {
                $prodIds = $productions->pluck('id')->all();

                $resRows = DB::table('production_results')
                    ->join('items', 'items.id', '=', 'production_results.item_id')
                    ->whereIn('production_results.production_id', $prodIds)
                    ->selectRaw('production_results.production_id, COALESCE(SUM(production_results.quantity * items.weight / 1000), 0) as bj_kg')
                    ->groupBy('production_results.production_id')
                    ->pluck('bj_kg', 'production_id');

                $multiRawRows = DB::table('production_raw_materials')
                    ->join('items as ri', 'ri.id', '=', 'production_raw_materials.raw_item_id')
                    ->leftJoin('item_categories as rc', 'rc.id', '=', 'ri.item_category_id')
                    ->whereIn('production_raw_materials.production_id', $prodIds)
                    ->selectRaw('production_raw_materials.production_id, rc.name as raw_cat_name, ri.name as raw_item_name, COALESCE(production_raw_materials.raw_quantity * ri.weight / 1000, 0) as bb_kg')
                    ->get()
                    ->groupBy('production_id');

                foreach ($productions as $p) {
                    $d = (int) $p->day_num;
                    $bjVal = (float) ($resRows[$p->id] ?? 0);
                    $whName = (string) ($p->warehouse_name ?? '-');
                    $childRaws = $multiRawRows->get($p->id);

                    $bjByDay[$d] = ($bjByDay[$d] ?? 0) + $bjVal;

                    if ($childRaws && $childRaws->isNotEmpty()) {
                        $prodBbTotal = 0.0;
                        foreach ($childRaws as $cr) {
                            $cBb = (float) $cr->bb_kg;
                            $prodBbTotal += $cBb;
                            if ($cBb > 0 && $cr->raw_item_name) {
                                $label = trim(($cr->raw_cat_name ? $cr->raw_cat_name . ' ' : '') . $cr->raw_item_name);
                                $key = $label . '||' . $whName;
                                if (!isset($rawTotalsByDay[$d][$key])) {
                                    $rawTotalsByDay[$d][$key] = ['name' => $label, 'warehouse' => $whName, 'kg' => 0.0];
                                }
                                $rawTotalsByDay[$d][$key]['kg'] += $cBb;
                            }
                        }
                        $bbByDay[$d] = ($bbByDay[$d] ?? 0) + $prodBbTotal;
                        if (($prodBbTotal > 0 || $bjVal > 0) && $whName !== '-' && !in_array($whName, $warehousesByDay[$d] ?? [], true)) {
                            $warehousesByDay[$d][] = $whName;
                        }
                    } else {
                        $bbVal = (float) $p->bb_kg;
                        $bbByDay[$d] = ($bbByDay[$d] ?? 0) + $bbVal;

                        if ($bbVal > 0 || $bjVal > 0) {
                            if ($whName !== '-' && !in_array($whName, $warehousesByDay[$d] ?? [], true)) {
                                $warehousesByDay[$d][] = $whName;
                            }
                            if ($p->raw_item_name) {
                                $label = trim(($p->raw_cat_name ? $p->raw_cat_name . ' ' : '') . $p->raw_item_name);
                                $key = $label . '||' . $whName;
                                if (!isset($rawTotalsByDay[$d][$key])) {
                                    $rawTotalsByDay[$d][$key] = ['name' => $label, 'warehouse' => $whName, 'kg' => 0.0];
                                }
                                $rawTotalsByDay[$d][$key]['kg'] += $bbVal;
                            }
                        }
                    }
                }
            }

            $rows = [];
            $totBj = 0.0;
            $totBb = 0.0;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $bj = round((float) ($bjByDay[$d] ?? 0), 2);
                $bb = round((float) ($bbByDay[$d] ?? 0), 2);
                $diff = round($bj - $bb, 2);
                $rawList = [];
                foreach (($rawTotalsByDay[$d] ?? []) as $entry) {
                    $rawList[] = [
                        'name' => $entry['name'],
                        'warehouse' => $entry['warehouse'],
                        'kg' => round((float) $entry['kg'], 2),
                    ];
                }
                $rows[$d] = [
                    'raw_list' => $rawList,
                    'warehouses' => $warehousesByDay[$d] ?? [],
                    'bj' => $bj,
                    'bb' => $bb,
                    'diff' => $diff,
                    'has_data' => ($bj > 0 || $bb > 0),
                ];
                $totBj += $bj;
                $totBb += $bb;
            }

            return [
                'days' => $daysInMonth,
                'month_label' => $monthLabel,
                'rows' => $rows,
                'total_bj' => round($totBj, 2),
                'total_bb' => round($totBb, 2),
                'total_diff' => round($totBj - $totBb, 2),
            ];
        });
    }

    public function render()
    {
        return view('livewire.productions.global-recap')
            ->title('Produksi Harian Global');
    }
}
