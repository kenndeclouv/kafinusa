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
        ];
        
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);
        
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
            $today = now()->format('Y-m-d');
            
            $stats['orders_today'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_orders_today_{$today}_v{$v}", function () use ($today) {
                return OrderBook::whereDate('book_date', $today)->withCount('orders')->get()->sum('orders_count');
            });
            
            $stats['weight_today'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_weight_today_{$today}_v{$v}", function () use ($today) {
                return Order::whereHas('orderBook', function ($q) use ($today) {
                    $q->whereDate('book_date', $today);
                })->sum('total_calculated_weight');
            });
        }

        if ($user->can('productions:read') || $user->can('order_books:read')) {
            $today = now()->format('Y-m-d');
            $stats['production_today_kg'] = \Illuminate\Support\Facades\Cache::rememberForever("stats_production_today_{$today}_v{$v}", function () use ($today) {
                return (float) \Illuminate\Support\Facades\DB::table('production_results')
                    ->join('productions', 'productions.id', '=', 'production_results.production_id')
                    ->join('items', 'items.id', '=', 'production_results.item_id')
                    ->whereDate('productions.date', $today)
                    ->selectRaw('COALESCE(SUM(production_results.quantity * items.weight / 1000), 0) as total_kg')
                    ->value('total_kg');
            });
        }

        return $stats;
    }

    public $timeRange = '7'; // 1, 7, 14, 30, 'all'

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

    #[Computed]
    public function trendData()
    {
        if (!auth()->user()->can('order_books:read')) {
            return [];
        }

        $today = now()->format('Y-m-d');
        $rangeKey = (string) $this->timeRange;
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_trend_{$rangeKey}_{$today}_v{$v}", function () use ($rangeKey, $today) {
            if ($rangeKey === 'all') {
                $minDate = OrderBook::min('book_date');
                $days = $minDate
                    ? min(60, max(7, (int) \Carbon\Carbon::parse($minDate)->diffInDays(now()) + 1))
                    : 30;
            } elseif ($rangeKey === '1') {
                $days = 7; // Minimal 7 hari agar grafik garis tren terbaca
            } else {
                $days = max(2, (int) $rangeKey);
            }

            $startDate = now()->subDays($days - 1)->format('Y-m-d');
            $booksByDate = OrderBook::whereBetween('book_date', [$startDate, $today])
                ->select('id', 'book_date')
                ->get()
                ->groupBy(fn($b) => $b->book_date->format('Y-m-d'));

            $allBookIds = $booksByDate->flatten()->pluck('id');
            $ordersByBook = $allBookIds->isNotEmpty()
                ? Order::whereIn('order_book_id', $allBookIds)
                    ->selectRaw('order_book_id, SUM(total_calculated_weight) as total_weight, COUNT(*) as total_orders')
                    ->groupBy('order_book_id')
                    ->get()
                    ->keyBy('order_book_id')
                : collect();

            $tonnageSeries = [];
            $orderSeries = [];

            for ($i = $days - 1; $i >= 0; $i--) {
                $date = now()->subDays($i)->format('Y-m-d');
                $label = now()->subDays($i)->format('d M');

                $dayBooks = $booksByDate->get($date, collect());
                $weightGrams = 0;
                $ordersCount = 0;

                foreach ($dayBooks as $b) {
                    $agg = $ordersByBook->get($b->id);
                    if ($agg) {
                        $weightGrams += (float) $agg->total_weight;
                        $ordersCount += (int) $agg->total_orders;
                    }
                }

                $tonnageSeries[] = ['label' => $label, 'value' => round($weightGrams / 1000, 2)];
                $orderSeries[] = ['label' => $label, 'value' => $ordersCount * 50];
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
        $rangeKey = (string) $this->timeRange;
        if ($rangeKey !== 'all') {
            $days = max(1, (int) $rangeKey);
            $today = now()->format('Y-m-d');
            if ($days === 1) {
                $query->whereDate('book_date', $today);
            } else {
                $startDate = now()->subDays($days - 1)->format('Y-m-d');
                $query->whereBetween('book_date', [$startDate, $today]);
            }
        }
        return $query;
    }

    #[Computed]
    public function topMarketsData()
    {
        if (!auth()->user()->can('order_books:read')) {
            return [];
        }

        $today = now()->format('Y-m-d');
        $rangeKey = (string) $this->timeRange;
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_top_markets_{$rangeKey}_{$today}_v{$v}", function () {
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

        $today = now()->format('Y-m-d');
        $rangeKey = (string) $this->timeRange;
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_top_sales_{$rangeKey}_{$today}_v{$v}", function () {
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

        $today = now()->format('Y-m-d');
        $rangeKey = (string) $this->timeRange;
        $v = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);

        return \Illuminate\Support\Facades\Cache::rememberForever("dash_top_items_{$rangeKey}_{$today}_v{$v}", function () {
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
    public function myTasks()
    {
        $employeeId = auth()->user()->employee->id ?? 0;
        
        if (!$employeeId) {
            return collect();
        }

        $today = now()->format('Y-m-d');
        $tomorrow = now()->addDay()->format('Y-m-d');
        
        return OrderBook::with(['market'])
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
