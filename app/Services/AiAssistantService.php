<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiAssistantService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.gemini.enabled') && !empty($this->apiKey());
    }

    private function apiKey(): string
    {
        $raw = (string) config('services.gemini.api_key', '');
        $parts = array_filter(array_map('trim', explode(',', $raw)));
        return $parts[0] ?? '';
    }

    private function model(): string
    {
        return (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
    }

    /**
     * Bangun snapshot ringkas data operasional bulan berjalan (tanpa function calling / grounding).
     * Di-cache dengan dashboard_cache_version agar tetap super cepat & real-time.
     */
    public function buildContextSnapshot(): string
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth()->format('Y-m-d');
        $monthEnd = $now->copy()->endOfMonth()->format('Y-m-d');
        $today = $now->format('Y-m-d');
        $v = Cache::get('dashboard_cache_version', 1);

        return Cache::rememberForever("ai_snapshot_{$today}_v{$v}", function () use ($now, $monthStart, $monthEnd, $today) {
            $prevStart = $now->copy()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d');
            $prevEnd = $now->copy()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d');

            // 1. Order Bulan Ini & Hari Ini
            $orderMonth = DB::table('orders')
                ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw('COUNT(orders.id) as cnt, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as kg')
                ->first();

            $orderToday = DB::table('orders')
                ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                ->whereDate('order_books.book_date', $today)
                ->selectRaw('COUNT(orders.id) as cnt, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as kg')
                ->first();

            // 1b. Perbandingan Bulan Lalu
            $prevOrder = DB::table('orders')
                ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                ->whereBetween('order_books.book_date', [$prevStart, $prevEnd])
                ->selectRaw('COUNT(orders.id) as cnt, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as kg')
                ->first();

            $prevBjKg = (float) DB::table('production_results')
                ->join('productions', 'productions.id', '=', 'production_results.production_id')
                ->join('items', 'items.id', '=', 'production_results.item_id')
                ->whereBetween('productions.date', [$prevStart, $prevEnd])
                ->selectRaw('COALESCE(SUM(production_results.quantity * items.weight / 1000), 0) as kg')
                ->value('kg');

            $prevBbKg = (float) DB::table('productions')
                ->leftJoin('items as ri', 'ri.id', '=', 'productions.raw_item_id')
                ->whereBetween('productions.date', [$prevStart, $prevEnd])
                ->selectRaw('COALESCE(SUM(productions.raw_quantity * ri.weight / 1000), 0) as kg')
                ->value('kg');

            $prevPurchaseKg = (float) DB::table('stock_mutations')
                ->join('items', 'items.id', '=', 'stock_mutations.item_id')
                ->whereBetween('stock_mutations.mutation_date', [$prevStart, $prevEnd])
                ->where('stock_mutations.type', 'in')
                ->where('stock_mutations.transaction_category', 'Pembelian')
                ->selectRaw('COALESCE(SUM(stock_mutations.quantity * items.weight / 1000), 0) as kg')
                ->value('kg');

            $prevSalesKg = (float) DB::table('daily_sale_items')
                ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
                ->join('items', 'items.id', '=', 'daily_sale_items.item_id')
                ->whereBetween('daily_sales.date', [$prevStart, $prevEnd])
                ->selectRaw('COALESCE(SUM(daily_sale_items.quantity * items.weight / 1000), 0) as kg')
                ->value('kg');

            // 1c. Ringkasan Harian Order Bulan Ini
            $dailyTrend = DB::table('order_books')
                ->join('orders', 'orders.order_book_id', '=', 'order_books.id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw('DATE(order_books.book_date) as d, COUNT(orders.id) as cnt, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as kg')
                ->groupByRaw('DATE(order_books.book_date)')
                ->orderBy('d')
                ->get()
                ->map(fn ($r) => substr((string) $r->d, 8, 2) . ':' . number_format((float) $r->kg, 0, ',', '.') . 'kg/' . (int) $r->cnt)
                ->implode(', ');

            // 2. Performa Pasar (Top 5 & Bottom 5)
            $marketRows = DB::table('order_books')
                ->join('orders', 'orders.order_book_id', '=', 'order_books.id')
                ->join('markets', 'markets.id', '=', 'order_books.market_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw('markets.name, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as kg, COUNT(orders.id) as orders')
                ->groupBy('markets.name')
                ->orderByDesc('kg')
                ->get();

            $topMarkets = $marketRows->take(5)->map(fn ($r) => "{$r->name}: " . number_format($r->kg, 0, ',', '.') . " kg ({$r->orders} order)")->implode('; ');
            $bottomMarkets = $marketRows->sortBy('kg')->take(5)->map(fn ($r) => "{$r->name}: " . number_format($r->kg, 0, ',', '.') . " kg")->implode('; ');

            // 2b. Target Pasar vs Realisasi (%) (mengikuti logika Dashboard/Index.php)
            $schedulesByDay = [];
            foreach (DB::table('sales_schedules')->select('day_of_week', 'market_id')->get() as $sch) {
                $schedulesByDay[(int) $sch->day_of_week][(int) $sch->market_id] = true;
            }

            $targetAgg = DB::table('order_books')
                ->join('orders', 'orders.order_book_id', '=', 'order_books.id')
                ->join('markets', 'markets.id', '=', 'order_books.market_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw('DATE(order_books.book_date) as book_date, order_books.market_id, markets.name as market_name, COALESCE(markets.daily_target_kg, 0) as daily_target_kg, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as actual_kg')
                ->groupByRaw('DATE(order_books.book_date), order_books.market_id, markets.name, markets.daily_target_kg')
                ->get();

            $targetByMarket = [];
            foreach ($targetAgg as $row) {
                $mId = (int) $row->market_id;
                $dow = (int) Carbon::parse($row->book_date)->dayOfWeek;
                if (!empty($schedulesByDay[$dow]) && !isset($schedulesByDay[$dow][$mId])) {
                    continue;
                }
                if (!isset($targetByMarket[$mId])) {
                    $targetByMarket[$mId] = ['name' => $row->market_name, 'target' => 0.0, 'actual' => 0.0];
                }
                $targetByMarket[$mId]['target'] += (float) $row->daily_target_kg;
                $targetByMarket[$mId]['actual'] += (float) $row->actual_kg;
            }

            $totalTargetKg = 0.0;
            $totalTargetActualKg = 0.0;
            $targetEntries = [];
            foreach ($targetByMarket as $tm) {
                $totalTargetKg += $tm['target'];
                $totalTargetActualKg += $tm['actual'];
                $pct = $tm['target'] > 0 ? (($tm['actual'] - $tm['target']) / $tm['target']) * 100 : null;
                $pctStr = $pct !== null ? (($pct >= 0 ? '+' : '') . number_format($pct, 1, ',', '.') . '%') : '-';
                $targetEntries[] = [
                    'sort' => $pct ?? -9999,
                    'text' => "{$tm['name']} {$pctStr} (" . number_format($tm['actual'], 0, ',', '.') . '/' . number_format($tm['target'], 0, ',', '.') . ' kg)',
                ];
            }
            usort($targetEntries, fn ($a, $b) => $a['sort'] <=> $b['sort']);
            $totalTargetPct = $totalTargetKg > 0 ? (($totalTargetActualKg - $totalTargetKg) / $totalTargetKg) * 100 : null;
            $targetOverall = $totalTargetPct !== null ? (($totalTargetPct >= 0 ? '+' : '') . number_format($totalTargetPct, 1, ',', '.') . '%') : '-';
            $targetList = implode('; ', array_column($targetEntries, 'text'));

            // 3. Performa Sales (Semua Sales bulan ini)
            $salesRows = DB::table('order_books')
                ->join('orders', 'orders.order_book_id', '=', 'order_books.id')
                ->leftJoin('employees', 'employees.id', '=', 'order_books.employee_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw("COALESCE(employees.name, 'Tanpa Sales') as name, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as kg, COUNT(orders.id) as orders")
                ->groupByRaw("COALESCE(employees.name, 'Tanpa Sales')")
                ->orderByDesc('kg')
                ->get();

            $salesPerf = $salesRows->take(10)->map(fn ($r) => "{$r->name}: " . number_format($r->kg, 0, ',', '.') . " kg ({$r->orders} order)")->implode('; ');

            // 3b. Top Pelanggan & Pelanggan Tidak Beli Bulan Ini
            $topCustomers = DB::table('orders')
                ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                ->join('customers', 'customers.id', '=', 'orders.customer_id')
                ->leftJoin('markets', 'markets.id', '=', 'customers.market_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw("customers.name, COALESCE(markets.name, '-') as market_name, COUNT(orders.id) as orders, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as kg")
                ->groupBy('customers.id', 'customers.name', 'markets.name')
                ->orderByDesc('kg')
                ->limit(10)
                ->get()
                ->map(fn ($r) => "{$r->name} ({$r->market_name}): " . number_format($r->kg, 0, ',', '.') . " kg ({$r->orders}x)")
                ->implode('; ');

            $activeCustomerIds = DB::table('orders')
                ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->whereNotNull('orders.customer_id')
                ->distinct()
                ->pluck('orders.customer_id');

            $inactiveQuery = DB::table('customers')
                ->leftJoin('markets', 'markets.id', '=', 'customers.market_id')
                ->whereNull('customers.deleted_at')
                ->when($activeCustomerIds->isNotEmpty(), fn ($q) => $q->whereNotIn('customers.id', $activeCustomerIds));

            $inactiveCount = (clone $inactiveQuery)->count();
            $inactiveSample = (clone $inactiveQuery)
                ->selectRaw("customers.name, COALESCE(markets.name, '-') as market_name")
                ->orderBy('markets.name')
                ->orderBy('customers.name')
                ->limit(15)
                ->get()
                ->map(fn ($r) => "{$r->name} ({$r->market_name})")
                ->implode(', ');

            // 4. Kategori & Item Terlaris (Top 10)
            $catRows = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                ->join('items', 'items.id', '=', 'order_items.item_id')
                ->join('item_categories', 'item_categories.id', '=', 'items.item_category_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw('item_categories.name, SUM(order_items.quantity) as qty, SUM(order_items.quantity * items.weight / 1000) as kg')
                ->groupBy('item_categories.name')
                ->orderByDesc('kg')
                ->get();

            $catSummary = $catRows->map(fn ($r) => "{$r->name}: " . number_format($r->kg, 0, ',', '.') . " kg (" . number_format($r->qty, 0, ',', '.') . " pcs)")->implode('; ');

            $topItems = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
                ->join('items', 'items.id', '=', 'order_items.item_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw('items.name, SUM(order_items.quantity) as qty, SUM(order_items.quantity * items.weight / 1000) as kg')
                ->groupBy('items.name')
                ->orderByDesc('kg')
                ->limit(10)
                ->get()
                ->map(fn ($r) => "{$r->name}: " . number_format($r->kg, 0, ',', '.') . " kg (" . number_format($r->qty, 0, ',', '.') . " pcs)")
                ->implode('; ');

            // 5. Produksi BJ vs BB + Merk Bahan Baku Bulan Ini
            $bjKg = (float) DB::table('production_results')
                ->join('productions', 'productions.id', '=', 'production_results.production_id')
                ->join('items', 'items.id', '=', 'production_results.item_id')
                ->whereBetween('productions.date', [$monthStart, $monthEnd])
                ->selectRaw('COALESCE(SUM(production_results.quantity * items.weight / 1000), 0) as kg')
                ->value('kg');

            $bbRows = DB::table('productions')
                ->leftJoin('items as ri', 'ri.id', '=', 'productions.raw_item_id')
                ->whereBetween('productions.date', [$monthStart, $monthEnd])
                ->selectRaw("COALESCE(ri.name, 'Tanpa BB') as name, COALESCE(SUM(productions.raw_quantity * ri.weight / 1000), 0) as kg")
                ->groupByRaw("COALESCE(ri.name, 'Tanpa BB')")
                ->orderByDesc('kg')
                ->get();

            $bbKg = (float) $bbRows->sum('kg');
            $bbList = $bbRows->filter(fn ($r) => $r->kg > 0)->map(fn ($r) => "{$r->name}: " . number_format($r->kg, 0, ',', '.') . " kg")->implode('; ');
            $prodDiff = round($bjKg - $bbKg, 2);

            // 5b. Produksi Petis & Bahan Baku Petis Bulan Ini
            $petisResult = DB::table('petis_productions')
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->selectRaw('COUNT(*) as days, COALESCE(SUM(result_kaleng), 0) as kaleng, COALESCE(SUM(result_refill), 0) as refill, COALESCE(SUM(result_sisa_kg), 0) as sisa_kg')
                ->first();

            $petisCookers = DB::table('petis_production_cookers')
                ->join('petis_productions', 'petis_productions.id', '=', 'petis_production_cookers.petis_production_id')
                ->whereBetween('petis_productions.date', [$monthStart, $monthEnd])
                ->selectRaw('petis_production_cookers.cooker_name, COALESCE(SUM(petis_production_cookers.sessions), 0) as sessions')
                ->groupBy('petis_production_cookers.cooker_name')
                ->orderByDesc('sessions')
                ->get()
                ->map(fn ($r) => "{$r->cooker_name}: {$r->sessions} sesi")
                ->implode('; ');

            $petisRaw = DB::table('petis_raw_material_entries')
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->selectRaw('type, COALESCE(SUM(quantity), 0) as qty')
                ->groupBy('type')
                ->get()
                ->map(fn ($r) => match ($r->type) {
                    'purchase' => 'Pembelian',
                    'usage' => 'Pemakaian',
                    'sale' => 'Penjualan',
                    default => $r->type,
                } . ': ' . number_format((float) $r->qty, 1, ',', '.'))
                ->implode('; ');

            // 6. Pembelian & Penjualan Gudang Bulan Ini
            $purchaseKg = (float) DB::table('stock_mutations')
                ->join('items', 'items.id', '=', 'stock_mutations.item_id')
                ->whereBetween('stock_mutations.mutation_date', [$monthStart, $monthEnd])
                ->where('stock_mutations.type', 'in')
                ->where('stock_mutations.transaction_category', 'Pembelian')
                ->selectRaw('COALESCE(SUM(stock_mutations.quantity * items.weight / 1000), 0) as kg')
                ->value('kg');

            $salesKg = (float) DB::table('daily_sale_items')
                ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
                ->join('items', 'items.id', '=', 'daily_sale_items.item_id')
                ->whereBetween('daily_sales.date', [$monthStart, $monthEnd])
                ->selectRaw('COALESCE(SUM(daily_sale_items.quantity * items.weight / 1000), 0) as kg')
                ->value('kg');

            // 6b. Ringkasan Pengiriman & Retur per Buku Order Bulan Ini
            $batchStats = DB::table('shipment_batches')
                ->join('shipment_plans', 'shipment_plans.id', '=', 'shipment_batches.shipment_plan_id')
                ->join('order_books', 'order_books.id', '=', 'shipment_plans.order_book_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw("COALESCE(shipment_batches.status, 'unknown') as status, COUNT(*) as cnt")
                ->groupBy('shipment_batches.status')
                ->get()
                ->map(fn ($r) => "{$r->status}: {$r->cnt}")
                ->implode(', ');

            $shipItemTotals = DB::table('shipment_plan_items')
                ->join('shipment_plans', 'shipment_plans.id', '=', 'shipment_plan_items.shipment_plan_id')
                ->join('order_books', 'order_books.id', '=', 'shipment_plans.order_book_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->selectRaw('COALESCE(SUM(shipment_plan_items.quantity), 0) as sent_qty, COALESCE(SUM(shipment_plan_items.return_quantity), 0) as ret_qty')
                ->first();

            $petisReturnQty = (float) DB::table('shipment_petis_returns')
                ->join('shipment_plans', 'shipment_plans.id', '=', 'shipment_petis_returns.shipment_plan_id')
                ->join('order_books', 'order_books.id', '=', 'shipment_plans.order_book_id')
                ->whereBetween('order_books.book_date', [$monthStart, $monthEnd])
                ->sum('shipment_petis_returns.quantity');

            $orderBookStats = DB::table('order_books')
                ->whereBetween('book_date', [$monthStart, $monthEnd])
                ->selectRaw("COALESCE(status, 'draft') as status, COUNT(*) as cnt")
                ->groupBy('status')
                ->get()
                ->map(fn ($r) => "{$r->status}: {$r->cnt}")
                ->implode(', ');

            // 7. Selisih Stok Aktif (carry-forward s/d hari ini)
            $diffList = [];
            $pairs = DB::table('stock_opnames')
                ->join('warehouses', 'warehouses.id', '=', 'stock_opnames.warehouse_id')
                ->join('items', 'items.id', '=', 'stock_opnames.item_id')
                ->where('stock_opnames.date', '<=', $monthEnd)
                ->select('stock_opnames.warehouse_id', 'stock_opnames.item_id', 'warehouses.name as wh', 'items.name as item')
                ->distinct()
                ->get();

            foreach ($pairs as $p) {
                $lastOp = DB::table('stock_opnames')
                    ->where('warehouse_id', $p->warehouse_id)
                    ->where('item_id', $p->item_id)
                    ->where('date', '<=', $monthEnd)
                    ->orderByDesc('date')
                    ->value('actual_stock');

                if ($lastOp === null) continue;

                $book = (float) DB::table('stock_mutations')
                    ->where('warehouse_id', $p->warehouse_id)
                    ->where('item_id', $p->item_id)
                    ->where('mutation_date', '<=', $monthEnd)
                    ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN quantity WHEN type = 'out' THEN -quantity ELSE 0 END), 0) as qty")
                    ->value('qty');

                $d = round((float) $lastOp - $book, 2);
                if ($d != 0.0) {
                    $diffList[] = "{$p->item} ({$p->wh}): " . ($d > 0 ? '+' : '') . number_format($d, 0, ',', '.') . " (Buku " . number_format($book, 0, ',', '.') . ", Fisik " . number_format((float) $lastOp, 0, ',', '.') . ")";
                }
            }

            $prevLabel = Carbon::parse($prevStart)->translatedFormat('F Y');
            $sentQty = (float) ($shipItemTotals->sent_qty ?? 0);
            $retQty = (float) ($shipItemTotals->ret_qty ?? 0);

            return implode("\n", [
                "TANGGAL HARI INI: " . Carbon::parse($today)->translatedFormat('d F Y'),
                "PERIODE REKAP: " . Carbon::parse($monthStart)->translatedFormat('F Y'),
                "ORDER HARI INI: " . (int) ($orderToday->cnt ?? 0) . " pesanan, " . number_format((float) ($orderToday->kg ?? 0), 0, ',', '.') . " kg",
                "ORDER BULAN INI: " . (int) ($orderMonth->cnt ?? 0) . " pesanan, " . number_format((float) ($orderMonth->kg ?? 0), 0, ',', '.') . " kg",
                "BULAN LALU ({$prevLabel}): Order " . (int) ($prevOrder->cnt ?? 0) . " (" . number_format((float) ($prevOrder->kg ?? 0), 0, ',', '.') . " kg) | Produksi BJ " . number_format($prevBjKg, 0, ',', '.') . " kg / BB " . number_format($prevBbKg, 0, ',', '.') . " kg | Pembelian " . number_format($prevPurchaseKg, 0, ',', '.') . " kg | Penjualan " . number_format($prevSalesKg, 0, ',', '.') . " kg",
                "TREN HARIAN ORDER BULAN INI (tgl:kg/order): " . ($dailyTrend ?: '-'),
                "STATUS BUKU ORDER: " . ($orderBookStats ?: '-'),
                "PENGIRIMAN & RETUR BULAN INI: Batch (" . ($batchStats ?: 'belum ada') . ") | Muat " . number_format($sentQty, 0, ',', '.') . " pcs | Retur " . number_format($retQty, 0, ',', '.') . " pcs | Retur Petis " . number_format($petisReturnQty, 0, ',', '.') . " pcs",
                "TARGET PASAR TOTAL: {$targetOverall} (" . number_format($totalTargetActualKg, 0, ',', '.') . ' / ' . number_format($totalTargetKg, 0, ',', '.') . " kg)",
                "TARGET PASAR PER PASAR (urutan terendah): " . ($targetList ?: '-'),
                "PERFORMA SALES (BULAN INI): " . ($salesPerf ?: '-'),
                "TOP 5 PASAR (BULAN INI): " . ($topMarkets ?: '-'),
                "BOTTOM 5 PASAR (BULAN INI): " . ($bottomMarkets ?: '-'),
                "TOP 10 PELANGGAN (BULAN INI): " . ($topCustomers ?: '-'),
                "PELANGGAN BELUM BELI BULAN INI: {$inactiveCount} pelanggan" . ($inactiveSample ? " (contoh: {$inactiveSample})" : ''),
                "KATEGORI ITEM TERJUAL: " . ($catSummary ?: '-'),
                "TOP 10 ITEM TERLARIS: " . ($topItems ?: '-'),
                "PRODUKSI BULAN INI: BJ = " . number_format($bjKg, 0, ',', '.') . " kg | BB = " . number_format($bbKg, 0, ',', '.') . " kg | Selisih (BJ-BB) = " . ($prodDiff > 0 ? '+' : '') . number_format($prodDiff, 0, ',', '.') . " kg",
                "MERK BAHAN BAKU DIPAKAI: " . ($bbList ?: '-'),
                "PRODUKSI PETIS BULAN INI: " . (int) ($petisResult->days ?? 0) . " entri | Kaleng: " . number_format((float) ($petisResult->kaleng ?? 0), 0, ',', '.') . " | Refill: " . number_format((float) ($petisResult->refill ?? 0), 0, ',', '.') . " | Sisa: " . number_format((float) ($petisResult->sisa_kg ?? 0), 1, ',', '.') . " kg | Tukang Masak: " . ($petisCookers ?: '-') . " | Bahan Baku Petis: " . ($petisRaw ?: '-'),
                "PEMBELIAN BULAN INI: " . number_format($purchaseKg, 0, ',', '.') . " kg",
                "PENJUALAN GUDANG BULAN INI: " . number_format($salesKg, 0, ',', '.') . " kg",
                "SELISIH STOK AKTIF (GUDANG - BUKU): " . (!empty($diffList) ? implode('; ', $diffList) : 'Tidak ada selisih (0)'),
            ]);
        });
    }

    public function ask(string $question, array $history = []): string
    {
        if (!$this->isEnabled()) {
            return 'Asisten AI sedang nonaktif. Aktifkan dengan mengisi `AI_ENABLED=true` dan `GEMINI_API_KEY` di file `.env`.';
        }

        $snapshot = $this->buildContextSnapshot();
        $systemPrompt = "Kamu adalah Asisten AI internal untuk aplikasi manajemen gudang & distribusi Kafinusa (bahasa Indonesia, ringkas, ramah, langsung ke inti, gunakan format markdown rapi). "
            . "Jawab hanya berdasarkan data real-time di bawah ini. Jika data tidak tersedia di ringkasan, katakan jujur dengan sopan.\n\n"
            . "=== DATA REAL-TIME ===\n{$snapshot}\n======================";

        $contents = [];
        foreach (array_slice($history, -6) as $msg) {
            $contents[] = [
                'role' => $msg['role'] === 'user' ? 'user' : 'model',
                'parts' => [['text' => (string) $msg['text']]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $question]],
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model()}:generateContent?key={$this->apiKey()}";

        try {
            $response = Http::timeout(25)->post($url, [
                'system_instruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.4,
                    'maxOutputTokens' => 768,
                ],
            ]);

            if (!$response->successful()) {
                Log::warning('Gemini API error: ' . $response->status() . ' ' . $response->body());
                return 'Maaf, gagal menghubungi AI (' . $response->status() . '). Cek kuota atau API key Gemini.';
            }

            $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
            return trim((string) ($text ?: 'Tidak ada jawaban dari AI.'));
        } catch (\Throwable $e) {
            Log::error('Gemini API exception: ' . $e->getMessage());
            return 'Terjadi kesalahan koneksi ke AI: ' . $e->getMessage();
        }
    }
}
