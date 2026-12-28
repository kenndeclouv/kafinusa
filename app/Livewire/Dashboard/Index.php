<?php

namespace App\Livewire\Dashboard;

use App\Models\Customer;
use App\Models\Market;
use App\Models\Order;
use App\Models\OrderBook;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public string $targetDate = '';

    public function mount()
    {
        // Must be authenticated
        abort_unless(auth()->check(), 403);
        $today = now()->format('Y-m-d');
        $this->targetDate = "{$today},{$today}";
    }

    #[Computed]
    public function stats()
    {
        $user = auth()->user();
        
        $stats = [
            'total_markets' => null,
            'total_customers' => null,
            'orders_today' => null,
            'weight_today' => null,
            'production_today_kg' => null,
            'production_diff_kg' => null,
            'purchase_today_kg' => null,
            'sales_today_kg' => null,
            'stock_diff_pcs' => null,
        ];
        
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);
        [$startDate, $endDate] = $this->resolveTargetRange();
        
        if ($user->can('markets:read')) {
            $stats['total_markets'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_total_markets_v{$v}", function () {
                return Market::count();
            });
        }
        
        if ($user->can('customers:read')) {
            $stats['total_customers'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_total_customers_v{$v}", function () {
                return Customer::where('status', true)->count();
            });
        }
        
        if ($user->can('order_books:read')) {
            $stats['orders_today'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_orders_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
                return (int) \Illuminate\Support\Facades\DB::table('orders')
                    ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                    ->whereBetween('order_books.book_date', [$startDate, $endDate])
                    ->count('orders.id');
            });
            
            $stats['weight_today'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_weight_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
                return (float) \Illuminate\Support\Facades\DB::table('orders')
                    ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                    ->whereBetween('order_books.book_date', [$startDate, $endDate])
                    ->sum('orders.total_calculated_weight');
            });
        }

        if ($user->can('productions:read') || $user->can('order_books:read')) {
            $stats['production_today_kg'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_production_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
                return (float) \Illuminate\Support\Facades\DB::table('production_results')
                    ->join('productions', 'productions.id', '=', 'production_results.production_id')
                    ->join('items', 'items.id', '=', 'production_results.item_id')
                    ->whereBetween('productions.date', [$startDate, $endDate])
                    ->selectRaw('COALESCE(SUM(production_results.quantity * items.weight / 1000), 0) as total_kg')
                    ->value('total_kg');
            });

            $stats['production_diff_kg'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_production_diff_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
                $bj = (float) \Illuminate\Support\Facades\DB::table('production_results')
                    ->join('productions', 'productions.id', '=', 'production_results.production_id')
                    ->join('items', 'items.id', '=', 'production_results.item_id')
                    ->whereBetween('productions.date', [$startDate, $endDate])
                    ->selectRaw('COALESCE(SUM(production_results.quantity * items.weight / 1000), 0) as total_kg')
                    ->value('total_kg');

                $bb = (float) \Illuminate\Support\Facades\DB::table('productions')
                    ->leftJoin('items as raw_items', 'raw_items.id', '=', 'productions.raw_item_id')
                    ->whereBetween('productions.date', [$startDate, $endDate])
                    ->selectRaw('COALESCE(SUM(productions.raw_quantity * raw_items.weight / 1000), 0) as total_kg')
                    ->value('total_kg');

                return round($bj - $bb, 2);
            });
        }

        if ($user->can('stock_mutations:read') || $user->can('order_books:read')) {
            $stats['purchase_today_kg'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_purchase_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
                return (float) \Illuminate\Support\Facades\DB::table('stock_mutations')
                    ->join('items', 'items.id', '=', 'stock_mutations.item_id')
                    ->whereBetween('stock_mutations.mutation_date', [$startDate, $endDate])
                    ->where('stock_mutations.type', 'in')
                    ->where('stock_mutations.transaction_category', 'Pembelian')
                    ->selectRaw('COALESCE(SUM(stock_mutations.quantity * items.weight / 1000), 0) as total_kg')
                    ->value('total_kg');
            });
        }

        if ($user->can('daily_sales:read') || $user->can('order_books:read')) {
            $salesAgg = \Illuminate\Support\Facades\Cache::rememberForever("stats_sales_net_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
                $row = \Illuminate\Support\Facades\DB::table('daily_sale_items')
                    ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
                    ->join('items', 'items.id', '=', 'daily_sale_items.item_id')
                    ->whereBetween('daily_sales.date', [$startDate, $endDate])
                    ->selectRaw('
                        COALESCE(SUM((daily_sale_items.quantity - COALESCE(daily_sale_items.return_quantity, 0)) * items.weight / 1000), 0) as net_kg,
                        COALESCE(SUM(COALESCE(daily_sale_items.return_quantity, 0) * items.weight / 1000), 0) as retur_kg,
                        COALESCE(SUM(COALESCE(daily_sale_items.return_quantity, 0)), 0) as retur_pcs
                    ')
                    ->first();

                return [
                    'net_kg' => (float) ($row->net_kg ?? 0),
                    'retur_kg' => (float) ($row->retur_kg ?? 0),
                    'retur_pcs' => (float) ($row->retur_pcs ?? 0),
                ];
            });
            $stats['sales_today_kg'] = $salesAgg['net_kg'];
            $stats['sales_retur_kg'] = $salesAgg['retur_kg'];
            $stats['sales_retur_pcs'] = $salesAgg['retur_pcs'];
        }

        if ($user->can('stock_mutations:read') || $user->can('stock_mutations:read-global') || $user->can('order_books:read')) {
            $stats['stock_diff_pcs'] = $this->computeStockDiffSummary($startDate, $endDate)['total_diff'];
        }

        return $stats;
    }

    public $timeRange = '7'; // 1, 7, 14, 30, 'all'
    public ?int $selectedMarketBreakdownId = null;
    public string $selectedMarketBreakdownName = '';

    public function openMarketBreakdown(int $marketId, string $marketName): void
    {
        if (!auth()->user()->canAny(['order_books:read', 'order_books:read-self'])) {
            return;
        }
        $this->selectedMarketBreakdownId = $marketId;
        $this->selectedMarketBreakdownName = $marketName;
        unset($this->marketTonnageBreakdown);
        $this->modal('market-tonase-modal')->show();
    }

    #[Computed]
    public function marketTonnageBreakdown(): array
    {
        if (!$this->selectedMarketBreakdownId || !auth()->user()->canAny(['order_books:read', 'order_books:read-self'])) {
            return ['categories' => [], 'total_kg' => 0, 'total_qty' => 0];
        }

        return $this->computeTonnageBreakdown($this->selectedMarketBreakdownId);
    }

    #[Computed]
    public function tonnageBreakdown(): array
    {
        if (!auth()->user()->can('order_books:read')) {
            return ['categories' => [], 'total_kg' => 0, 'total_qty' => 0];
        }

        return $this->computeTonnageBreakdown(null);
    }

    private function computeTonnageBreakdown(?int $marketId = null): array
    {
        [$startDate, $endDate] = $this->resolveTargetRange();
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);
        $mKey = $marketId ? "m{$marketId}" : 'all';

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_tonase_breakdown_{$startDate}_{$endDate}_{$mKey}_v{$v}", function () use ($startDate, $endDate, $marketId) {
            $rows = \Illuminate\Support\Facades\DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                ->join('items', 'items.id', '=', 'order_items.item_id')
                ->join('item_categories', 'item_categories.id', '=', 'items.item_category_id')
                ->whereBetween('order_books.book_date', [$startDate, $endDate])
                ->when($marketId, fn ($q) => $q->where('order_books.market_id', $marketId))
                ->selectRaw('item_categories.id as cat_id, item_categories.name as cat_name, items.id as item_id, items.name as item_name, SUM(order_items.quantity) as total_qty, SUM(order_items.quantity * items.weight / 1000) as total_kg')
                ->groupBy('item_categories.id', 'item_categories.name', 'items.id', 'items.name')
                ->get();

            $cats = [];
            $grandKg = 0.0;
            $grandQty = 0.0;

            foreach ($rows as $r) {
                $cid = (int) $r->cat_id;
                $kg = (float) $r->total_kg;
                $qty = (float) $r->total_qty;

                if (!isset($cats[$cid])) {
                    $cats[$cid] = [
                        'id' => $cid,
                        'name' => $r->cat_name,
                        'total_kg' => 0.0,
                        'total_qty' => 0.0,
                        'items' => [],
                    ];
                }

                $cats[$cid]['total_kg'] += $kg;
                $cats[$cid]['total_qty'] += $qty;
                $cats[$cid]['items'][] = [
                    'name' => $r->item_name,
                    'qty' => $qty,
                    'kg' => $kg,
                ];

                $grandKg += $kg;
                $grandQty += $qty;
            }

            // Urutkan kategori dari ter-ramai (kg terbesar) ke ter-sepi
            $categories = array_values($cats);
            usort($categories, fn ($a, $b) => $b['total_kg'] <=> $a['total_kg']);

            foreach ($categories as &$c) {
                $c['pct'] = $grandKg > 0 ? round(($c['total_kg'] / $grandKg) * 100, 1) : 0;
                usort($c['items'], fn ($a, $b) => $b['kg'] <=> $a['kg']);
            }
            unset($c);

            return [
                'categories' => $categories,
                'total_kg' => $grandKg,
                'total_qty' => $grandQty,
            ];
        });
    }

    #[Computed]
    public function stockDiffBreakdown(): array
    {
        if (!auth()->user()->can('stock_mutations:read') && !auth()->user()->can('stock_mutations:read-global') && !auth()->user()->can('order_books:read')) {
            return ['items' => [], 'total_diff' => 0];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();

        return $this->computeStockDiffSummary($startDate, $endDate);
    }

    private function computeStockDiffSummary(string $startDate, string $endDate): array
    {
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_stock_diff_v2_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
            $pairs = \Illuminate\Support\Facades\DB::table('stock_opnames')
                ->join('warehouses', 'warehouses.id', '=', 'stock_opnames.warehouse_id')
                ->join('items', 'items.id', '=', 'stock_opnames.item_id')
                ->leftJoin('item_categories', 'item_categories.id', '=', 'items.item_category_id')
                ->where('stock_opnames.date', '<=', $endDate)
                ->select(
                    'stock_opnames.warehouse_id',
                    'stock_opnames.item_id',
                    'warehouses.name as warehouse_name',
                    'items.name as item_name',
                    'item_categories.name as category_name'
                )
                ->distinct()
                ->get();

            if ($pairs->isEmpty()) {
                return ['items' => [], 'total_diff' => 0];
            }

            $events = [];
            $endingTotalDiff = 0.0;

            foreach ($pairs as $pair) {
                $wId = (int) $pair->warehouse_id;
                $iId = (int) $pair->item_id;

                // Saldo buku awal sebelum $startDate
                $book = (float) \Illuminate\Support\Facades\DB::table('stock_mutations')
                    ->where('warehouse_id', $wId)
                    ->where('item_id', $iId)
                    ->where('mutation_date', '<', $startDate)
                    ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN quantity WHEN type = 'out' THEN -quantity ELSE 0 END), 0) as qty")
                    ->value('qty');

                // Opname fisik terakhir sebelum $startDate
                $lastOpBefore = \Illuminate\Support\Facades\DB::table('stock_opnames')
                    ->where('warehouse_id', $wId)
                    ->where('item_id', $iId)
                    ->where('date', '<', $startDate)
                    ->orderByDesc('date')
                    ->value('actual_stock');

                $lastActual = $lastOpBefore !== null ? (float) $lastOpBefore : null;
                $prevDiff = $lastActual !== null ? round($lastActual - $book, 2) : null;

                // Ambil opname & delta mutasi harian dalam rentang [$startDate, $endDate]
                $opByDate = \Illuminate\Support\Facades\DB::table('stock_opnames')
                    ->where('warehouse_id', $wId)
                    ->where('item_id', $iId)
                    ->whereBetween('date', [$startDate, $endDate])
                    ->pluck('actual_stock', 'date')
                    ->mapWithKeys(fn ($val, $d) => [substr((string) $d, 0, 10) => (float) $val])
                    ->all();

                $mutByDate = \Illuminate\Support\Facades\DB::table('stock_mutations')
                    ->where('warehouse_id', $wId)
                    ->where('item_id', $iId)
                    ->whereBetween('mutation_date', [$startDate, $endDate])
                    ->selectRaw("DATE(mutation_date) as d, COALESCE(SUM(CASE WHEN type = 'in' THEN quantity WHEN type = 'out' THEN -quantity ELSE 0 END), 0) as delta")
                    ->groupByRaw('DATE(mutation_date)')
                    ->pluck('delta', 'd')
                    ->mapWithKeys(fn ($val, $d) => [substr((string) $d, 0, 10) => (float) $val])
                    ->all();

                $allDates = array_unique(array_merge(array_keys($opByDate), array_keys($mutByDate)));
                sort($allDates);

                $pairHasEvent = false;
                foreach ($allDates as $d) {
                    if (isset($mutByDate[$d])) {
                        $book = round($book + $mutByDate[$d], 2);
                    }
                    if (array_key_exists($d, $opByDate)) {
                        $lastActual = $opByDate[$d];
                    }
                    if ($lastActual === null) {
                        continue;
                    }

                    $diff = round($lastActual - $book, 2);
                    // Catat setiap kali muncul selisih baru atau angkanya berubah (akibat opname baru / mutasi baru)
                    if ($diff != 0.0 && ($prevDiff === null || $diff !== $prevDiff)) {
                        $sign = $diff > 0 ? '+' : '';
                        $events[] = [
                            'date' => $d,
                            'date_label' => \Carbon\Carbon::parse($d)->translatedFormat('d M'),
                            'warehouse_name' => $pair->warehouse_name,
                            'item_name' => $pair->item_name,
                            'category_name' => $pair->category_name ?? '-',
                            'book_stock' => $book,
                            'physical_stock' => $lastActual,
                            'diff' => $diff,
                            'diff_formatted' => $sign . formatQuantity($diff),
                        ];
                        $pairHasEvent = true;
                    }
                    $prevDiff = $diff;
                }

                // Total selisih akhir di kartu KPI = posisi terakhir pada $endDate
                if ($lastActual !== null) {
                    $endingPairDiff = round($lastActual - $book, 2);
                    $endingTotalDiff += $endingPairDiff;

                    // Jika selisih berasal dari tanggal sebelum $startDate (carry-forward), tetap tampilkan di modal!
                    if (!$pairHasEvent && $endingPairDiff != 0.0) {
                        $lastOpDateBefore = \Illuminate\Support\Facades\DB::table('stock_opnames')
                            ->where('warehouse_id', $wId)
                            ->where('item_id', $iId)
                            ->where('date', '<=', $endDate)
                            ->orderByDesc('date')
                            ->value('date');
                        $dLabel = $lastOpDateBefore ? \Carbon\Carbon::parse($lastOpDateBefore)->translatedFormat('d M') : '-';
                        $sign = $endingPairDiff > 0 ? '+' : '';
                        $events[] = [
                            'date' => $lastOpDateBefore ? substr((string) $lastOpDateBefore, 0, 10) : $startDate,
                            'date_label' => "Sejak {$dLabel}",
                            'warehouse_name' => $pair->warehouse_name,
                            'item_name' => $pair->item_name,
                            'category_name' => $pair->category_name ?? '-',
                            'book_stock' => $book,
                            'physical_stock' => $lastActual,
                            'diff' => $endingPairDiff,
                            'diff_formatted' => $sign . formatQuantity($endingPairDiff),
                        ];
                    }
                }
            }

            usort($events, function ($a, $b) {
                $cmp = strcmp($b['date'], $a['date']);
                return $cmp !== 0 ? $cmp : (abs($b['diff']) <=> abs($a['diff']));
            });

            return [
                'items' => $events,
                'total_diff' => round($endingTotalDiff, 2),
            ];
        });
    }

    #[Computed]
    public function productionBalanceBreakdown(): array
    {
        if (!auth()->user()->can('productions:read') && !auth()->user()->can('order_books:read')) {
            return ['lebih' => [], 'kurang' => [], 'seimbang' => []];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_prod_balance_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
            $productions = \Illuminate\Support\Facades\DB::table('productions')
                ->join('warehouses', 'warehouses.id', '=', 'productions.warehouse_id')
                ->leftJoin('items as raw_items', 'raw_items.id', '=', 'productions.raw_item_id')
                ->whereBetween('productions.date', [$startDate, $endDate])
                ->selectRaw('productions.id, DATE(productions.date) as prod_date, productions.warehouse_id, warehouses.name as warehouse_name, COALESCE(productions.raw_quantity * raw_items.weight / 1000, 0) as bb_kg')
                ->get();

            if ($productions->isEmpty()) {
                return ['lebih' => [], 'kurang' => [], 'seimbang' => []];
            }

            $prodIds = $productions->pluck('id')->all();

            $resultRows = \Illuminate\Support\Facades\DB::table('production_results')
                ->join('items', 'items.id', '=', 'production_results.item_id')
                ->leftJoin('item_categories', 'item_categories.id', '=', 'items.item_category_id')
                ->whereIn('production_results.production_id', $prodIds)
                ->selectRaw('production_results.production_id, item_categories.name as category_name, COALESCE(SUM(production_results.quantity * items.weight / 1000), 0) as bj_kg')
                ->groupBy('production_results.production_id', 'item_categories.name')
                ->get()
                ->groupBy('production_id');

            $grouped = [];

            foreach ($productions as $p) {
                $resList = $resultRows->get($p->id);
                $catName = $resList && $resList->isNotEmpty() ? ($resList->first()->category_name ?? '-') : '-';
                $bjKg = $resList ? (float) $resList->sum('bj_kg') : 0.0;
                $bbKg = (float) $p->bb_kg;

                if ($bjKg <= 0 && $bbKg <= 0) {
                    continue;
                }

                $key = "{$p->prod_date}|{$p->warehouse_id}|{$catName}";
                if (!isset($grouped[$key])) {
                    $grouped[$key] = [
                        'date' => $p->prod_date,
                        'date_label' => \Carbon\Carbon::parse($p->prod_date)->translatedFormat('d M Y'),
                        'warehouse_name' => $p->warehouse_name,
                        'category_name' => $catName,
                        'bj_kg' => 0.0,
                        'bb_kg' => 0.0,
                    ];
                }

                $grouped[$key]['bj_kg'] += $bjKg;
                $grouped[$key]['bb_kg'] += $bbKg;
            }

            $lebih = [];
            $kurang = [];
            $seimbang = [];

            foreach ($grouped as $row) {
                $diff = round($row['bj_kg'] - $row['bb_kg'], 2);
                $row['diff_kg'] = $diff;

                if ($diff > 0.001) {
                    $lebih[] = $row;
                } elseif ($diff < -0.001) {
                    $kurang[] = $row;
                } else {
                    $seimbang[] = $row;
                }
            }

            usort($lebih, fn ($a, $b) => strcmp($b['date'], $a['date']));
            usort($kurang, fn ($a, $b) => strcmp($b['date'], $a['date']));
            usort($seimbang, fn ($a, $b) => strcmp($b['date'], $a['date']));

            return [
                'lebih' => $lebih,
                'kurang' => $kurang,
                'seimbang' => $seimbang,
            ];
        });
    }

    #[Computed]
    public function purchaseBreakdown(): array
    {
        if (!auth()->user()->can('stock_mutations:read') && !auth()->user()->can('order_books:read')) {
            return ['items' => [], 'total_kg' => 0, 'total_qty' => 0];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_purchase_breakdown_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
            $rows = \Illuminate\Support\Facades\DB::table('stock_mutations')
                ->join('warehouses', 'warehouses.id', '=', 'stock_mutations.warehouse_id')
                ->join('items', 'items.id', '=', 'stock_mutations.item_id')
                ->leftJoin('item_categories', 'item_categories.id', '=', 'items.item_category_id')
                ->whereBetween('stock_mutations.mutation_date', [$startDate, $endDate])
                ->where('stock_mutations.type', 'in')
                ->where('stock_mutations.transaction_category', 'Pembelian')
                ->selectRaw('
                    DATE(stock_mutations.mutation_date) as mut_date,
                    warehouses.name as warehouse_name,
                    items.name as item_name,
                    item_categories.name as category_name,
                    SUM(stock_mutations.quantity) as total_qty,
                    SUM(stock_mutations.quantity * items.weight / 1000) as total_kg
                ')
                ->groupByRaw('DATE(stock_mutations.mutation_date), warehouses.name, items.name, item_categories.name')
                ->orderByDesc('mut_date')
                ->orderByDesc('total_kg')
                ->get();

            $items = [];
            $grandKg = 0.0;
            $grandQty = 0.0;

            foreach ($rows as $r) {
                $kg = (float) $r->total_kg;
                $qty = (float) $r->total_qty;
                $items[] = [
                    'date_label' => \Carbon\Carbon::parse($r->mut_date)->translatedFormat('d M'),
                    'warehouse_name' => $r->warehouse_name,
                    'item_name' => $r->item_name,
                    'category_name' => $r->category_name ?? '-',
                    'qty' => $qty,
                    'kg' => $kg,
                ];
                $grandKg += $kg;
                $grandQty += $qty;
            }

            return [
                'items' => $items,
                'total_kg' => round($grandKg, 2),
                'total_qty' => round($grandQty, 2),
            ];
        });
    }

    #[Computed]
    public function salesBreakdown(): array
    {
        if (!auth()->user()->can('daily_sales:read') && !auth()->user()->can('order_books:read')) {
            return ['items' => [], 'total_kg' => 0, 'total_qty' => 0];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_sales_breakdown_net_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
            $rows = \Illuminate\Support\Facades\DB::table('daily_sale_items')
                ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
                ->join('warehouses', 'warehouses.id', '=', 'daily_sales.warehouse_id')
                ->leftJoin('markets', 'markets.id', '=', 'daily_sales.market_id')
                ->join('items', 'items.id', '=', 'daily_sale_items.item_id')
                ->leftJoin('item_categories', 'item_categories.id', '=', 'items.item_category_id')
                ->whereBetween('daily_sales.date', [$startDate, $endDate])
                ->selectRaw('
                    DATE(daily_sales.date) as sale_date,
                    warehouses.name as warehouse_name,
                    markets.name as market_name,
                    items.name as item_name,
                    item_categories.name as category_name,
                    SUM(daily_sale_items.quantity) as muat_qty,
                    SUM(COALESCE(daily_sale_items.return_quantity, 0)) as retur_qty,
                    SUM(daily_sale_items.quantity - COALESCE(daily_sale_items.return_quantity, 0)) as total_qty,
                    SUM((daily_sale_items.quantity - COALESCE(daily_sale_items.return_quantity, 0)) * items.weight / 1000) as total_kg,
                    SUM(COALESCE(daily_sale_items.return_quantity, 0) * items.weight / 1000) as retur_kg
                ')
                ->groupByRaw('DATE(daily_sales.date), warehouses.name, markets.name, items.name, item_categories.name')
                ->orderByDesc('sale_date')
                ->orderByDesc('total_kg')
                ->get();

            $items = [];
            $byWarehouseRetur = [];
            $grandKg = 0.0;
            $grandQty = 0.0;
            $grandReturKg = 0.0;
            $grandReturQty = 0.0;

            foreach ($rows as $r) {
                $kg = (float) $r->total_kg;
                $qty = (float) $r->total_qty;
                $muatQty = (float) $r->muat_qty;
                $retQty = (float) $r->retur_qty;
                $retKg = (float) $r->retur_kg;
                if ($muatQty <= 0 && $retQty <= 0) {
                    continue;
                }
                $items[] = [
                    'date_label' => \Carbon\Carbon::parse($r->sale_date)->translatedFormat('d M'),
                    'warehouse_name' => $r->warehouse_name,
                    'market_name' => $r->market_name ?? '-',
                    'item_name' => $r->item_name,
                    'category_name' => $r->category_name ?? '-',
                    'muat_qty' => $muatQty,
                    'retur_qty' => $retQty,
                    'retur_kg' => $retKg,
                    'qty' => $qty,
                    'kg' => $kg,
                ];
                if ($retQty > 0 || $retKg > 0) {
                    $wh = (string) $r->warehouse_name;
                    if (!isset($byWarehouseRetur[$wh])) {
                        $byWarehouseRetur[$wh] = ['warehouse_name' => $wh, 'qty' => 0.0, 'kg' => 0.0];
                    }
                    $byWarehouseRetur[$wh]['qty'] += $retQty;
                    $byWarehouseRetur[$wh]['kg'] += $retKg;
                }
                $grandKg += $kg;
                $grandQty += $qty;
                $grandReturKg += $retKg;
                $grandReturQty += $retQty;
            }

            $byWarehouseRetur = array_values($byWarehouseRetur);
            usort($byWarehouseRetur, fn ($a, $b) => $b['kg'] <=> $a['kg']);

            return [
                'items' => $items,
                'by_warehouse_retur' => $byWarehouseRetur,
                'total_kg' => round($grandKg, 2),
                'total_qty' => round($grandQty, 2),
                'total_retur_kg' => round($grandReturKg, 2),
                'total_retur_qty' => round($grandReturQty, 2),
            ];
        });
    }

    #[Computed]
    public function marketTargets(): array
    {
        if (!auth()->user()->can('order_books:read') && !auth()->user()->can('markets:read')) {
            return ['rows' => [], 'total_target' => 0, 'total_actual' => 0, 'diff' => 0, 'diff_pct' => null, 'is_range' => false, 'range_label' => ''];
        }

        $raw = trim($this->targetDate);
        if ($raw === '') {
            $today = now()->format('Y-m-d');
            $startDate = $today;
            $endDate = $today;
        } elseif (str_contains($raw, ',')) {
            [$startDate, $endDate] = array_pad(explode(',', $raw, 2), 2, '');
            $startDate = trim($startDate) ?: now()->format('Y-m-d');
            $endDate = trim($endDate) ?: $startDate;
        } else {
            $startDate = $raw;
            $endDate = $raw;
        }

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $isRange = $startDate !== $endDate;
        $rangeLabel = $isRange
            ? \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') . ' – ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y')
            : \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y');

        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_market_targets_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate, $isRange, $rangeLabel) {
            $empty = ['rows' => [], 'total_target' => 0, 'total_actual' => 0, 'diff' => 0, 'diff_pct' => null, 'is_range' => $isRange, 'range_label' => $rangeLabel];

            // Preload jadwal mingguan per day_of_week -> [market_id => true]
            $schedulesByDay = [];
            foreach (\App\Models\SalesSchedule::get(['day_of_week', 'market_id']) as $sc) {
                $schedulesByDay[(int) $sc->day_of_week][(int) $sc->market_id] = true;
            }

            // Agregasi SQL cepat per tanggal + pasar (tanpa hidrasi ribuan model Order)
            $aggRows = \Illuminate\Support\Facades\DB::table('order_books')
                ->join('orders', 'orders.order_book_id', '=', 'order_books.id')
                ->join('markets', 'markets.id', '=', 'order_books.market_id')
                ->leftJoin('employees', 'employees.id', '=', 'order_books.employee_id')
                ->whereBetween('order_books.book_date', [$startDate, $endDate])
                ->selectRaw('order_books.book_date, order_books.market_id, markets.name as market_name, markets.code as market_code, markets.daily_target_kg, employees.name as sales_name, SUM(orders.total_calculated_weight) as total_weight_grams, COUNT(orders.id) as order_count')
                ->groupBy('order_books.book_date', 'order_books.market_id', 'markets.name', 'markets.code', 'markets.daily_target_kg', 'employees.name')
                ->get();

            if ($aggRows->isEmpty()) {
                return $empty;
            }

            $grouped = [];
            $countedTargetDays = []; // [market_id][date] = true agar target harian tidak terhitung ganda jika >1 sales

            foreach ($aggRows as $row) {
                $dateStr = substr((string) $row->book_date, 0, 10);
                $mId = (int) $row->market_id;
                $dow = (int) \Carbon\Carbon::parse($dateStr)->dayOfWeek;

                // Ikuti jadwal mingguan (SalesSchedule) jika tersedia untuk hari tersebut
                if (!empty($schedulesByDay[$dow]) && !isset($schedulesByDay[$dow][$mId])) {
                    continue;
                }

                $actualKg = (float) $row->total_weight_grams / 1000;
                $orderCount = (int) $row->order_count;

                if (!isset($grouped[$mId])) {
                    $grouped[$mId] = [
                        'market_id' => $mId,
                        'market_name' => $row->market_name,
                        'market_code' => $row->market_code,
                        'sales_names' => [],
                        'daily_target_kg' => (float) ($row->daily_target_kg ?? 0),
                        'target_kg' => 0.0,
                        'actual_kg' => 0.0,
                        'order_count' => 0,
                        'days_count' => 0,
                    ];
                }

                if ($row->sales_name && !in_array($row->sales_name, $grouped[$mId]['sales_names'], true)) {
                    $grouped[$mId]['sales_names'][] = $row->sales_name;
                }

                $grouped[$mId]['actual_kg'] += $actualKg;
                $grouped[$mId]['order_count'] += $orderCount;

                if (!isset($countedTargetDays[$mId][$dateStr])) {
                    $countedTargetDays[$mId][$dateStr] = true;
                    $grouped[$mId]['target_kg'] += (float) ($row->daily_target_kg ?? 0);
                    $grouped[$mId]['days_count']++;
                }
            }

            $rows = [];
            $totalTarget = 0.0;
            $totalActual = 0.0;

            foreach ($grouped as $item) {
                $target = $item['target_kg'];
                $actual = $item['actual_kg'];
                $diff = $actual - $target;
                $diffPct = $target > 0 ? (($diff / $target) * 100) : null;
                $achievePct = $target > 0 ? min(100, max(0, ($actual / $target) * 100)) : 0;

                $rows[] = [
                    'market_id' => $item['market_id'],
                    'market_name' => $item['market_name'],
                    'market_code' => $item['market_code'],
                    'sales' => implode(', ', $item['sales_names']) ?: '-',
                    'order_count' => $item['order_count'],
                    'days_count' => $item['days_count'],
                    'target_kg' => $target,
                    'actual_kg' => $actual,
                    'diff_kg' => $diff,
                    'diff_pct' => $diffPct,
                    'achieve_pct' => $achievePct,
                ];

                $totalTarget += $target;
                $totalActual += $actual;
            }

            if ($totalActual <= 0) {
                return $empty;
            }

            usort($rows, fn ($a, $b) => strcmp($a['market_name'], $b['market_name']));

            $totalDiff = $totalActual - $totalTarget;
            $totalDiffPct = $totalTarget > 0 ? (($totalDiff / $totalTarget) * 100) : null;

            return [
                'rows' => $rows,
                'total_target' => $totalTarget,
                'total_actual' => $totalActual,
                'diff' => $totalDiff,
                'diff_pct' => $totalDiffPct,
                'is_range' => $isRange,
                'range_label' => $rangeLabel,
            ];
        });
    }

    private function resolveTargetRange(): array
    {
        $raw = trim($this->targetDate);
        if ($raw === '') {
            $today = now()->format('Y-m-d');
            return [$today, $today];
        }
        if (str_contains($raw, ',')) {
            [$startDate, $endDate] = array_pad(explode(',', $raw, 2), 2, '');
            $startDate = trim($startDate) ?: now()->format('Y-m-d');
            $endDate = trim($endDate) ?: $startDate;
        } else {
            $startDate = $raw;
            $endDate = $raw;
        }
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        return [$startDate, $endDate];
    }

    #[Computed]
    public function trendData()
    {
        if (!auth()->user()->can('order_books:read')) {
            return [];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();
        // Jika hanya 1 hari yang dipilih, tampilkan 7 hari terakhir hingga tanggal itu agar grafik garis terbaca
        if ($startDate === $endDate) {
            $startDate = \Carbon\Carbon::parse($endDate)->subDays(6)->format('Y-m-d');
        }

        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_trend_{$startDate}_{$endDate}_v{$v}", function () use ($startDate, $endDate) {
            $start = \Carbon\Carbon::parse($startDate);
            $end = \Carbon\Carbon::parse($endDate);
            $days = min(90, max(2, (int) $start->diffInDays($end) + 1));

            $aggRows = \Illuminate\Support\Facades\DB::table('order_books')
                ->leftJoin('orders', 'orders.order_book_id', '=', 'order_books.id')
                ->whereBetween('order_books.book_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                ->selectRaw('DATE(order_books.book_date) as d, COALESCE(SUM(orders.total_calculated_weight), 0) as total_weight, COUNT(orders.id) as total_orders')
                ->groupByRaw('DATE(order_books.book_date)')
                ->get()
                ->keyBy('d');

            $tonnageSeries = [];
            $orderSeries = [];

            for ($i = 0; $i < $days; $i++) {
                $cur = $start->copy()->addDays($i);
                $dateKey = $cur->format('Y-m-d');
                $label = $cur->format('d M');
                $agg = $aggRows->get($dateKey);

                $tonnageSeries[] = ['label' => $label, 'value' => round(((float) ($agg->total_weight ?? 0)) / 1000, 2)];
                $orderSeries[] = ['label' => $label, 'value' => ((int) ($agg->total_orders ?? 0)) * 50];
            }

            return [
                [
                    'label' => 'Tonase (kg)',
                    'color' => '#10b981', // Emerald
                    'data' => $tonnageSeries
                ],
                [
                    'label' => 'Jml Pesanan (x50)',
                    'color' => '#3b82f6', // Blue
                    'data' => $orderSeries
                ]
            ];
        });
    }

    private function getBookDateRangeQuery($query)
    {
        $raw = trim($this->targetDate);
        if ($raw === '') {
            $today = now()->format('Y-m-d');
            return $query->whereDate('book_date', $today);
        }
        if (str_contains($raw, ',')) {
            [$startDate, $endDate] = array_pad(explode(',', $raw, 2), 2, '');
            $startDate = trim($startDate) ?: now()->format('Y-m-d');
            $endDate = trim($endDate) ?: $startDate;
        } else {
            $startDate = $raw;
            $endDate = $raw;
        }
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        if ($startDate === $endDate) {
            return $query->whereDate('book_date', $startDate);
        }
        return $query->whereBetween('book_date', [$startDate, $endDate]);
    }

    #[Computed]
    public function topMarketsData()
    {
        if (!auth()->user()->can('order_books:read')) {
            return [];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_top_markets_{$startDate}_{$endDate}_v{$v}", function () {
            $query = OrderBook::query()->with('market')->withCount('orders');
            $query = $this->getBookDateRangeQuery($query);

            $books = $query->get();
            $marketStats = [];

            foreach ($books as $book) {
                $mName = $book->market->name ?? 'Unknown';
                $marketStats[$mName] = ($marketStats[$mName] ?? 0) + (int) $book->orders_count;
            }

            arsort($marketStats);
            $top5 = array_slice($marketStats, 0, 5, true);

            $data = [];
            foreach ($top5 as $name => $count) {
                $data[] = ['label' => mb_strimwidth($name, 0, 15, '...'), 'value' => $count];
            }
            return $data;
        });
    }

    #[Computed]
    public function topSalesData()
    {
        if (!auth()->user()->can('order_books:read')) {
            return [];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_top_sales_{$startDate}_{$endDate}_v{$v}", function () {
            $query = OrderBook::query()->with('employee')->withCount('orders');
            $query = $this->getBookDateRangeQuery($query);

            $books = $query->get();
            $salesStats = [];

            foreach ($books as $book) {
                $eName = $book->employee->name ?? 'Unknown';
                $salesStats[$eName] = ($salesStats[$eName] ?? 0) + (int) $book->orders_count;
            }

            arsort($salesStats);
            $top5 = array_slice($salesStats, 0, 5, true);

            $data = [];
            foreach ($top5 as $name => $count) {
                $data[] = ['label' => mb_strimwidth($name, 0, 15, '...'), 'value' => $count];
            }
            return $data;
        });
    }

    #[Computed]
    public function topItemsData()
    {
        if (!auth()->user()->can('order_books:read')) {
            return [];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_top_items_{$startDate}_{$endDate}_v{$v}", function () {
            $query = \App\Models\OrderItem::query()
                ->with('item')
                ->whereHas('order.orderBook', function ($q) {
                    $this->getBookDateRangeQuery($q);
                });

            $items = $query->selectRaw('item_id, SUM(quantity) as total_qty')
                           ->groupBy('item_id')
                           ->orderByDesc('total_qty')
                           ->limit(5)
                           ->get();

            $data = [];
            foreach ($items as $item) {
                $name = $item->item->name ?? 'Unknown';
                $data[] = ['label' => mb_strimwidth($name, 0, 15, '...'), 'value' => (int)$item->total_qty];
            }
            return $data;
        });
    }

    #[Computed]
    public function unorderedCustomersBreakdown(): array
    {
        $user = auth()->user();
        if (!$user || !$user->hasAnyPermission(['order_books:read', 'order_books:read-self'])) {
            return ['total' => 0, 'total_books' => 0, 'groups' => []];
        }

        [$startDate, $endDate] = $this->resolveTargetRange();
        $today = now()->format('Y-m-d');
        $effectiveEnd = min($endDate, $today);
        $isSelfOnly = $user->can('order_books:read-self') && !$user->can('order_books:read');
        $employeeId = $isSelfOnly ? (int) ($user->employee->id ?? 0) : 0;
        $scopeKey = $isSelfOnly ? "emp_{$employeeId}" : 'all';
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_unordered_v2_{$startDate}_{$effectiveEnd}_{$scopeKey}_v{$v}", function () use ($startDate, $effectiveEnd, $isSelfOnly, $employeeId) {
            if ($effectiveEnd < $startDate) {
                return ['total' => 0, 'total_books' => 0, 'groups' => []];
            }

            // Hanya ambil buku order s/d hari ini yang sudah ada ordernya (hindari buku order masa depan/kosong)
            $books = OrderBook::with(['market', 'employee'])
                ->whereBetween('book_date', [$startDate, $effectiveEnd])
                ->whereHas('orders')
                ->when($isSelfOnly, fn ($q) => $q->where('employee_id', $employeeId))
                ->orderByDesc('book_date')
                ->orderByDesc('id')
                ->get();

            if ($books->isEmpty()) {
                return ['total' => 0, 'total_books' => 0, 'groups' => []];
            }

            // Kelompokkan per pasar (ambil kunjungan terbaru di periode ini sebagai referensi)
            $latestBookByMarket = [];
            foreach ($books as $book) {
                if ($book->market_id && !isset($latestBookByMarket[$book->market_id])) {
                    $latestBookByMarket[$book->market_id] = $book;
                }
            }

            $marketIds = array_keys($latestBookByMarket);
            $bookIds = $books->pluck('id')->values();

            // Ambil semua pelanggan aktif pada pasar yang dikunjungi
            $customersByMarket = \App\Models\Customer::with('category')
                ->whereIn('market_id', $marketIds)
                ->where('status', true)
                ->orderBy('name')
                ->get()
                ->groupBy('market_id');

            // Ambil semua customer_id yang pernah order di periode ini (lintas semua kunjungan pasar tersebut)
            $boughtCustomerIds = \Illuminate\Support\Facades\DB::table('orders')
                ->whereIn('order_book_id', $bookIds)
                ->whereNotNull('customer_id')
                ->distinct()
                ->pluck('customer_id')
                ->flip()
                ->all();

            $groups = [];
            $total = 0;

            foreach ($latestBookByMarket as $marketId => $latestBook) {
                $marketCustomers = $customersByMarket->get($marketId, collect());

                $missing = [];
                foreach ($marketCustomers as $c) {
                    if (!isset($boughtCustomerIds[$c->id])) {
                        $missing[] = [
                            'id' => (int) $c->id,
                            'name' => (string) $c->name,
                            'category_name' => (string) ($c->category?->name ?? '-'),
                            'has_debt' => (bool) $c->has_debt,
                        ];
                    }
                }

                if (empty($missing)) {
                    continue;
                }

                $cnt = count($missing);
                $total += $cnt;
                $groups[] = [
                    'book_id' => (int) $latestBook->id,
                    'market_name' => (string) ($latestBook->market?->name ?? '-'),
                    'sales_name' => (string) ($latestBook->employee?->name ?? '-'),
                    'date_label' => \Carbon\Carbon::parse($latestBook->book_date)->translatedFormat('d M Y'),
                    'count' => $cnt,
                    'customers' => $missing,
                ];
            }

            usort($groups, fn ($a, $b) => $b['count'] <=> $a['count']);

            return [
                'total' => $total,
                'total_books' => $books->count(),
                'groups' => $groups,
            ];
        });
    }

    #[Computed]
    public function myAttendanceToday()
    {
        $user = auth()->user();
        if (!$user || !$user->can('attendances:self') || !$user->employee) {
            return null;
        }

        return \App\Models\Attendance::where('employee_id', $user->employee->id)
            ->whereDate('date', now()->toDateString())
            ->first();
    }

    #[Computed]
    public function myWarehousePanel(): ?array
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        // Hanya tampil untuk akun operasional gudang (punya warehouse_id & bukan admin/dashboard penuh)
        $hasWarehouseAccess = $user->hasAnyPermission(['productions:read', 'daily_sales:read', 'stock_mutations:read']);
        if (!$hasWarehouseAccess || $user->can('order_books:read') && $user->can('markets:read')) {
            return null;
        }

        $today = now()->toDateString();
        $warehouse = $user->warehouse_id ? \App\Models\Warehouse::find($user->warehouse_id) : null;
        $isGlobal = $user->can('stock_mutations:read-global');

        $pendingBatches = \App\Models\ShipmentBatch::whereDate('shipment_date', $today)
            ->where('status', 'pending')
            ->count();

        $prodLockedCount = 0;
        if ($warehouse) {
            $prodLockedCount = \App\Models\ProductionLock::where('warehouse_id', $warehouse->id)
                ->whereDate('date', $today)
                ->whereNotNull('locked_at')
                ->count();
        }

        return [
            'warehouse' => $warehouse,
            'is_global' => $isGlobal,
            'pending_batches' => $pendingBatches,
            'prod_locked_count' => $prodLockedCount,
        ];
    }

    #[Computed]
    public function myTasks()
    {
        $employeeId = auth()->user()->employee->id ?? 0;
        
        if (!$employeeId) {
            return collect();
        }

        $today = now()->format('Y-m-d');
        $tomorrow = now()->addDay()->format('Y-m-d');
        
        return OrderBook::with(['market' => fn ($q) => $q->withCount('customers')])
            ->withCount('orders')
            ->where('employee_id', $employeeId)
            ->whereIn('book_date', [$today, $tomorrow])
            ->orderBy('book_date', 'asc')
            ->get();
    }

    public function render()
    {
        return view('livewire.dashboard.index');
    }
}
