<?php

namespace App\Livewire\Reports;

use App\Models\ItemCategory;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Rekap Min Plus Produksi')]
class ProductionBalance extends Component
{
    public string $month = '';
    public string $warehouseId = 'all';

    public function mount(): void
    {
        Gate::authorize('reports:daily-production');
        $this->month = now()->format('Y-m');
    }

    #[Computed]
    public function availableMonths(): array
    {
        $months = [];
        $now = now()->startOfMonth();
        for ($i = 1; $i >= -12; $i--) {
            $m = $now->copy()->addMonths($i);
            $months[$m->format('Y-m')] = $m->translatedFormat('F Y');
        }
        return $months;
    }

    #[Computed]
    public function warehouses(): array
    {
        return ['all' => 'Semua Gudang'] + Warehouse::orderBy('name')->pluck('name', 'id')->all();
    }

    #[Computed]
    public function matrix(): array
    {
        $date = Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
        $daysInMonth = $date->daysInMonth;
        $startDate = $date->format('Y-m-d');
        $endDate = $date->copy()->endOfMonth()->format('Y-m-d');
        $wKey = $this->warehouseId ?: 'all';
        $v = Cache::get('dashboard_cache_version', 1);

        return Cache::rememberForever("report_prod_balance_{$this->month}_{$wKey}_v{$v}", function () use ($startDate, $endDate, $daysInMonth, $wKey) {
            $prodQuery = DB::table('productions')
                ->leftJoin('items as raw_items', 'raw_items.id', '=', 'productions.raw_item_id')
                ->whereBetween('productions.date', [$startDate, $endDate]);

            if ($wKey !== 'all') {
                $prodQuery->where('productions.warehouse_id', (int) $wKey);
            }

            $productions = $prodQuery
                ->selectRaw('productions.id, DAY(productions.date) as day_num, COALESCE(productions.raw_quantity * raw_items.weight / 1000, 0) as bb_kg')
                ->get();

            $categories = [];
            $bj = [];
            $bb = [];
            $diff = [];
            $totalsBj = [];
            $totalsBb = [];
            $totalsDiff = [];

            if ($productions->isNotEmpty()) {
                $prodIds = $productions->pluck('id')->all();

                $resultRows = DB::table('production_results')
                    ->join('items', 'items.id', '=', 'production_results.item_id')
                    ->leftJoin('item_categories', 'item_categories.id', '=', 'items.item_category_id')
                    ->whereIn('production_results.production_id', $prodIds)
                    ->selectRaw('production_results.production_id, item_categories.id as cat_id, item_categories.name as cat_name, COALESCE(SUM(production_results.quantity * items.weight / 1000), 0) as bj_kg')
                    ->groupBy('production_results.production_id', 'item_categories.id', 'item_categories.name')
                    ->get()
                    ->groupBy('production_id');

                $catMap = [];

                foreach ($productions as $p) {
                    $day = (int) $p->day_num;
                    $resList = $resultRows->get($p->id);
                    if (!$resList || $resList->isEmpty()) {
                        continue;
                    }
                    $cat = $resList->first();
                    $catId = (int) ($cat->cat_id ?? 0);
                    $catName = $cat->cat_name ?? '-';
                    $bjKg = (float) $resList->sum('bj_kg');
                    $bbKg = (float) $p->bb_kg;

                    $catMap[$catId] = $catName;
                    $bj[$day][$catId] = ($bj[$day][$catId] ?? 0) + $bjKg;
                    $bb[$day][$catId] = ($bb[$day][$catId] ?? 0) + $bbKg;
                }

                asort($catMap);
                $categories = $catMap;

                for ($d = 1; $d <= $daysInMonth; $d++) {
                    foreach ($categories as $catId => $catName) {
                        $valBj = round((float) ($bj[$d][$catId] ?? 0), 2);
                        $valBb = round((float) ($bb[$d][$catId] ?? 0), 2);
                        $valDiff = round($valBj - $valBb, 2);

                        $bj[$d][$catId] = $valBj;
                        $bb[$d][$catId] = $valBb;
                        $diff[$d][$catId] = $valDiff;

                        $totalsBj[$catId] = ($totalsBj[$catId] ?? 0) + $valBj;
                        $totalsBb[$catId] = ($totalsBb[$catId] ?? 0) + $valBb;
                        $totalsDiff[$catId] = ($totalsDiff[$catId] ?? 0) + $valDiff;
                    }
                }
            }

            return [
                'days' => $daysInMonth,
                'categories' => $categories,
                'bj' => $bj,
                'bb' => $bb,
                'diff' => $diff,
                'totals_bj' => $totalsBj,
                'totals_bb' => $totalsBb,
                'totals_diff' => $totalsDiff,
            ];
        });
    }

    public function render()
    {
        return view('livewire.reports.production-balance');
    }
}
