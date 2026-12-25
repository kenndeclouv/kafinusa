<?php

namespace App\Livewire\StockMutations;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\StockMutation;
use App\Models\StockOpname;
use App\Models\StockOpnameConfirmation;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use App\Traits\SortsReportCategories;

class Show extends Component
{
    use WithPagination, SortsReportCategories;

    public ?Warehouse $warehouse = null;
    public bool $isGlobal = false;

    // Navigation & Tabs
    #[Url]
    public string $activeTab = 'monthly'; // 'monthly' | 'ledger'
    #[Url]
    public string $monthlyMode = 'matrix_in'; // 'matrix_in' | 'matrix_out' | 'matrix_book' | 'matrix_opname' | 'matrix_diff' | 'rekap_item'
    #[Url]
    public ?int $selectedItemId = null; // for 'rekap_item' mode

    // Filters
    #[Url]
    public string $selectedDate = '';
    #[Url]
    public string $selectedMonth = '';
    #[Url]
    public ?int $selectedCategoryId = null;
    #[Url]
    public string $search = '';

    // Inputs for Daily Movements & Opname
    public array $dailyIn = [];      // [item_id => int|string]
    public array $dailyOut = [];     // [item_id => int|string]
    public array $dailyOpnames = []; // [item_id => actual_stock]
    public array $dailyNotes = [];   // [item_id => note]

    // Inputs for Monthly Matrix Quick-Edit
    public array $matrixOpnames = [];   // ["{$day}_{$itemId}" => actual_stock]
    public array $matrixInInputs = [];  // ["{$day}_{$itemId}" => int|string]
    public array $matrixOutInputs = []; // ["{$day}_{$itemId}" => int|string]

    // Form fields for Manual Mutation Modal
    public $item_id;
    public $step = 1;
    public $type = 'in';
    public $quantity = null;
    public $physical_quantity = null;
    public $notes = '';
    public $mutation_date;
    public $sender_name;
    public $transaction_category;

    // Edit manual mutation modal state
    public ?int $editingMutationId = null;
    public string $editMutationDate = '';
    public $editQuantity = null;
    public string $editNotes = '';

    public function mount($warehouse = null)
    {
        abort_unless(
            auth()->user() && auth()->user()->can('stock_mutations:read'),
            403
        );

        if ($warehouse === null || $warehouse === 'global') {
            abort_unless(
                auth()->user()->can('stock_mutations:read-global'),
                403,
                'Anda tidak memiliki akses ke stok global semua gudang.'
            );
            $this->isGlobal = true;
            $this->warehouse = null;
        } else {
            $resolvedWarehouse = $warehouse instanceof Warehouse ? $warehouse : Warehouse::findOrFail($warehouse);

            // Checker biasa hanya boleh akses gudangnya sendiri (kepala_checker & superadmin bebas)
            if (
                auth()->user()->hasRole('checker') &&
                !auth()->user()->hasRole('kepala_checker') &&
                !auth()->user()->hasRole('superadmin')
            ) {
                abort_if(
                    auth()->user()->warehouse_id !== $resolvedWarehouse->id,
                    403,
                    'Anda hanya dapat mengakses gudang yang di-assign ke akun Anda.'
                );
            }

            $this->warehouse = $resolvedWarehouse;
            $this->isGlobal = false;
        }
        if ($this->activeTab === 'daily') {
            $this->activeTab = 'monthly';
        }
        if (empty($this->selectedDate)) {
            $this->selectedDate = Carbon::today()->format('Y-m-d');
        }
        if (empty($this->selectedMonth)) {
            $this->selectedMonth = Carbon::today()->format('Y-m');
        }

        // Default category: pick TNE (category 2) or first available
        if (empty($this->selectedCategoryId)) {
            $defaultCat = ItemCategory::where('name', 'like', '%TNE%')->first()
                ?? ItemCategory::orderBy('id')->first();
            $this->selectedCategoryId = $defaultCat?->id;
        }

        $this->loadDailyOpnames();
        $this->loadMatrixData();
    }

    protected function scopeWarehouse($query)
    {
        return $this->isGlobal ? $query : $query->where('warehouse_id', $this->warehouse->id);
    }

    protected function isDateLockedForUser(string $date): bool
    {
        if ($this->isGlobal || !$this->warehouse || !$this->selectedCategoryId || !$date) {
            return false;
        }

        if (auth()->user()?->can('stock_mutations:adjustment')) {
            return false;
        }

        return StockOpnameConfirmation::where('warehouse_id', $this->warehouse->id)
            ->where('item_category_id', $this->selectedCategoryId)
            ->whereDate('date', $date)
            ->exists();
    }

    #[Computed]
    public function dailyConfirmation(): ?StockOpnameConfirmation
    {
        if ($this->isGlobal || !$this->warehouse || !$this->selectedCategoryId || !$this->selectedDate) {
            return null;
        }

        return StockOpnameConfirmation::where('warehouse_id', $this->warehouse->id)
            ->where('item_category_id', $this->selectedCategoryId)
            ->whereDate('date', $this->selectedDate)
            ->with('confirmedBy')
            ->first();
    }

    #[Computed]
    public function isDailyLocked(): bool
    {
        if ($this->isGlobal) {
            return true;
        }

        if (auth()->user()?->can('stock_mutations:adjustment')) {
            return false;
        }

        return (bool) $this->dailyConfirmation;
    }

    #[Computed]
    public function globalDailyStatuses(): array
    {
        if (!$this->isGlobal || !$this->selectedCategoryId || !$this->selectedDate) {
            return [];
        }

        $warehouses = Warehouse::orderBy('name')->get();
        $confirmations = StockOpnameConfirmation::where('item_category_id', $this->selectedCategoryId)
            ->whereDate('date', $this->selectedDate)
            ->with('confirmedBy')
            ->get()
            ->keyBy('warehouse_id');

        return $warehouses->map(function ($wh) use ($confirmations) {
            $conf = $confirmations->get($wh->id);
            return [
                'warehouse' => $wh,
                'confirmed' => (bool) $conf,
                'confirmed_at' => $conf?->confirmed_at,
                'confirmed_by' => $conf?->confirmedBy?->name,
            ];
        })->all();
    }

    public function confirmDailyCount(): void
    {
        if ($this->isGlobal || !$this->warehouse || !$this->selectedCategoryId || !$this->selectedDate) {
            return;
        }

        Gate::authorize('stock_mutations:create');

        // Pastikan seluruh input di layar tersimpan sebelum dikunci
        $items = Item::where('item_category_id', $this->selectedCategoryId)->get();
        foreach ($items as $item) {
            $this->saveSingleItemDaily($item->id);
        }

        StockOpnameConfirmation::updateOrCreate(
            [
                'warehouse_id' => $this->warehouse->id,
                'item_category_id' => $this->selectedCategoryId,
                'date' => $this->selectedDate,
            ],
            [
                'confirmed_by_id' => auth()->id(),
                'confirmed_at' => now(),
            ]
        );

        unset($this->dailyConfirmation, $this->isDailyLocked);

        Flux::modal('confirm-daily-opname-modal')->close();
        Flux::toast(
            heading: 'Selesai Hitung',
            text: "Penghitungan stok tanggal {$this->selectedDate} telah dikonfirmasi selesai & dikunci.",
            variant: 'success'
        );
    }

    public function unlockDailyCount(): void
    {
        if ($this->isGlobal || !$this->warehouse || !$this->selectedCategoryId || !$this->selectedDate) {
            return;
        }

        Gate::authorize('stock_mutations:adjustment');

        StockOpnameConfirmation::where('warehouse_id', $this->warehouse->id)
            ->where('item_category_id', $this->selectedCategoryId)
            ->whereDate('date', $this->selectedDate)
            ->delete();

        unset($this->dailyConfirmation, $this->isDailyLocked);

        Flux::toast(
            heading: 'Kunci Dibuka',
            text: "Penghitungan stok tanggal {$this->selectedDate} dibuka kembali untuk edit.",
            variant: 'info'
        );
    }

    public function updatedSelectedDate()
    {
        if (!empty($this->selectedDate)) {
            $this->selectedMonth = substr((string) $this->selectedDate, 0, 7);
        }
        $this->loadDailyOpnames();
        unset($this->monthlyCirculationData);
    }

    public function updatedSelectedCategoryId()
    {
        $this->resetPage();
        $this->selectedItemId = null;
        $this->loadDailyOpnames();
        $this->loadMatrixData();
    }

    public function updatedSelectedMonth()
    {
        $this->loadMatrixData();
    }

    public function updatedMonthlyMode()
    {
        $this->loadMatrixData();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedDailyIn($value, $itemId)
    {
        $this->saveSingleItemDaily((int) $itemId);
    }

    public function updatedDailyOut($value, $itemId)
    {
        $this->saveSingleItemDaily((int) $itemId);
    }

    public function updatedDailyOpnames($value, $itemId)
    {
        $this->saveSingleItemDaily((int) $itemId);
    }

    public function updatedDailyNotes($value, $itemId)
    {
        $this->saveSingleItemDaily((int) $itemId);
    }

    public function updatedMatrixOpnames($value, $key)
    {
        $this->saveSingleMatrixOpname((string) $key, $value);
    }

    public function updatedMatrixInInputs($value, $key)
    {
        $this->saveSingleMatrixIn((string) $key, $value);
    }

    public function updatedMatrixOutInputs($value, $key)
    {
        $this->saveSingleMatrixOut((string) $key, $value);
    }

    public function setQuickDate(string $type): void
    {
        if ($type === 'today') {
            $this->selectedDate = Carbon::today()->format('Y-m-d');
        } elseif ($type === 'yesterday') {
            $this->selectedDate = Carbon::yesterday()->format('Y-m-d');
        }
        $this->loadDailyOpnames();
    }

    #[Computed]
    public function categories()
    {
        return ItemCategory::orderBy('id')->get();
    }

    #[Computed]
    public function categoriesOptions(): array
    {
        return ItemCategory::orderBy('id')->pluck('name', 'id')->toArray();
    }

    #[Computed]
    public function itemOptions(): array
    {
        return Item::orderBy('name')
            ->get()
            ->mapWithKeys(fn($item) => [$item->id => "{$item->name} ({$item->code})"])
            ->toArray();
    }

    #[Computed]
    public function mutationTypeOptions(): array
    {
        return [
            'in' => 'Barang Masuk (IN)',
            'out' => 'Barang Keluar (OUT)',
            'adjustment' => 'Koreksi Stok (ADJUSTMENT)',
        ];
    }

    #[Computed]
    public function currentCategory()
    {
        return ItemCategory::find($this->selectedCategoryId);
    }

    #[Computed]
    public function currentItems()
    {
        $query = Item::query();
        if ($this->selectedCategoryId) {
            $query->where('item_category_id', $this->selectedCategoryId);
        }
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%");
            });
        }
        $items = $query->get();
        if ($this->currentCategory) {
            return $this->sortItems($items, $this->currentCategory->name);
        }
        return $items->sortBy('name');
    }

    /**
     * Memuat mutasi dan opname harian yang tersimpan di database untuk tanggal terpilih
     */
    public function loadDailyOpnames(): void
    {
        $this->dailyIn = [];
        $this->dailyOut = [];
        $this->dailyOpnames = [];
        $this->dailyNotes = [];

        if (!$this->selectedDate || !$this->selectedCategoryId) {
            return;
        }

        $items = Item::where('item_category_id', $this->selectedCategoryId)->get();
        if ($items->isEmpty()) {
            return;
        }

        $itemIds = $items->pluck('id')->toArray();

        // 1. Ambil mutasi masuk & keluar hari ini dari database (kecuali penyesuaian opname)
        $selectedDateStart = Carbon::parse($this->selectedDate)->startOfDay();
        $selectedDateEnd = Carbon::parse($this->selectedDate)->endOfDay();

        $todayMutations = $this->scopeWarehouse(StockMutation::query())
            ->whereIn('item_id', $itemIds)
            ->where(function ($q) {
                $q->whereNull('reference_type')
                  ->orWhere('reference_type', '!=', StockOpname::class);
            })
            ->where(function ($q) use ($selectedDateStart, $selectedDateEnd) {
                $q->where('mutation_date', $this->selectedDate)
                  ->orWhere(function ($sub) use ($selectedDateStart, $selectedDateEnd) {
                      $sub->whereNull('mutation_date')
                          ->whereBetween('created_at', [$selectedDateStart, $selectedDateEnd]);
                  });
            })
            ->selectRaw('item_id, type, SUM(quantity) as total_qty')
            ->groupBy('item_id', 'type')
            ->get();

        foreach ($items as $item) {
            $inQty = (int) ($todayMutations->where('item_id', $item->id)->where('type', 'in')->first()?->total_qty ?? 0);
            $outQty = (int) ($todayMutations->where('item_id', $item->id)->where('type', 'out')->first()?->total_qty ?? 0);

            $this->dailyIn[$item->id] = $inQty > 0 ? $inQty : '';
            $this->dailyOut[$item->id] = $outQty > 0 ? $outQty : '';
        }

        // 2. Ambil opname fisik hari ini dari database
        if ($this->isGlobal) {
            $opnames = StockOpname::where('date', $this->selectedDate)
                ->whereIn('item_id', $itemIds)
                ->selectRaw('item_id, SUM(actual_stock) as actual_stock')
                ->groupBy('item_id')
                ->get()
                ->keyBy('item_id');
        } else {
            $opnames = StockOpname::where('warehouse_id', $this->warehouse->id)
                ->where('date', $this->selectedDate)
                ->whereIn('item_id', $itemIds)
                ->get()
                ->keyBy('item_id');
        }

        foreach ($items as $item) {
            if ($opnames->has($item->id)) {
                $rec = $opnames[$item->id];
                $this->dailyOpnames[$item->id] = (float) $rec->actual_stock;
                $this->dailyNotes[$item->id] = $rec->notes ?? '';
            } else {
                $this->dailyOpnames[$item->id] = '';
                $this->dailyNotes[$item->id] = '';
            }
        }
    }

    /**
     * Menghitung kalkulasi data harian: Stok Kemarin, Masuk, Keluar, Stok Buku, Stok Nyata, Selisih
     */
    #[Computed]
    public function dailyData(): array
    {
        $items = $this->currentItems;
        if ($items->isEmpty() || !$this->selectedDate) {
            return [];
        }

        $itemIds = $items->pluck('id')->toArray();

        // 1. Ambil stok awal / saldo kumulatif sebelum hari ini
        $selectedDateStart = Carbon::parse($this->selectedDate)->startOfDay();
        $stockBefore = $this->scopeWarehouse(StockMutation::query())
            ->whereIn('item_id', $itemIds)
            ->where(function ($q) use ($selectedDateStart) {
                $q->where('mutation_date', '<', $this->selectedDate)
                  ->orWhere(function ($sub) use ($selectedDateStart) {
                      $sub->whereNull('mutation_date')
                          ->where('created_at', '<', $selectedDateStart);
                  });
            })
            ->selectRaw('item_id, SUM(CASE WHEN type = "in" THEN quantity ELSE -quantity END) as balance')
            ->groupBy('item_id')
            ->pluck('balance', 'item_id')
            ->toArray();

        // 2. Susun baris per item dengan nilai reaktif dari dailyIn & dailyOut
        $rows = [];
        $totalSystemPieces = 0;
        $totalActualPieces = 0;
        $totalDiffPieces = 0;
        $totalWeightKg = 0;

        foreach ($items as $item) {
            $prev = (int) ($stockBefore[$item->id] ?? 0);

            $inVal = $this->dailyIn[$item->id] ?? '';
            $in = ($inVal !== '' && $inVal !== null) ? (int) $inVal : 0;

            $outVal = $this->dailyOut[$item->id] ?? '';
            $out = ($outVal !== '' && $outVal !== null) ? (int) $outVal : 0;

            $book = $prev + $in - $out;

            $actualVal = $this->dailyOpnames[$item->id] ?? '';
            $actual = ($actualVal !== '' && $actualVal !== null) ? (float) $actualVal : null;
            $diff = ($actual !== null) ? ($actual - $book) : null;

            $rows[] = [
                'item' => $item,
                'stok_awal' => $prev,
                'masuk' => $in,
                'keluar' => $out,
                'stok_buku' => $book,
                'stok_nyata' => $actual,
                'selisih' => $diff,
                'notes' => $this->dailyNotes[$item->id] ?? '',
                'weight_kg' => ($book * ($item->weight ?: 1000)) / 1000,
            ];

            $totalSystemPieces += $book;
            if ($actual !== null) {
                $totalActualPieces += $actual;
                $totalDiffPieces += $diff;
            }
            $totalWeightKg += ($book * ($item->weight ?: 1000)) / 1000;
        }

        return [
            'rows' => $rows,
            'summary' => [
                'total_system' => $totalSystemPieces,
                'total_actual' => $totalActualPieces,
                'total_diff' => $totalDiffPieces,
                'total_weight_kg' => $totalWeightKg,
            ]
        ];
    }

    /**
     * Fitur kemudahan: Isi semua input Stok Nyata sesuai dengan Stok Buku dan otomatis disimpan
     */
    public function fillAllWithSystemStock(): void
    {
        if ($this->isGlobal) return;
        if ($this->isDailyLocked) {
            Flux::toast(heading: 'Terkunci', text: 'Data tanggal ini sudah dikonfirmasi selesai hitung.', variant: 'danger');
            return;
        }
        Gate::authorize('stock_mutations:create');

        $daily = $this->dailyData;
        foreach ($daily['rows'] ?? [] as $row) {
            $itemId = $row['item']->id;
            $this->dailyOpnames[$itemId] = $row['stok_buku'];
            $this->saveSingleItemDaily($itemId);
        }

        Flux::toast(
            heading: 'Tersalin & Tersimpan',
            text: 'Nilai Stok Buku telah disalin ke kolom Stok Nyata dan otomatis disimpan.',
            variant: 'info'
        );
    }

    /**
     * Menyimpan perubahan satu baris barang (IN, OUT, Opname, Catatan) secara real-time & atomik
     */
    public function saveSingleItemDaily(int $itemId): void
    {
        if ($this->isGlobal || !auth()->user()?->can('stock_mutations:create')) {
            return;
        }

        if (!$this->selectedDate || $this->isDateLockedForUser($this->selectedDate)) {
            return;
        }

        $item = Item::find($itemId);
        if (!$item) {
            return;
        }

        try {
            DB::transaction(function () use ($item) {
                $isToday = ($this->selectedDate === Carbon::today()->format('Y-m-d'));

                // 0. Ambil saldo sebelum hari ini
                $selectedDateStart = Carbon::parse($this->selectedDate)->startOfDay();
                $prev = (int) (StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', $item->id)
                    ->where(function ($q) use ($selectedDateStart) {
                        $q->where('mutation_date', '<', $this->selectedDate)
                          ->orWhere(function ($sub) use ($selectedDateStart) {
                              $sub->whereNull('mutation_date')
                                  ->where('created_at', '<', $selectedDateStart);
                          });
                    })
                    ->selectRaw('SUM(CASE WHEN type = "in" THEN quantity ELSE -quantity END) as balance')
                    ->value('balance') ?? 0);

                // 1. Sinkronisasi Mutasi Masuk (IN)
                $inVal = $this->dailyIn[$item->id] ?? '';
                $desiredIn = ($inVal !== '' && $inVal !== null) ? max(0, (int) $inVal) : 0;

                $otherIn = (int) StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', $item->id)
                    ->where('mutation_date', $this->selectedDate)
                    ->where(function ($q) {
                        $q->whereNull('transaction_category')
                          ->orWhereNotIn('transaction_category', ['Input Masuk Harian', 'Input Masuk Matriks']);
                    })
                    ->where('type', 'in')
                    ->lockForUpdate()
                    ->sum('quantity');

                $existingDailyIn = StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', $item->id)
                    ->where('mutation_date', $this->selectedDate)
                    ->whereIn('transaction_category', ['Input Masuk Harian', 'Input Masuk Matriks'])
                    ->lockForUpdate()
                    ->first();

                $targetDailyIn = max(0, $desiredIn - $otherIn);
                $prevDailyIn = $existingDailyIn ? (int) $existingDailyIn->quantity : 0;
                $deltaIn = $targetDailyIn - $prevDailyIn;

                if ($targetDailyIn > 0) {
                    if ($existingDailyIn) {
                        $existingDailyIn->update(['quantity' => $targetDailyIn, 'user_id' => auth()->id()]);
                    } else {
                        StockMutation::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => $item->id,
                            'type' => 'in',
                            'quantity' => $targetDailyIn,
                            'mutation_date' => $this->selectedDate,
                            'transaction_category' => 'Input Masuk Harian',
                            'notes' => 'Input masuk harian checker',
                            'user_id' => auth()->id(),
                        ]);
                    }
                } elseif ($existingDailyIn) {
                    $existingDailyIn->delete();
                }

                if ($deltaIn != 0) {
                    $stock = WarehouseStock::firstOrCreate(
                        ['warehouse_id' => $this->warehouse->id, 'item_id' => $item->id],
                        ['current_stock' => 0, 'physical_stock' => 0]
                    );
                    $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                    $stock->current_stock += $deltaIn;
                    $stock->physical_stock += $deltaIn;
                    $stock->save();
                }

                // 2. Sinkronisasi Mutasi Keluar (OUT)
                $outVal = $this->dailyOut[$item->id] ?? '';
                $desiredOut = ($outVal !== '' && $outVal !== null) ? max(0, (int) $outVal) : 0;

                $otherOut = (int) StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', $item->id)
                    ->where('mutation_date', $this->selectedDate)
                    ->where(function ($q) {
                        $q->whereNull('transaction_category')
                          ->orWhereNotIn('transaction_category', ['Input Keluar Harian', 'Input Keluar Matriks']);
                    })
                    ->where('type', 'out')
                    ->lockForUpdate()
                    ->sum('quantity');

                $existingDailyOut = StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', $item->id)
                    ->where('mutation_date', $this->selectedDate)
                    ->whereIn('transaction_category', ['Input Keluar Harian', 'Input Keluar Matriks'])
                    ->lockForUpdate()
                    ->first();

                $targetDailyOut = max(0, $desiredOut - $otherOut);
                $prevDailyOut = $existingDailyOut ? (int) $existingDailyOut->quantity : 0;
                $deltaOut = $targetDailyOut - $prevDailyOut;

                if ($targetDailyOut > 0) {
                    if ($existingDailyOut) {
                        $existingDailyOut->update(['quantity' => $targetDailyOut, 'user_id' => auth()->id()]);
                    } else {
                        StockMutation::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => $item->id,
                            'type' => 'out',
                            'quantity' => $targetDailyOut,
                            'mutation_date' => $this->selectedDate,
                            'transaction_category' => 'Input Keluar Harian',
                            'notes' => 'Input keluar harian checker',
                            'user_id' => auth()->id(),
                        ]);
                    }
                } elseif ($existingDailyOut) {
                    $existingDailyOut->delete();
                }

                if ($deltaOut != 0) {
                    $stock = WarehouseStock::firstOrCreate(
                        ['warehouse_id' => $this->warehouse->id, 'item_id' => $item->id],
                        ['current_stock' => 0, 'physical_stock' => 0]
                    );
                    $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                    $stock->current_stock -= $deltaOut;
                    $stock->physical_stock -= $deltaOut;
                    $stock->save();
                }

                // 3. Simpan Opname Fisik & Catatan
                $actualVal = $this->dailyOpnames[$item->id] ?? '';
                if ($actualVal !== '' && $actualVal !== null) {
                    $actual = (float) $actualVal;
                    $book = (float) ($prev + $desiredIn - $desiredOut);
                    $diff = $actual - $book;
                    $note = trim($this->dailyNotes[$item->id] ?? '');

                    StockOpname::updateOrCreate(
                        [
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => $item->id,
                            'date' => $this->selectedDate,
                        ],
                        [
                            'system_stock' => $book,
                            'actual_stock' => $actual,
                            'difference' => $diff,
                            'notes' => $note ?: null,
                            'recorded_by_id' => auth()->id(),
                        ]
                    );

                    if ($isToday) {
                        $stock = WarehouseStock::firstOrCreate(
                            ['warehouse_id' => $this->warehouse->id, 'item_id' => $item->id],
                            ['current_stock' => 0, 'physical_stock' => 0]
                        );
                        $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                        $stock->update(['physical_stock' => $actual]);
                    }
                } else {
                    StockOpname::where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', $item->id)
                        ->where('date', $this->selectedDate)
                        ->delete();
                }
            });

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
        } catch (\Throwable $e) {
            Log::error("Gagal auto-save data harian item {$itemId}: " . $e->getMessage());
            Flux::toast(
                heading: 'Gagal Menyimpan',
                text: "Terjadi kesalahan saat menyimpan {$item->name}: " . $e->getMessage(),
                variant: 'danger'
            );
        }
    }

    /**
     * Menyimpan Seluruh Data Harian secara eksplisit (tombol Simpan)
     */
    public function saveDailyOpname(): void
    {
        if ($this->isGlobal) return;
        if ($this->isDailyLocked) {
            Flux::toast(heading: 'Terkunci', text: 'Data tanggal ini sudah dikonfirmasi selesai hitung.', variant: 'danger');
            return;
        }
        Gate::authorize('stock_mutations:create');

        $query = Item::query();
        if ($this->selectedCategoryId) {
            $query->where('item_category_id', $this->selectedCategoryId);
        }
        $items = $query->get();
        if ($items->isEmpty()) {
            Flux::toast(heading: 'Perhatian', text: 'Tidak ada data item untuk disimpan.', variant: 'warning');
            return;
        }

        foreach ($items as $item) {
            $this->saveSingleItemDaily($item->id);
        }

        Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);

        Flux::toast(
            heading: 'Tersimpan',
            text: "Data harian (masuk, keluar, dan opname) tanggal {$this->selectedDate} berhasil disimpan.",
            variant: 'success'
        );

        $this->loadDailyOpnames();
        $this->loadMatrixData();
    }

    public function saveSingleMatrixOpname(string $key, $value): void
    {
        if ($this->isGlobal || !auth()->user()?->can('stock_mutations:create')) return;
        if (empty($this->selectedMonth) || !str_contains($key, '_')) return;

        try {
            [$day, $itemId] = explode('_', $key);
            $startOfMonth = Carbon::parse($this->selectedMonth . '-01');
            $targetDate = $startOfMonth->copy()->day((int) $day)->format('Y-m-d');
            if ($this->isDateLockedForUser($targetDate)) {
                Flux::toast(heading: 'Terkunci', text: "Tanggal {$targetDate} sudah dikonfirmasi selesai hitung.", variant: 'danger');
                return;
            }

            DB::transaction(function () use ($day, $itemId, $targetDate, $value) {
                if ($value !== '' && $value !== null) {
                    unset($this->monthlyCirculationData);
                    $circData = $this->monthlyCirculationData;
                    $book = (float) ($circData['daily_book'][(int) $day][$itemId] ?? 0);
                    $actual = (float) $value;
                    $diff = $actual - $book;

                    $existingOpname = StockOpname::where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', (int) $itemId)
                        ->where('date', $targetDate)
                        ->lockForUpdate()
                        ->first();

                    if ($existingOpname) {
                        $existingOpname->update([
                            'system_stock' => $book,
                            'actual_stock' => $actual,
                            'difference' => $diff,
                            'recorded_by_id' => auth()->id(),
                        ]);
                    } else {
                        StockOpname::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => (int) $itemId,
                            'date' => $targetDate,
                            'system_stock' => $book,
                            'actual_stock' => $actual,
                            'difference' => $diff,
                            'recorded_by_id' => auth()->id(),
                        ]);
                    }

                    if ($targetDate === Carbon::today()->format('Y-m-d')) {
                        $stock = WarehouseStock::firstOrCreate(
                            ['warehouse_id' => $this->warehouse->id, 'item_id' => (int) $itemId],
                            ['current_stock' => 0, 'physical_stock' => 0]
                        );
                        $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                        $stock->update(['physical_stock' => $actual]);
                    }
                } else {
                    StockOpname::where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', (int) $itemId)
                        ->where('date', $targetDate)
                        ->delete();
                }
            });

            if ($value !== '' && $value !== null) {
                $this->matrixOpnames[$key] = (float) $value;
            } else {
                unset($this->matrixOpnames[$key]);
            }

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
        } catch (\Throwable $e) {
            Log::error("Gagal auto-save matriks opname {$key}: " . $e->getMessage());
            Flux::toast(heading: 'Gagal Menyimpan', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function saveSingleMatrixIn(string $key, $value): void
    {
        if ($this->isGlobal || !auth()->user()?->can('stock_mutations:create')) return;
        if (empty($this->selectedMonth) || !str_contains($key, '_')) return;

        try {
            [$day, $itemId] = explode('_', $key);
            $startOfMonth = Carbon::parse($this->selectedMonth . '-01');
            $targetDate = $startOfMonth->copy()->day((int) $day)->format('Y-m-d');
            if ($this->isDateLockedForUser($targetDate)) {
                Flux::toast(heading: 'Terkunci', text: "Tanggal {$targetDate} sudah dikonfirmasi selesai hitung.", variant: 'danger');
                return;
            }
            $desiredIn = ($value !== '' && $value !== null) ? max(0, (int) $value) : 0;

            DB::transaction(function () use ($itemId, $targetDate, $desiredIn) {
                $otherIn = (int) StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', (int) $itemId)
                    ->where('mutation_date', $targetDate)
                    ->where(function ($q) {
                        $q->whereNull('transaction_category')
                          ->orWhereNotIn('transaction_category', ['Input Masuk Harian', 'Input Masuk Matriks']);
                    })
                    ->where('type', 'in')
                    ->lockForUpdate()
                    ->sum('quantity');

                $existing = StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', (int) $itemId)
                    ->where('mutation_date', $targetDate)
                    ->whereIn('transaction_category', ['Input Masuk Harian', 'Input Masuk Matriks'])
                    ->lockForUpdate()
                    ->first();

                $targetDailyIn = max(0, $desiredIn - $otherIn);
                $prevDailyIn = $existing ? (int) $existing->quantity : 0;
                $deltaIn = $targetDailyIn - $prevDailyIn;

                if ($targetDailyIn > 0) {
                    if ($existing) {
                        $existing->update(['quantity' => $targetDailyIn, 'user_id' => auth()->id()]);
                    } else {
                        StockMutation::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => (int) $itemId,
                            'type' => 'in',
                            'quantity' => $targetDailyIn,
                            'mutation_date' => $targetDate,
                            'transaction_category' => 'Input Masuk Matriks',
                            'notes' => 'Input masuk matriks bulanan',
                            'user_id' => auth()->id(),
                        ]);
                    }
                } elseif ($existing) {
                    $existing->delete();
                }

                if ($deltaIn != 0) {
                    $stock = WarehouseStock::firstOrCreate(
                        ['warehouse_id' => $this->warehouse->id, 'item_id' => (int) $itemId],
                        ['current_stock' => 0, 'physical_stock' => 0]
                    );
                    $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                    $stock->current_stock += $deltaIn;
                    $stock->physical_stock += $deltaIn;
                    $stock->save();
                }
            });

            if ($desiredIn > 0) {
                $this->matrixInInputs[$key] = $desiredIn;
            } else {
                unset($this->matrixInInputs[$key]);
            }

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
        } catch (\Throwable $e) {
            Log::error("Gagal auto-save matriks masuk {$key}: " . $e->getMessage());
            Flux::toast(heading: 'Gagal Menyimpan', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function saveSingleMatrixOut(string $key, $value): void
    {
        if ($this->isGlobal || !auth()->user()?->can('stock_mutations:create')) return;
        if (empty($this->selectedMonth) || !str_contains($key, '_')) return;

        try {
            [$day, $itemId] = explode('_', $key);
            $startOfMonth = Carbon::parse($this->selectedMonth . '-01');
            $targetDate = $startOfMonth->copy()->day((int) $day)->format('Y-m-d');
            if ($this->isDateLockedForUser($targetDate)) {
                Flux::toast(heading: 'Terkunci', text: "Tanggal {$targetDate} sudah dikonfirmasi selesai hitung.", variant: 'danger');
                return;
            }
            $desiredOut = ($value !== '' && $value !== null) ? max(0, (int) $value) : 0;

            DB::transaction(function () use ($itemId, $targetDate, $desiredOut) {
                $otherOut = (int) StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', (int) $itemId)
                    ->where('mutation_date', $targetDate)
                    ->where(function ($q) {
                        $q->whereNull('transaction_category')
                          ->orWhereNotIn('transaction_category', ['Input Keluar Harian', 'Input Keluar Matriks']);
                    })
                    ->where('type', 'out')
                    ->lockForUpdate()
                    ->sum('quantity');

                $existing = StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', (int) $itemId)
                    ->where('mutation_date', $targetDate)
                    ->whereIn('transaction_category', ['Input Keluar Harian', 'Input Keluar Matriks'])
                    ->lockForUpdate()
                    ->first();

                $targetDailyOut = max(0, $desiredOut - $otherOut);
                $prevDailyOut = $existing ? (int) $existing->quantity : 0;
                $deltaOut = $targetDailyOut - $prevDailyOut;

                if ($targetDailyOut > 0) {
                    if ($existing) {
                        $existing->update(['quantity' => $targetDailyOut, 'user_id' => auth()->id()]);
                    } else {
                        StockMutation::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => (int) $itemId,
                            'type' => 'out',
                            'quantity' => $targetDailyOut,
                            'mutation_date' => $targetDate,
                            'transaction_category' => 'Input Keluar Matriks',
                            'notes' => 'Input keluar matriks bulanan',
                            'user_id' => auth()->id(),
                        ]);
                    }
                } elseif ($existing) {
                    $existing->delete();
                }

                if ($deltaOut != 0) {
                    $stock = WarehouseStock::firstOrCreate(
                        ['warehouse_id' => $this->warehouse->id, 'item_id' => (int) $itemId],
                        ['current_stock' => 0, 'physical_stock' => 0]
                    );
                    $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                    $stock->current_stock -= $deltaOut;
                    $stock->physical_stock -= $deltaOut;
                    $stock->save();
                }
            });

            if ($desiredOut > 0) {
                $this->matrixOutInputs[$key] = $desiredOut;
            } else {
                unset($this->matrixOutInputs[$key]);
            }

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
        } catch (\Throwable $e) {
            Log::error("Gagal auto-save matriks keluar {$key}: " . $e->getMessage());
            Flux::toast(heading: 'Gagal Menyimpan', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function saveSingleMatrixInitial(int $itemId, $value): void
    {
        if ($this->isGlobal || !auth()->user()?->can('stock_mutations:create')) return;
        if (empty($this->selectedMonth)) return;

        try {
            $startOfMonth = Carbon::parse($this->selectedMonth . '-01')->startOfMonth();
            $prevDay = $startOfMonth->copy()->subDay()->format('Y-m-d');
            $desiredInitial = ($value !== '' && $value !== null) ? (int) $value : 0;

            DB::transaction(function () use ($itemId, $startOfMonth, $prevDay, $desiredInitial) {
                $otherBalance = (int) (StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', $itemId)
                    ->where(function ($q) use ($startOfMonth) {
                        $q->where('mutation_date', '<', $startOfMonth->format('Y-m-d'))
                          ->orWhere(function ($sub) use ($startOfMonth) {
                              $sub->whereNull('mutation_date')
                                  ->where('created_at', '<', $startOfMonth);
                          });
                    })
                    ->where(function ($q) {
                        $q->whereNull('transaction_category')
                          ->orWhere('transaction_category', '!=', 'Stok Awal Manual');
                    })
                    ->lockForUpdate()
                    ->selectRaw('SUM(CASE WHEN type = "in" THEN quantity ELSE -quantity END) as balance')
                    ->value('balance') ?? 0);

                $existing = StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', $itemId)
                    ->where('mutation_date', $prevDay)
                    ->where('transaction_category', 'Stok Awal Manual')
                    ->lockForUpdate()
                    ->first();

                $prevSigned = $existing ? ($existing->type === 'in' ? (int) $existing->quantity : -(int) $existing->quantity) : 0;
                $targetSigned = $desiredInitial - $otherBalance;
                $delta = $targetSigned - $prevSigned;

                if ($targetSigned != 0) {
                    $type = $targetSigned > 0 ? 'in' : 'out';
                    $qty = abs($targetSigned);
                    if ($existing) {
                        $existing->update(['type' => $type, 'quantity' => $qty, 'user_id' => auth()->id()]);
                    } else {
                        StockMutation::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => $itemId,
                            'type' => $type,
                            'quantity' => $qty,
                            'mutation_date' => $prevDay,
                            'transaction_category' => 'Stok Awal Manual',
                            'notes' => 'Input stok awal bulan ' . $startOfMonth->format('Y-m'),
                            'user_id' => auth()->id(),
                        ]);
                    }
                } elseif ($existing) {
                    $existing->delete();
                }

                if ($delta != 0) {
                    $stock = WarehouseStock::firstOrCreate(
                        ['warehouse_id' => $this->warehouse->id, 'item_id' => $itemId],
                        ['current_stock' => 0, 'physical_stock' => 0]
                    );
                    $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                    $stock->current_stock += $delta;
                    $stock->physical_stock += $delta;
                    $stock->save();
                }
            });

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
        } catch (\Throwable $e) {
            Log::error("Gagal auto-save stok awal item {$itemId}: " . $e->getMessage());
            Flux::toast(heading: 'Gagal Menyimpan Stok Awal', text: $e->getMessage(), variant: 'danger');
        }
    }

    /**
     * Memuat state input matriks bulanan untuk quick edit (Opname Fisik, Masuk, Keluar)
     */
    public function loadMatrixData(): void
    {
        $this->matrixOpnames = [];
        $this->matrixInInputs = [];
        $this->matrixOutInputs = [];

        if (!$this->selectedMonth || !$this->selectedCategoryId) {
            return;
        }

        $startOfMonth = Carbon::parse($this->selectedMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($this->selectedMonth . '-01')->endOfMonth();

        $items = Item::where('item_category_id', $this->selectedCategoryId)->pluck('id');

        if ($this->isGlobal) {
            $opnames = StockOpname::whereIn('item_id', $items)
                ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->selectRaw('date, item_id, SUM(actual_stock) as actual_stock')
                ->groupBy('date', 'item_id')
                ->get();
        } else {
            $opnames = StockOpname::where('warehouse_id', $this->warehouse->id)
                ->whereIn('item_id', $items)
                ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->get();
        }

        foreach ($opnames as $op) {
            $day = (int) Carbon::parse($op->date)->format('j');
            $this->matrixOpnames["{$day}_{$op->item_id}"] = (float) $op->actual_stock;
        }

        $mutations = $this->scopeWarehouse(StockMutation::query())
            ->whereIn('item_id', $items)
            ->where(function ($q) {
                $q->whereNull('reference_type')
                  ->orWhere('reference_type', '!=', StockOpname::class);
            })
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('mutation_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                  ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                      $sub->whereNull('mutation_date')
                          ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
                  });
            })
            ->selectRaw('item_id, COALESCE(mutation_date, DATE(created_at)) as effective_date, type, SUM(quantity) as total_qty')
            ->groupBy('item_id', 'effective_date', 'type')
            ->get();

        foreach ($mutations as $m) {
            $day = (int) Carbon::parse($m->effective_date)->format('j');
            $qty = (int) $m->total_qty;
            if ($m->type === 'in' && $qty > 0) {
                $this->matrixInInputs["{$day}_{$m->item_id}"] = $qty;
            } elseif ($m->type === 'out' && $qty > 0) {
                $this->matrixOutInputs["{$day}_{$m->item_id}"] = $qty;
            }
        }
    }

    public function loadMatrixOpnames(): void
    {
        $this->loadMatrixData();
    }

    /**
     * Menghitung seluruh matriks sirkulasi bulanan (Digital Replica of MBAK YUL.xlsx)
     */
    #[Computed]
    public function monthlyCirculationData(): array
    {
        if (!$this->selectedMonth || !$this->selectedCategoryId) {
            return [];
        }

        $startOfMonth = Carbon::parse($this->selectedMonth . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($this->selectedMonth . '-01')->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        $items = Item::where('item_category_id', $this->selectedCategoryId)->get();
        if ($this->currentCategory) {
            $items = $this->sortItems($items, $this->currentCategory->name);
        }

        if ($items->isEmpty()) {
            return [];
        }

        $itemIds = $items->pluck('id')->toArray();

        // 1. Ambil stok awal bulan ini (saldo sebelum tanggal 1 bulan ini)
        $initialStocks = $this->scopeWarehouse(StockMutation::query())
            ->whereIn('item_id', $itemIds)
            ->where(function ($q) use ($startOfMonth) {
                $q->where('mutation_date', '<', $startOfMonth->format('Y-m-d'))
                  ->orWhere(function ($sub) use ($startOfMonth) {
                      $sub->whereNull('mutation_date')
                          ->where('created_at', '<', $startOfMonth);
                  });
            })
            ->selectRaw('item_id, SUM(CASE WHEN type = "in" THEN quantity ELSE -quantity END) as balance')
            ->groupBy('item_id')
            ->pluck('balance', 'item_id')
            ->toArray();

        // 2. Ambil seluruh mutasi masuk & keluar bulan ini sekaligus (kecuali penyesuaian opname agar tidak double count)
        $mutations = $this->scopeWarehouse(StockMutation::query())
            ->whereIn('item_id', $itemIds)
            ->where(function ($q) {
                $q->whereNull('reference_type')
                  ->orWhere('reference_type', '!=', StockOpname::class);
            })
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('mutation_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                  ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                      $sub->whereNull('mutation_date')
                          ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
                  });
            })
            ->selectRaw('item_id, COALESCE(mutation_date, DATE(created_at)) as effective_date, type, SUM(quantity) as total_qty')
            ->groupBy('item_id', 'effective_date', 'type')
            ->get();

        $matrixIn = [];
        $matrixOut = [];
        foreach ($mutations as $m) {
            $day = (int) Carbon::parse($m->effective_date)->format('j');
            if ($m->type === 'in') {
                $matrixIn[$day][$m->item_id] = (float) $m->total_qty;
            } elseif ($m->type === 'out') {
                $matrixOut[$day][$m->item_id] = (float) $m->total_qty;
            }
        }

        // 3. Ambil seluruh opname fisik bulan ini
        if ($this->isGlobal) {
            $opnames = StockOpname::whereIn('item_id', $itemIds)
                ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->selectRaw('date, item_id, SUM(actual_stock) as actual_stock')
                ->groupBy('date', 'item_id')
                ->get()
                ->keyBy(fn($o) => (int) Carbon::parse($o->date)->format('j') . '_' . $o->item_id);
        } else {
            $opnames = StockOpname::where('warehouse_id', $this->warehouse->id)
                ->whereIn('item_id', $itemIds)
                ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->get()
                ->keyBy(fn($o) => (int) $o->date->format('j') . '_' . $o->item_id);
        }

        // 4. Hitung running balance stok buku, stok fisik, dan selisih per hari
        $runningBalances = [];
        foreach ($items as $item) {
            $runningBalances[$item->id] = (int) ($initialStocks[$item->id] ?? 0);
        }

        $dailyBook = [];
        $dailyActual = [];
        $dailyDiff = [];
        $lastActual = array_fill_keys($itemIds, null);

        $totalIn = array_fill_keys($itemIds, 0);
        $totalOut = array_fill_keys($itemIds, 0);

        for ($day = 1; $day <= $daysInMonth; $day++) {
            foreach ($items as $item) {
                $in = $matrixIn[$day][$item->id] ?? 0;
                $out = $matrixOut[$day][$item->id] ?? 0;

                $totalIn[$item->id] += $in;
                $totalOut[$item->id] += $out;

                $book = $runningBalances[$item->id] + $in - $out;
                $runningBalances[$item->id] = $book;

                $dailyBook[$day][$item->id] = $book;

                // Ambil opname fisik jika ada
                $opKey = "{$day}_{$item->id}";
                $op = $opnames->get($opKey);
                $actual = $op ? (float) $op->actual_stock : null;

                $dailyActual[$day][$item->id] = $actual;
                if ($actual !== null) {
                    $lastActual[$item->id] = $actual;
                }
                // Selisih = Stok Gudang terakhir - Stok Buku hari berjalan
                $dailyDiff[$day][$item->id] = $lastActual[$item->id] !== null ? ($lastActual[$item->id] - $book) : null;
            }
        }

        return [
            'days' => range(1, $daysInMonth),
            'items' => $items,
            'initial_stocks' => $initialStocks,
            'daily_in' => $matrixIn,
            'daily_out' => $matrixOut,
            'daily_book' => $dailyBook,
            'daily_actual' => $dailyActual,
            'daily_diff' => $dailyDiff,
            'totals' => [
                'in' => $totalIn,
                'out' => $totalOut,
                'ending_book' => $runningBalances,
            ],
        ];
    }

    /**
     * Simpan perubahan batch dari Matriks Spreadsheet
     */
    public function saveMatrixOpnames(): void
    {
        if ($this->isGlobal) return;
        Gate::authorize('stock_mutations:create');

        if (empty($this->matrixOpnames)) {
            Flux::toast(heading: 'Perhatian', text: 'Tidak ada perubahan untuk disimpan.', variant: 'warning');
            return;
        }

        try {
            $startOfMonth = Carbon::parse($this->selectedMonth . '-01');
            $circData = $this->monthlyCirculationData;
            $dailyBook = $circData['daily_book'] ?? [];

            DB::transaction(function () use ($startOfMonth, $dailyBook) {
                foreach ($this->matrixOpnames as $key => $val) {
                    if ($val === '' || $val === null) {
                        continue;
                    }

                    [$day, $itemId] = explode('_', $key);
                    $targetDate = $startOfMonth->copy()->day((int) $day)->format('Y-m-d');
                    $actual = (float) $val;
                    $book = (float) ($dailyBook[(int) $day][$itemId] ?? 0);
                    $diff = $actual - $book;

                    StockOpname::updateOrCreate(
                        [
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => (int) $itemId,
                            'date' => $targetDate,
                        ],
                        [
                            'system_stock' => $book,
                            'actual_stock' => $actual,
                            'difference' => $diff,
                            'recorded_by_id' => auth()->id(),
                        ]
                    );
                }
            });

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);

            Flux::toast(
                heading: 'Tersimpan',
                text: 'Perubahan stok opname fisik pada matriks berhasil disimpan.',
                variant: 'success'
            );

            $this->loadMatrixData();
            $this->loadDailyOpnames();
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan matriks opname: ' . $e->getMessage());
            Flux::toast(
                heading: 'Gagal Menyimpan Matriks',
                text: 'Terjadi kesalahan: ' . $e->getMessage(),
                variant: 'danger'
            );
        }
    }

    /**
     * Simpan perubahan Masuk (In) secara batch dari Matriks Spreadsheet
     */
    public function saveMatrixIn(): void
    {
        if ($this->isGlobal) return;
        Gate::authorize('stock_mutations:create');

        if (empty($this->matrixInInputs)) {
            Flux::toast(heading: 'Perhatian', text: 'Tidak ada data masuk untuk disimpan.', variant: 'warning');
            return;
        }

        try {
            $startOfMonth = Carbon::parse($this->selectedMonth . '-01');
            $today = Carbon::today()->format('Y-m-d');

            DB::transaction(function () use ($startOfMonth, $today) {
                foreach ($this->matrixInInputs as $key => $val) {
                    [$day, $itemId] = explode('_', $key);
                    $targetDate = $startOfMonth->copy()->day((int) $day)->format('Y-m-d');
                    $desiredIn = ($val !== '' && $val !== null) ? (int) $val : 0;

                    $otherIn = (int) StockMutation::where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', (int) $itemId)
                        ->where('mutation_date', $targetDate)
                        ->where(function ($q) {
                            $q->whereNull('transaction_category')
                              ->orWhereNotIn('transaction_category', ['Input Masuk Harian', 'Input Masuk Matriks']);
                        })
                        ->where('type', 'in')
                        ->lockForUpdate()
                        ->sum('quantity');

                    $existing = StockMutation::where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', (int) $itemId)
                        ->where('mutation_date', $targetDate)
                        ->whereIn('transaction_category', ['Input Masuk Harian', 'Input Masuk Matriks'])
                        ->lockForUpdate()
                        ->first();

                    $targetDailyIn = max(0, $desiredIn - $otherIn);
                    $prevDailyIn = $existing ? (int) $existing->quantity : 0;
                    $deltaIn = $targetDailyIn - $prevDailyIn;

                    if ($targetDailyIn > 0) {
                        if ($existing) {
                            $existing->update(['quantity' => $targetDailyIn, 'user_id' => auth()->id()]);
                        } else {
                            StockMutation::create([
                                'warehouse_id' => $this->warehouse->id,
                                'item_id' => (int) $itemId,
                                'type' => 'in',
                                'quantity' => $targetDailyIn,
                                'mutation_date' => $targetDate,
                                'transaction_category' => 'Input Masuk Matriks',
                                'notes' => 'Input masuk matriks bulanan',
                                'user_id' => auth()->id(),
                            ]);
                        }
                    } elseif ($existing) {
                        $existing->delete();
                    }

                    if ($deltaIn != 0) {
                        $stock = WarehouseStock::firstOrCreate(['warehouse_id' => $this->warehouse->id, 'item_id' => (int) $itemId], ['current_stock' => 0, 'physical_stock' => 0]);
                        $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                        $stock->current_stock += $deltaIn;
                        $stock->physical_stock += $deltaIn;
                        $stock->save();
                    }
                }
            });

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
            Flux::toast(heading: 'Tersimpan', text: 'Perubahan Masuk (In) pada matriks berhasil disimpan.', variant: 'success');
            $this->loadMatrixData();
            $this->loadDailyOpnames();
        } catch (\Throwable $e) {
            Log::error('Gagal simpan matriks masuk: ' . $e->getMessage());
            Flux::toast(heading: 'Gagal Menyimpan', text: $e->getMessage(), variant: 'danger');
        }
    }

    /**
     * Simpan perubahan Keluar (Out) secara batch dari Matriks Spreadsheet
     */
    public function saveMatrixOut(): void
    {
        if ($this->isGlobal) return;
        Gate::authorize('stock_mutations:create');

        if (empty($this->matrixOutInputs)) {
            Flux::toast(heading: 'Perhatian', text: 'Tidak ada data keluar untuk disimpan.', variant: 'warning');
            return;
        }

        try {
            $startOfMonth = Carbon::parse($this->selectedMonth . '-01');
            $today = Carbon::today()->format('Y-m-d');

            DB::transaction(function () use ($startOfMonth, $today) {
                foreach ($this->matrixOutInputs as $key => $val) {
                    [$day, $itemId] = explode('_', $key);
                    $targetDate = $startOfMonth->copy()->day((int) $day)->format('Y-m-d');
                    $desiredOut = ($val !== '' && $val !== null) ? (int) $val : 0;

                    $otherOut = (int) StockMutation::where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', (int) $itemId)
                        ->where('mutation_date', $targetDate)
                        ->where(function ($q) {
                            $q->whereNull('transaction_category')
                              ->orWhereNotIn('transaction_category', ['Input Keluar Harian', 'Input Keluar Matriks']);
                        })
                        ->where('type', 'out')
                        ->lockForUpdate()
                        ->sum('quantity');

                    $existing = StockMutation::where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', (int) $itemId)
                        ->where('mutation_date', $targetDate)
                        ->whereIn('transaction_category', ['Input Keluar Harian', 'Input Keluar Matriks'])
                        ->lockForUpdate()
                        ->first();

                    $targetDailyOut = max(0, $desiredOut - $otherOut);
                    $prevDailyOut = $existing ? (int) $existing->quantity : 0;
                    $deltaOut = $targetDailyOut - $prevDailyOut;

                    if ($targetDailyOut > 0) {
                        if ($existing) {
                            $existing->update(['quantity' => $targetDailyOut, 'user_id' => auth()->id()]);
                        } else {
                            StockMutation::create([
                                'warehouse_id' => $this->warehouse->id,
                                'item_id' => (int) $itemId,
                                'type' => 'out',
                                'quantity' => $targetDailyOut,
                                'mutation_date' => $targetDate,
                                'transaction_category' => 'Input Keluar Matriks',
                                'notes' => 'Input keluar matriks bulanan',
                                'user_id' => auth()->id(),
                            ]);
                        }
                    } elseif ($existing) {
                        $existing->delete();
                    }

                    if ($deltaOut != 0) {
                        $stock = WarehouseStock::firstOrCreate(['warehouse_id' => $this->warehouse->id, 'item_id' => (int) $itemId], ['current_stock' => 0, 'physical_stock' => 0]);
                        $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                        $stock->current_stock -= $deltaOut;
                        $stock->physical_stock -= $deltaOut;
                        $stock->save();
                    }
                }
            });

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
            Flux::toast(heading: 'Tersimpan', text: 'Perubahan Keluar (Out) pada matriks berhasil disimpan.', variant: 'success');
            $this->loadMatrixData();
            $this->loadDailyOpnames();
        } catch (\Throwable $e) {
            Log::error('Gagal simpan matriks keluar: ' . $e->getMessage());
            Flux::toast(heading: 'Gagal Menyimpan', text: $e->getMessage(), variant: 'danger');
        }
    }

    // ==========================================
    // MANUAL MUTATION (MODAL & ACTIONS)
    // ==========================================

    public function openCreateModal(): void
    {
        if ($this->isGlobal) return;
        Gate::authorize('stock_mutations:create');

        $this->reset(['item_id', 'quantity', 'physical_quantity', 'notes', 'type', 'sender_name', 'transaction_category']);
        $this->mutation_date = $this->selectedDate ?: date('Y-m-d');
        $this->step = 1;
        $this->type = 'in';
        $this->quantity = null;
        $this->resetValidation();
        $this->modal('create-mutation-modal')->show();
    }

    public function saveMutation(): void
    {
        if ($this->isGlobal) return;
        Gate::authorize('stock_mutations:create');
        $rules = [
            'mutation_date' => 'required|date',
            'item_id' => 'required|exists:items,id',
            'type' => 'required|in:in,out,adjustment',
            'notes' => 'nullable|string',
        ];

        if ($this->type === 'in') {
            $rules['quantity'] = 'required|integer|min:1';
            $rules['sender_name'] = 'nullable|string|max:255';
        } elseif ($this->type === 'out') {
            $rules['quantity'] = 'required|integer|min:1';
            $rules['transaction_category'] = 'nullable|string|max:255';
        } elseif ($this->type === 'adjustment') {
            $rules['physical_quantity'] = 'required|integer|min:0';
        }

        $this->validate($rules);

        try {
            DB::transaction(function () {
                $stock = WarehouseStock::firstOrCreate(
                    ['warehouse_id' => $this->warehouse->id, 'item_id' => $this->item_id],
                    ['current_stock' => 0, 'physical_stock' => 0]
                );

                $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();

                $oldQuantity = $stock->current_stock;
                $newQuantity = $oldQuantity;
                $oldPhysical = $stock->physical_stock;
                $newPhysical = $oldPhysical;

                $mutationQuantity = 0;

                if ($this->type === 'in') {
                    $newQuantity += $this->quantity;
                    $newPhysical += $this->quantity;
                    $mutationQuantity = $this->quantity;
                } elseif ($this->type === 'out') {
                    $newQuantity -= $this->quantity;
                    $newPhysical -= $this->quantity;
                    $mutationQuantity = $this->quantity;
                } elseif ($this->type === 'adjustment') {
                    if ($this->physical_quantity !== null && $this->physical_quantity !== '') {
                        $mutationQuantity = $this->physical_quantity - $oldQuantity;
                        $newQuantity = $this->physical_quantity;
                        $newPhysical = $this->physical_quantity;
                    }
                }

                $stock->update([
                    'current_stock' => $newQuantity,
                    'physical_stock' => $newPhysical,
                ]);

                if ($this->type === 'adjustment') {
                    if ($mutationQuantity != 0) {
                        StockMutation::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => $this->item_id,
                            'type' => $mutationQuantity > 0 ? 'in' : 'out',
                            'quantity' => abs($mutationQuantity),
                            'mutation_date' => $this->mutation_date,
                            'sender_name' => null,
                            'transaction_category' => 'Penyesuaian Manual',
                            'notes' => trim('Penyesuaian stok fisik' . ($this->notes ? ': ' . $this->notes : '')),
                            'user_id' => auth()->id(),
                        ]);
                    }
                } else {
                    StockMutation::create([
                        'warehouse_id' => $this->warehouse->id,
                        'item_id' => $this->item_id,
                        'type' => $this->type,
                        'quantity' => abs($mutationQuantity),
                        'mutation_date' => $this->mutation_date,
                        'sender_name' => $this->type === 'in' ? $this->sender_name : null,
                        'transaction_category' => $this->type === 'out' ? $this->transaction_category : null,
                        'notes' => $this->notes,
                        'user_id' => auth()->id(),
                    ]);
                }
            });

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);

            $this->modal('create-mutation-modal')->close();
            Flux::toast(heading: 'Berhasil', text: 'Mutasi stok berhasil disimpan.', variant: 'success');

            $this->loadDailyOpnames();
            $this->loadMatrixOpnames();
        } catch (\Throwable $e) {
            Log::error('Gagal simpan mutasi manual: ' . $e->getMessage());
            Flux::toast(heading: 'Gagal', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function openEditMutation(int $id): void
    {
        if ($this->isGlobal) return;
        Gate::authorize('stock_mutations:update');

        $mutation = StockMutation::where('warehouse_id', $this->warehouse->id)->findOrFail($id);
        if ($mutation->reference_type !== null) {
            Flux::toast(heading: 'Tidak Dapat Diedit', text: 'Mutasi otomatis dari Produksi/Penjualan/Pengiriman harus diubah dari modul asalnya.', variant: 'warning');
            return;
        }

        $this->editingMutationId = $mutation->id;
        $this->editMutationDate = $mutation->mutation_date
            ? Carbon::parse($mutation->mutation_date)->format('Y-m-d')
            : $mutation->created_at->format('Y-m-d');
        $this->editQuantity = $mutation->quantity;
        $this->editNotes = (string) ($mutation->notes ?? '');
        $this->resetValidation();
        $this->modal('edit-mutation-modal')->show();
    }

    public function updateManualMutation(): void
    {
        if ($this->isGlobal || !$this->editingMutationId) return;
        Gate::authorize('stock_mutations:update');

        $this->validate([
            'editMutationDate' => 'required|date',
            'editQuantity' => 'required|integer|min:1',
            'editNotes' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () {
                $mutation = StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->whereNull('reference_type')
                    ->lockForUpdate()
                    ->findOrFail($this->editingMutationId);

                $stock = WarehouseStock::firstOrCreate(
                    ['warehouse_id' => $mutation->warehouse_id, 'item_id' => $mutation->item_id],
                    ['current_stock' => 0, 'physical_stock' => 0]
                );
                $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();

                if ($mutation->type !== 'adjustment') {
                    $delta = (int) $this->editQuantity - (int) $mutation->quantity;
                    $signedDelta = $mutation->type === 'in' ? $delta : -$delta;
                    $stock->current_stock += $signedDelta;
                    $stock->physical_stock += $signedDelta;
                    $stock->save();
                }

                $mutation->update([
                    'mutation_date' => $this->editMutationDate,
                    'quantity' => (int) $this->editQuantity,
                    'notes' => $this->editNotes,
                ]);
            });

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
            $this->modal('edit-mutation-modal')->close();
            $this->reset(['editingMutationId', 'editMutationDate', 'editQuantity', 'editNotes']);
            $this->loadMatrixData();
            unset($this->ledgerMutations);
            Flux::toast(heading: 'Berhasil', text: 'Mutasi manual berhasil diperbarui.', variant: 'success');
        } catch (\Throwable $e) {
            Log::error('Gagal ubah mutasi manual: ' . $e->getMessage());
            Flux::toast(heading: 'Gagal', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function deleteManualMutation(int $id): void
    {
        if ($this->isGlobal) return;
        Gate::authorize('stock_mutations:delete');

        try {
            DB::transaction(function () use ($id) {
                $mutation = StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->whereNull('reference_type')
                    ->lockForUpdate()
                    ->findOrFail($id);

                $stock = WarehouseStock::where('warehouse_id', $mutation->warehouse_id)
                    ->where('item_id', $mutation->item_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock && $mutation->type !== 'adjustment') {
                    $signedDelta = $mutation->type === 'in' ? -$mutation->quantity : $mutation->quantity;
                    $stock->current_stock += $signedDelta;
                    $stock->physical_stock += $signedDelta;
                    $stock->save();
                }

                $mutation->delete();
            });

            Cache::put('dashboard_cache_version', time()); unset($this->monthlyCirculationData);
            $this->loadMatrixData();
            unset($this->ledgerMutations);
            Flux::toast(heading: 'Berhasil', text: 'Mutasi manual berhasil dihapus.', variant: 'success');
        } catch (\Throwable $e) {
            Log::error('Gagal hapus mutasi manual: ' . $e->getMessage());
            Flux::toast(heading: 'Gagal', text: $e->getMessage(), variant: 'danger');
        }
    }

    #[Computed]
    public function ledgerMutations()
    {
        $query = $this->scopeWarehouse(StockMutation::query())
            ->with(['item.category', 'user', 'warehouse'])
            ->orderBy('mutation_date', 'desc')
            ->orderBy('id', 'desc');

        if ($this->search) {
            $query->whereHas('item', function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%");
            });
        }

        return $query->paginate(15);
    }

    #[Computed]
    public function allItems()
    {
        return Item::orderBy('name')->get();
    }

    public function render()
    {
        return view('livewire.stock-mutations.show')
            ->title($this->isGlobal ? 'Stok Global (Semua Gudang)' : "Stok Gudang {$this->warehouse->name}");
    }
}
