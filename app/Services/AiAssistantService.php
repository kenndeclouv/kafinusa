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

            $salesRow = DB::table('daily_sale_items')
                ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
                ->join('items', 'items.id', '=', 'daily_sale_items.item_id')
                ->whereBetween('daily_sales.date', [$monthStart, $monthEnd])
                ->selectRaw('COALESCE(SUM(daily_sale_items.quantity * items.weight / 1000), 0) as muat_kg, COALESCE(SUM(COALESCE(daily_sale_items.return_quantity, 0) * items.weight / 1000), 0) as retur_kg')
                ->first();
            $salesMuatKg = (float) ($salesRow->muat_kg ?? 0);
            $salesReturKg = (float) ($salesRow->retur_kg ?? 0);
            $salesKg = $salesMuatKg - $salesReturKg;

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
                "PENJUALAN GUDANG BULAN INI: Muat " . number_format($salesMuatKg, 0, ',', '.') . " kg | Retur " . number_format($salesReturKg, 0, ',', '.') . " kg | GT Netto " . number_format($salesKg, 0, ',', '.') . " kg",
                "SELISIH STOK AKTIF (GUDANG - BUKU): " . (!empty($diffList) ? implode('; ', $diffList) : 'Tidak ada selisih (0)'),
            ]);
        });
    }

    private function toolCatalog(): string
    {
        return <<<'TOOLS'
DAFTAR TOOL READ-ONLY (jika butuh data detail yang belum ada di ringkasan, balas HANYA 1 JSON valid tanpa teks lain: {"tool":"nama_tool","params":{...}}):
1. query_orders: {"date":"YYYY-MM-DD (opsional)","month":"YYYY-MM (opsional)","market":"nama pasar (opsional)","sales":"nama sales (opsional)"} -> rincian order & tonase per pasar/sales/item.
2. query_daily_sales: {"date":"YYYY-MM-DD (opsional)","month":"YYYY-MM (opsional)","warehouse":"nama gudang (opsional)","market":"nama pasar (opsional)"} -> penjualan gudang: Muat (bruto), Retur Pasar, dan GT (netto) per gudang/pasar/item.
3. query_warehouse_stock: {"warehouse":"nama gudang (opsional)","item":"nama/kode item (opsional)","category":"nama kategori (opsional)"} -> stok gudang saat ini (sistem & fisik) beserta mutasi terakhir.
4. query_purchases: {"date":"YYYY-MM-DD (opsional)","month":"YYYY-MM (opsional)","warehouse":"nama gudang (opsional)"} -> pembelian masuk per gudang & item.
5. query_productions: {"date":"YYYY-MM-DD (opsional)","month":"YYYY-MM (opsional)","warehouse":"nama gudang (opsional)"} -> produksi kemasan (BJ vs BB & bahan baku) per gudang/tim.
6. query_petis: {"date":"YYYY-MM-DD (opsional)","month":"YYYY-MM (opsional)"} -> produksi petis (kaleng, refill, sisa, tukang masak, bahan baku petis).
7. query_customers_inactive: {"market":"nama pasar (opsional)","min_absent":1} -> daftar pelanggan yang belum beli / absen order.
8. query_attendance: {"date":"YYYY-MM-DD (opsional)","month":"YYYY-MM (opsional)","employee":"nama pegawai (opsional)"} -> rekap absensi karyawan (hadir, telat, izin, sakit, alpa).
9. query_competitor_prices: {"competitor":"nama kompetitor (opsional)","item":"nama/kode item (opsional)","market":"nama pasar (opsional)"} -> perbandingan harga kita vs kompetitor beserta selisihnya.
10. query_master_list: {} -> daftar nama semua gudang, pasar, kategori barang, tim, dan pegawai.
TOOLS;
    }

    private function parseToolCall(string $text): ?array
    {
        $clean = trim($text);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $clean, $m)) {
            $clean = trim($m[1]);
        }
        if (!str_starts_with($clean, '{')) {
            if (preg_match('/\{\s*"tool"\s*:\s*"[^"]+".*\}/s', $clean, $m)) {
                $clean = $m[0];
            } else {
                return null;
            }
        }
        $decoded = json_decode($clean, true);
        if (!is_array($decoded) || empty($decoded['tool']) || !is_string($decoded['tool'])) {
            return null;
        }

        return [
            'tool' => $decoded['tool'],
            'params' => is_array($decoded['params'] ?? null) ? $decoded['params'] : [],
        ];
    }

    private function executeTool(string $tool, array $params): string
    {
        $now = now();
        $date = !empty($params['date']) ? Carbon::parse($params['date'])->format('Y-m-d') : null;
        $month = !empty($params['month']) ? $params['month'] : $now->format('Y-m');
        $mStart = Carbon::parse($month . '-01')->startOfMonth()->format('Y-m-d');
        $mEnd = Carbon::parse($month . '-01')->endOfMonth()->format('Y-m-d');

        try {
            return match ($tool) {
                'query_orders' => $this->toolOrders($date, $mStart, $mEnd, $params),
                'query_daily_sales' => $this->toolDailySales($date, $mStart, $mEnd, $params),
                'query_warehouse_stock' => $this->toolWarehouseStock($params),
                'query_purchases' => $this->toolPurchases($date, $mStart, $mEnd, $params),
                'query_productions' => $this->toolProductions($date, $mStart, $mEnd, $params),
                'query_petis' => $this->toolPetis($date, $mStart, $mEnd),
                'query_customers_inactive' => $this->toolCustomersInactive($params),
                'query_attendance' => $this->toolAttendance($date, $mStart, $mEnd, $params),
                'query_competitor_prices' => $this->toolCompetitorPrices($params),
                'query_master_list' => $this->toolMasterList(),
                default => "Tool '{$tool}' tidak dikenal.",
            };
        } catch (\Throwable $e) {
            Log::warning("AI tool {$tool} error: " . $e->getMessage());
            return "Gagal menjalankan {$tool}: " . $e->getMessage();
        }
    }

    private function toolOrders(?string $date, string $mStart, string $mEnd, array $p): string
    {
        $q = DB::table('orders')
            ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
            ->join('markets', 'markets.id', '=', 'order_books.market_id')
            ->leftJoin('employees', 'employees.id', '=', 'order_books.employee_id')
            ->when($date, fn ($q) => $q->whereDate('order_books.book_date', $date))
            ->when(!$date, fn ($q) => $q->whereBetween('order_books.book_date', [$mStart, $mEnd]))
            ->when(!empty($p['market']), fn ($q) => $q->where('markets.name', 'like', '%' . $p['market'] . '%'))
            ->when(!empty($p['sales']), fn ($q) => $q->where('employees.name', 'like', '%' . $p['sales'] . '%'));

        $rows = (clone $q)
            ->selectRaw('DATE(order_books.book_date) as tgl, markets.name as pasar, COALESCE(employees.name, "-") as sales, COUNT(orders.id) as jml, COALESCE(SUM(orders.total_calculated_weight), 0) / 1000 as kg')
            ->groupByRaw('DATE(order_books.book_date), markets.name, employees.name')
            ->orderByDesc('tgl')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) return 'Tidak ada data order pada filter tersebut.';
        return $rows->map(fn ($r) => "{$r->tgl} | {$r->pasar} (Sales: {$r->sales}): {$r->jml} order, " . number_format((float) $r->kg, 1, ',', '.') . ' kg')->implode("\n");
    }

    private function toolDailySales(?string $date, string $mStart, string $mEnd, array $p): string
    {
        $rows = DB::table('daily_sale_items')
            ->join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
            ->join('warehouses', 'warehouses.id', '=', 'daily_sales.warehouse_id')
            ->join('markets', 'markets.id', '=', 'daily_sales.market_id')
            ->join('items', 'items.id', '=', 'daily_sale_items.item_id')
            ->when($date, fn ($q) => $q->whereDate('daily_sales.date', $date))
            ->when(!$date, fn ($q) => $q->whereBetween('daily_sales.date', [$mStart, $mEnd]))
            ->when(!empty($p['warehouse']), fn ($q) => $q->where('warehouses.name', 'like', '%' . $p['warehouse'] . '%'))
            ->when(!empty($p['market']), fn ($q) => $q->where('markets.name', 'like', '%' . $p['market'] . '%'))
            ->selectRaw('warehouses.name as gudang, markets.name as pasar, items.name as item, SUM(daily_sale_items.quantity) as muat, SUM(COALESCE(daily_sale_items.return_quantity, 0)) as retur, SUM(daily_sale_items.quantity - COALESCE(daily_sale_items.return_quantity, 0)) as gt')
            ->groupBy('warehouses.name', 'markets.name', 'items.name')
            ->orderByDesc('gt')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) return 'Tidak ada data penjualan gudang pada filter tersebut.';
        return $rows->map(fn ($r) => "{$r->gudang} -> {$r->pasar} | {$r->item}: Muat " . ($r->muat + 0) . ", Retur " . ($r->retur + 0) . ", GT " . ($r->gt + 0))->implode("\n");
    }

    private function toolWarehouseStock(array $p): string
    {
        $rows = DB::table('warehouse_stocks')
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_stocks.warehouse_id')
            ->join('items', 'items.id', '=', 'warehouse_stocks.item_id')
            ->leftJoin('item_categories', 'item_categories.id', '=', 'items.item_category_id')
            ->when(!empty($p['warehouse']), fn ($q) => $q->where('warehouses.name', 'like', '%' . $p['warehouse'] . '%'))
            ->when(!empty($p['category']), fn ($q) => $q->where('item_categories.name', 'like', '%' . $p['category'] . '%'))
            ->when(!empty($p['item']), fn ($q) => $q->where(fn ($w) => $w->where('items.name', 'like', '%' . $p['item'] . '%')->orWhere('items.code', 'like', '%' . $p['item'] . '%')))
            ->select('warehouses.name as gudang', 'item_categories.name as kat', 'items.name as item', 'items.code', 'warehouse_stocks.current_stock', 'warehouse_stocks.physical_stock')
            ->orderBy('warehouses.name')
            ->orderBy('items.name')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) return 'Tidak ada data stok gudang yang cocok.';
        return $rows->map(fn ($r) => "{$r->gudang} | [{$r->kat}] {$r->item} ({$r->code}): Sistem " . ($r->current_stock + 0) . ", Fisik " . ($r->physical_stock + 0))->implode("\n");
    }

    private function toolPurchases(?string $date, string $mStart, string $mEnd, array $p): string
    {
        $rows = DB::table('stock_mutations')
            ->join('warehouses', 'warehouses.id', '=', 'stock_mutations.warehouse_id')
            ->join('items', 'items.id', '=', 'stock_mutations.item_id')
            ->where('stock_mutations.type', 'in')
            ->where('stock_mutations.transaction_category', 'Pembelian')
            ->when($date, fn ($q) => $q->whereDate('stock_mutations.mutation_date', $date))
            ->when(!$date, fn ($q) => $q->whereBetween('stock_mutations.mutation_date', [$mStart, $mEnd]))
            ->when(!empty($p['warehouse']), fn ($q) => $q->where('warehouses.name', 'like', '%' . $p['warehouse'] . '%'))
            ->selectRaw('DATE(stock_mutations.mutation_date) as tgl, warehouses.name as gudang, items.name as item, SUM(stock_mutations.quantity) as qty, SUM(stock_mutations.quantity * items.weight / 1000) as kg')
            ->groupByRaw('DATE(stock_mutations.mutation_date), warehouses.name, items.name')
            ->orderByDesc('tgl')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) return 'Tidak ada data pembelian pada filter tersebut.';
        return $rows->map(fn ($r) => "{$r->tgl} | {$r->gudang} | {$r->item}: " . ($r->qty + 0) . " (" . number_format((float) $r->kg, 1, ',', '.') . ' kg)')->implode("\n");
    }

    private function toolProductions(?string $date, string $mStart, string $mEnd, array $p): string
    {
        $rows = DB::table('productions')
            ->join('warehouses', 'warehouses.id', '=', 'productions.warehouse_id')
            ->leftJoin('items as ri', 'ri.id', '=', 'productions.raw_item_id')
            ->when($date, fn ($q) => $q->whereDate('productions.date', $date))
            ->when(!$date, fn ($q) => $q->whereBetween('productions.date', [$mStart, $mEnd]))
            ->when(!empty($p['warehouse']), fn ($q) => $q->where('warehouses.name', 'like', '%' . $p['warehouse'] . '%'))
            ->selectRaw('DATE(productions.date) as tgl, warehouses.name as gudang, COALESCE(productions.team_name, "-") as tim, COALESCE(ri.name, "-") as bb, SUM(productions.raw_quantity) as bb_qty')
            ->groupByRaw('DATE(productions.date), warehouses.name, productions.team_name, ri.name')
            ->orderByDesc('tgl')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) return 'Tidak ada data produksi pada filter tersebut.';
        return $rows->map(fn ($r) => "{$r->tgl} | {$r->gudang} (Tim: {$r->tim}) | BB: {$r->bb} (" . ($r->bb_qty + 0) . ')')->implode("\n");
    }

    private function toolPetis(?string $date, string $mStart, string $mEnd): string
    {
        $rows = DB::table('petis_productions')
            ->when($date, fn ($q) => $q->whereDate('date', $date))
            ->when(!$date, fn ($q) => $q->whereBetween('date', [$mStart, $mEnd]))
            ->selectRaw('DATE(date) as tgl, COALESCE(SUM(result_kaleng), 0) as kaleng, COALESCE(SUM(result_refill), 0) as refill, COALESCE(SUM(result_sisa_kg), 0) as sisa')
            ->groupByRaw('DATE(date)')
            ->orderByDesc('tgl')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) return 'Tidak ada data produksi petis pada filter tersebut.';
        return $rows->map(fn ($r) => "{$r->tgl} | Kaleng: " . ($r->kaleng + 0) . ", Refill: " . ($r->refill + 0) . ", Sisa: " . ($r->sisa + 0) . ' kg')->implode("\n");
    }

    private function toolCustomersInactive(array $p): string
    {
        $now = now();
        $mStart = $now->copy()->startOfMonth()->format('Y-m-d');
        $mEnd = $now->copy()->endOfMonth()->format('Y-m-d');

        $activeIds = DB::table('orders')
            ->join('order_books', 'order_books.id', '=', 'orders.order_book_id')
            ->whereBetween('order_books.book_date', [$mStart, $mEnd])
            ->whereNotNull('orders.customer_id')
            ->distinct()
            ->pluck('orders.customer_id');

        $rows = DB::table('customers')
            ->leftJoin('markets', 'markets.id', '=', 'customers.market_id')
            ->whereNull('customers.deleted_at')
            ->when($activeIds->isNotEmpty(), fn ($q) => $q->whereNotIn('customers.id', $activeIds))
            ->when(!empty($p['market']), fn ($q) => $q->where('markets.name', 'like', '%' . $p['market'] . '%'))
            ->selectRaw("customers.name, COALESCE(markets.name, '-') as pasar, customers.phone")
            ->orderBy('markets.name')
            ->orderBy('customers.name')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) return 'Tidak ada pelanggan belum beli pada filter tersebut.';
        return $rows->map(fn ($r) => "{$r->name} ({$r->pasar})" . ($r->phone ? " [{$r->phone}]" : ''))->implode("\n");
    }

    private function toolAttendance(?string $date, string $mStart, string $mEnd, array $p): string
    {
        $rows = DB::table('attendances')
            ->join('employees', 'employees.id', '=', 'attendances.employee_id')
            ->when($date, fn ($q) => $q->whereDate('attendances.date', $date))
            ->when(!$date, fn ($q) => $q->whereBetween('attendances.date', [$mStart, $mEnd]))
            ->when(!empty($p['employee']), fn ($q) => $q->where('employees.name', 'like', '%' . $p['employee'] . '%'))
            ->selectRaw('employees.name, attendances.status, COUNT(*) as jml')
            ->groupBy('employees.name', 'attendances.status')
            ->orderBy('employees.name')
            ->limit(30)
            ->get();

        if ($rows->isEmpty()) return 'Tidak ada data absensi pada filter tersebut.';
        return $rows->map(fn ($r) => "{$r->name}: {$r->status} = {$r->jml}x")->implode("\n");
    }

    private function toolCompetitorPrices(array $p): string
    {
        $rows = DB::table('competitor_prices')
            ->join('competitors', 'competitors.id', '=', 'competitor_prices.competitor_id')
            ->join('items', 'items.id', '=', 'competitor_prices.item_id')
            ->leftJoin('markets', 'markets.id', '=', 'competitor_prices.market_id')
            ->when(!empty($p['competitor']), fn ($q) => $q->where('competitors.name', 'like', '%' . $p['competitor'] . '%'))
            ->when(!empty($p['market']), fn ($q) => $q->where('markets.name', 'like', '%' . $p['market'] . '%'))
            ->when(!empty($p['item']), fn ($q) => $q->where(fn ($w) => $w->where('items.name', 'like', '%' . $p['item'] . '%')->orWhere('items.code', 'like', '%' . $p['item'] . '%')))
            ->select('competitors.name as komp', 'items.name as item', 'items.prices as harga_kita_json', 'competitor_prices.price as harga_komp', 'markets.name as pasar')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) return 'Belum ada data harga kompetitor yang cocok.';
        return $rows->map(function ($r) {
            $prices = json_decode((string) $r->harga_kita_json, true);
            $kita = is_array($prices) ? (int) reset($prices) : 0;
            $komp = (int) $r->harga_komp;
            $pasar = $r->pasar ?: 'Semua Pasar';
            if ($kita > 0) {
                $diff = $kita - $komp;
                return "{$r->komp} ({$pasar}) | {$r->item}: Kita Rp" . number_format($kita, 0, ',', '.') . ' vs Komp Rp' . number_format($komp, 0, ',', '.') . ' (Selisih ' . ($diff >= 0 ? '+' : '') . number_format($diff, 0, ',', '.') . ')';
            }
            return "{$r->komp} ({$pasar}) | {$r->item}: Komp Rp" . number_format($komp, 0, ',', '.');
        })->implode("\n");
    }

    private function toolMasterList(): string
    {
        $wh = DB::table('warehouses')->orderBy('name')->pluck('name')->implode(', ');
        $mk = DB::table('markets')->orderBy('name')->pluck('name')->implode(', ');
        $cat = DB::table('item_categories')->orderBy('name')->pluck('name')->implode(', ');
        $tm = DB::table('teams')->orderBy('name')->pluck('name')->implode(', ');
        $emp = DB::table('employees')->orderBy('name')->pluck('name')->implode(', ');

        return "GUDANG: {$wh}\nPASAR: {$mk}\nKATEGORI: {$cat}\nTIM: {$tm}\nPEGAWAI: {$emp}";
    }

    private function callGemini(string $systemPrompt, array $contents, int $maxTokens = 768): array
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model()}:generateContent?key={$this->apiKey()}";

        $response = Http::timeout(25)->post($url, [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.35,
                'maxOutputTokens' => $maxTokens,
            ],
        ]);

        if (!$response->successful()) {
            Log::warning('Gemini API error: ' . $response->status() . ' ' . $response->body());
            return ['ok' => false, 'text' => 'Maaf, gagal menghubungi AI (' . $response->status() . '). Cek kuota atau API key Gemini.'];
        }

        $text = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));
        return ['ok' => true, 'text' => $text ?: 'Tidak ada jawaban dari AI.'];
    }

    private function moduleDirectory(): string
    {
        return implode("\n", [
            'DAFTAR HALAMAN APLIKASI (WAJIB salin persis sebagai markdown link `[Nama](/path)`, JANGAN hanya menulis nama tanpa URL):',
            '- [Buku Order](/order-books) | [Target Pasar](/market-targets)',
            '- [Penjualan Harian](/daily-sales) | [Penjualan Global](/daily-sales/global)',
            '- [Stok Gudang](/stock-opnames) | [Mutasi Stok](/stock-mutations)',
            '- [Pembelian Harian](/purchases) | [Produksi Kemasan](/productions)',
            '- [Produksi Petis](/petis/cookings) | [Bahan Baku Petis](/petis/raw-materials)',
            '- [Pelanggan](/customers) | [Absensi Karyawan](/attendances) | [Harga Kompetitor](/competitor-prices)',
            '- [Rekap Penjualan](/reports/daily-recap) | [Sirkulasi Stok](/reports/stock-circulation) | [Rekap Produksi](/reports/daily-production) | [Rekap Petis](/reports/petis-recap)',
        ]);
    }

    private function prefetchContextForQuestion(string $question): string
    {
        $q = mb_strtolower($question);
        $params = [];

        if (str_contains($q, 'hari ini')) {
            $params['date'] = now()->format('Y-m-d');
        } elseif (str_contains($q, 'kemarin')) {
            $params['date'] = now()->subDay()->format('Y-m-d');
        } elseif (preg_match('/\b(20\d{2}-\d{2}-\d{2})\b/', $q, $m)) {
            $params['date'] = $m[1];
        } elseif (preg_match('/\b(?:tgl|tanggal)\s+(\d{1,2})\b/', $q, $m)) {
            $day = max(1, min(31, (int) $m[1]));
            $params['date'] = now()->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
        }

        // Cocokkan nama gudang & pasar bila disebut di pertanyaan
        foreach (DB::table('warehouses')->pluck('name') as $whName) {
            if (str_contains($q, mb_strtolower($whName))) {
                $params['warehouse'] = $whName;
                break;
            }
        }
        foreach (DB::table('markets')->pluck('name') as $mkName) {
            if (str_contains($q, mb_strtolower($mkName))) {
                $params['market'] = $mkName;
                break;
            }
        }

        $chunks = [];
        $run = function (string $tool) use (&$chunks, $params) {
            $out = $this->executeTool($tool, $params);
            if ($out !== '') {
                $chunks[] = "[PREFETCH {$tool}]:\n{$out}";
            }
        };

        if (preg_match('/\b(stok|opname|fisik|mutasi|gudang)\b/u', $q)) {
            $run('query_warehouse_stock');
        }
        if (preg_match('/\b(penjualan|muat|retur|gt|bruto|netto|global)\b/u', $q)) {
            $run('query_daily_sales');
        }
        if (preg_match('/\b(order|pesanan|tonase|buku order)\b/u', $q) || !empty($params['market'])) {
            $run('query_orders');
        }
        if (preg_match('/\b(beli|pembelian)\b/u', $q)) {
            $run('query_purchases');
        }
        if (preg_match('/\b(produksi|bj|bb|kemasan|tim)\b/u', $q)) {
            $run('query_productions');
        }
        if (preg_match('/\b(petis|kaleng|refill|koki|masak)\b/u', $q)) {
            $run('query_petis');
        }
        if (preg_match('/\b(pelanggan|customer|belum beli|tidak beli)\b/u', $q)) {
            $run('query_customers_inactive');
        }
        if (preg_match('/\b(absen|absensi|hadir|izin|sakit|alpa|telat|karyawan|pegawai)\b/u', $q)) {
            $run('query_attendance');
        }
        if (preg_match('/\b(kompetitor|saingan|banding harga|harga)\b/u', $q)) {
            $run('query_competitor_prices');
        }

        return implode("\n\n", array_slice($chunks, 0, 3));
    }

    public function ask(string $question, array $history = []): string
    {
        if (!$this->isEnabled()) {
            return 'Asisten AI sedang nonaktif. Aktifkan dengan mengisi `AI_ENABLED=true` dan `GEMINI_API_KEY` di file `.env`.';
        }

        $snapshot = $this->buildContextSnapshot();
        $tools = $this->toolCatalog();
        $pages = $this->moduleDirectory();
        $prefetched = $this->prefetchContextForQuestion($question);

        $systemPrompt = "Kamu adalah Asisten AI internal untuk aplikasi manajemen gudang & distribusi Kafinusa (bahasa Indonesia, ringkas, ramah, langsung ke inti, gunakan format markdown rapi).\n"
            . "ATURAN PENTING:\n"
            . "1. Jawab HANYA berdasarkan DATA RINGKAS REAL-TIME dan DATA DETAIL TERKAIT di bawah ini. Jangan pernah mengarang angka.\n"
            . "2. Jika data yang dibutuhkan sudah ada di ringkasan atau prefetch, LANGSUNG jawab tanpa memanggil tool.\n"
            . "3. Jika masih butuh data spesifik lain yang belum ada di bawah, balas HANYA 1 JSON valid: {\"tool\":\"nama_tool\",\"params\":{...}}.\n"
            . "4. Selalu sertakan 1-3 link halaman sumber data yang relevan di akhir jawaban memakai format markdown clickable link persis dari daftar (contoh: `[Buku Order](/order-books)`), JANGAN tulis teks biasa tanpa `(/path)`.\n\n"
            . "{$pages}\n\n"
            . "{$tools}\n\n"
            . "=== DATA RINGKAS REAL-TIME ===\n{$snapshot}\n=============================="
            . ($prefetched !== '' ? "\n\n=== DATA DETAIL TERKAIT (PRE-FETCHED) ===\n{$prefetched}\n=========================================" : '');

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

        try {
            for ($hop = 0; $hop < 3; $hop++) {
                $res = $this->callGemini($systemPrompt, $contents, $hop === 2 ? 900 : 768);
                if (!$res['ok']) {
                    return $res['text'];
                }

                $toolCall = $this->parseToolCall($res['text']);
                if (!$toolCall) {
                    return $res['text'];
                }

                $toolOutput = $this->executeTool($toolCall['tool'], $toolCall['params']);
                $contents[] = ['role' => 'model', 'parts' => [['text' => $res['text']]]];
                $contents[] = [
                    'role' => 'user',
                    'parts' => [[
                        'text' => "[HASIL TOOL {$toolCall['tool']}]:\n{$toolOutput}\n\n"
                            . ($hop === 2
                                ? 'Sekarang berikan jawaban akhir yang jelas dan ringkas untuk user berdasarkan data di atas.'
                                : 'Gunakan data di atas untuk menjawab user dengan jelas & ringkas, atau panggil 1 tool lagi jika masih kurang.'),
                    ]],
                ];
            }

            $final = $this->callGemini($systemPrompt, $contents, 900);
            return $final['text'];
        } catch (\Throwable $e) {
            Log::error('Gemini API exception: ' . $e->getMessage());
            return 'Terjadi kesalahan koneksi ke AI: ' . $e->getMessage();
        }
    }
}
