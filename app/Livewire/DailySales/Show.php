<?php

namespace App\Livewire\DailySales;

use App\Models\DailySale;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Market;
use App\Models\ShipmentBatch;
use App\Models\ShipmentPlan;
use App\Models\StockMutation;
use App\Models\Warehouse;
use App\Traits\SortsReportCategories;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    use SortsReportCategories;

    public Warehouse $warehouse;
    public $date;
    public $selected_category_id;
    public $addMarketId = null;

    /** @var array<int, array{daily_sale_id: int|null, market_name: string, items: array<int, mixed>}> */
    public array $grid = [];

    public function mount(Warehouse $warehouse): void
    {
        Gate::authorize('daily_sales:read');

        if (auth()->user()->isWarehouseRestricted()) {
            abort_if((int) auth()->user()->warehouse_id !== (int) $warehouse->id, 403);
        }

        $this->warehouse = $warehouse;
        $this->date = Carbon::today()->format('Y-m-d');

        // Default ke kategori PETIS jika yang dibuka Gudang Petis, selain itu TNE / kategori pertama
        if (str_contains(strtolower($warehouse->name), 'petis')) {
            $this->selected_category_id = ItemCategory::whereRaw('LOWER(name) = ?', ['petis'])->value('id');
        }
        $this->selected_category_id ??= ItemCategory::where('name', 'TNE')->value('id')
            ?? ItemCategory::orderBy('name')->value('id');

        $this->loadGrid();
    }

    public function updated($property): void
    {
        if (in_array($property, ['date', 'selected_category_id'], true)) {
            $this->addMarketId = null;
            $this->loadGrid();
            return;
        }

        if ($property === 'addMarketId' && $this->addMarketId) {
            $this->addMarket((int) $this->addMarketId);
            return;
        }

        if (str_starts_with($property, 'grid.')) {
            $parts = explode('.', $property);
            if (count($parts) >= 2) {
                $marketId = (int) $parts[1];
                $this->saveRow($marketId);
            }
        }
    }

    public function loadGrid(): void
    {
        $this->grid = [];

        if (!$this->selected_category_id || !$this->date) {
            return;
        }

        $resultItems = $this->result_items;

        $existingSales = DailySale::with(['items', 'market'])
            ->where('warehouse_id', $this->warehouse->id)
            ->where('item_category_id', $this->selected_category_id)
            ->whereDate('date', $this->date)
            ->orderBy('id')
            ->get();

        foreach ($existingSales as $sale) {
            if (!$sale->market_id || isset($this->grid[$sale->market_id])) {
                continue;
            }

            $itemsMap = [];
            foreach ($resultItems as $item) {
                $rowItem = $sale->items->firstWhere('item_id', $item->id);
                $itemsMap[$item->id] = ($rowItem && $rowItem->quantity > 0) ? ($rowItem->quantity + 0) : '';
            }

            $this->grid[$sale->market_id] = [
                'daily_sale_id' => $sale->id,
                'market_name' => $sale->market?->name ?? 'Pasar Terhapus',
                'items' => $itemsMap,
            ];
        }

        // Sertakan juga semua pasar yang sudah pernah ditambahkan di kategori lain pada gudang & tanggal ini (sinkron DB lintas perangkat)
        $otherMarketIds = DailySale::where('warehouse_id', $this->warehouse->id)
            ->whereDate('date', $this->date)
            ->whereNotNull('market_id')
            ->distinct()
            ->pluck('market_id')
            ->all();

        $missingIds = array_values(array_diff(array_map('intval', $otherMarketIds), array_keys($this->grid)));
        if (!empty($missingIds)) {
            $missingMarkets = Market::whereIn('id', $missingIds)->orderBy('name')->get();
            foreach ($missingMarkets as $market) {
                $itemsMap = [];
                foreach ($resultItems as $item) {
                    $itemsMap[$item->id] = '';
                }
                $this->grid[$market->id] = [
                    'daily_sale_id' => null,
                    'market_name' => $market->name,
                    'items' => $itemsMap,
                ];
            }
        }
    }

    public function addMarket(?int $marketId = null): void
    {
        $marketId = $marketId ?? ($this->addMarketId ? (int) $this->addMarketId : null);
        if (!$marketId) {
            return;
        }

        if (isset($this->grid[$marketId])) {
            $this->addMarketId = null;
            return;
        }

        $market = Market::find($marketId);
        if (!$market) {
            $this->addMarketId = null;
            return;
        }

        $sale = null;
        if ($this->selected_category_id && $this->date && $this->canEdit) {
            $sale = DailySale::firstOrCreate(
                [
                    'warehouse_id' => $this->warehouse->id,
                    'item_category_id' => $this->selected_category_id,
                    'market_id' => $market->id,
                    'date' => $this->date,
                ],
                [
                    'notes' => null,
                    'created_by' => auth()->id(),
                ]
            );
        }

        $itemsMap = [];
        foreach ($this->result_items as $item) {
            $itemsMap[$item->id] = '';
        }

        $this->grid[$market->id] = [
            'daily_sale_id' => $sale?->id,
            'market_name' => $market->name,
            'items' => $itemsMap,
        ];

        $this->addMarketId = null;
        $this->dispatch('ds-market-added', key: $this->draftStorageKey(), marketId: $market->id);
    }

    public function restoreDraftMarkets(array $marketIds): void
    {
        // Sudah 100% tersimpan di DB (daily_sales), tidak perlu restore dari localStorage lagi.
    }

    public function draftStorageKey(): string
    {
        return "ds_draft_{$this->warehouse->id}_{$this->date}";
    }

    public function removeRow(int $marketId): void
    {
        if (!$this->canEdit) {
            Flux::toast(heading: 'Tidak Diizinkan', text: 'Anda tidak memiliki izin mengubah penjualan harian.', variant: 'danger');
            return;
        }

        if (!isset($this->grid[$marketId])) {
            return;
        }

        try {
            $lockKey = "daily_sale_save_{$this->warehouse->id}_{$this->selected_category_id}_{$marketId}_{$this->date}";

            Cache::lock($lockKey, 10)->block(5, function () use ($marketId) {
                DB::transaction(function () use ($marketId) {
                    Market::where('id', $marketId)->lockForUpdate()->first();

                    $matchingSales = DailySale::where('warehouse_id', $this->warehouse->id)
                        ->where('item_category_id', $this->selected_category_id)
                        ->where('market_id', $marketId)
                        ->whereDate('date', $this->date)
                        ->lockForUpdate()
                        ->get();

                    foreach ($matchingSales as $sale) {
                        $sale->reverseMutations();
                        $sale->items()->delete();
                        $sale->delete();
                    }

                    // Bersihkan juga header kosong (tanpa item) pasar ini di kategori lain pada tanggal & gudang yang sama
                    DailySale::where('warehouse_id', $this->warehouse->id)
                        ->where('market_id', $marketId)
                        ->whereDate('date', $this->date)
                        ->doesntHave('items')
                        ->delete();
                });
            });

            unset($this->grid[$marketId]);
            Cache::forever('dashboard_cache_version', time());
            $this->dispatch('ds-market-removed', key: $this->draftStorageKey(), marketId: $marketId);
            Flux::toast(heading: 'Baris Dihapus', text: 'Data pasar dihapus & stok dikembalikan.', variant: 'success');
        } catch (\Throwable $e) {
            Log::error("Gagal menghapus baris penjualan harian market {$marketId}: " . $e->getMessage());
            Flux::toast(heading: 'Gagal Menghapus', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function saveRow(int $marketId): void
    {
        if (!$this->canEdit) {
            Flux::toast(heading: 'Tidak Diizinkan', text: 'Anda tidak memiliki izin mengubah penjualan harian.', variant: 'danger');
            return;
        }

        if (!isset($this->grid[$marketId])) {
            return;
        }

        $row = $this->grid[$marketId];
        $totalQty = 0.0;
        foreach ($row['items'] as $qty) {
            $totalQty += max(0, (float) ($qty ?: 0));
        }

        try {
            $lockKey = "daily_sale_save_{$this->warehouse->id}_{$this->selected_category_id}_{$marketId}_{$this->date}";

            Cache::lock($lockKey, 10)->block(5, function () use ($marketId, $row, $totalQty) {
                DB::transaction(function () use ($marketId, $row, $totalQty) {
                    Market::where('id', $marketId)->lockForUpdate()->first();

                    $matchingSales = DailySale::where('warehouse_id', $this->warehouse->id)
                        ->where('item_category_id', $this->selected_category_id)
                        ->where('market_id', $marketId)
                        ->whereDate('date', $this->date)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    if (!empty($row['daily_sale_id']) && !$matchingSales->contains('id', $row['daily_sale_id'])) {
                        $byId = DailySale::where('id', $row['daily_sale_id'])->lockForUpdate()->first();
                        if ($byId) {
                            $matchingSales->push($byId);
                        }
                    }

                    if ($totalQty <= 0) {
                        foreach ($matchingSales as $existingSale) {
                            $existingSale->reverseMutations();
                            $existingSale->items()->delete();
                            $existingSale->delete();
                        }
                        $this->grid[$marketId]['daily_sale_id'] = null;
                        return;
                    }

                    /** @var DailySale|null $sale */
                    $sale = $matchingSales->shift();

                    foreach ($matchingSales as $duplicate) {
                        $duplicate->reverseMutations();
                        $duplicate->items()->delete();
                        $duplicate->delete();
                    }

                    if ($sale) {
                        $sale->reverseMutations();
                        $sale->update([
                            'user_id' => auth()->id(),
                        ]);
                        $sale->items()->delete();
                    } else {
                        $sale = DailySale::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_category_id' => $this->selected_category_id,
                            'market_id' => $marketId,
                            'date' => $this->date,
                            'user_id' => auth()->id(),
                        ]);
                    }

                    $this->grid[$marketId]['daily_sale_id'] = $sale->id;

                    foreach ($row['items'] as $itemId => $qty) {
                        $cleanQty = max(0, (float) ($qty ?: 0));
                        if ($cleanQty > 0) {
                            $sale->items()->create([
                                'item_id' => (int) $itemId,
                                'quantity' => $cleanQty,
                            ]);
                        }
                    }

                    $sale->unsetRelation('stockMutations');
                    $sale->unsetRelation('items');
                    $sale->load('market');
                    $sale->processMutations();
                });
            });

            Cache::forever('dashboard_cache_version', time());
        } catch (\Throwable $e) {
            Log::error("Gagal menyimpan penjualan harian market {$marketId}: " . $e->getMessage(), [
                'exception' => $e,
                'warehouse_id' => $this->warehouse->id,
                'date' => $this->date,
            ]);
            Flux::toast(
                heading: 'Gagal Menyimpan',
                text: 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage(),
                variant: 'danger'
            );
        }
    }

    #[Computed]
    public function marketReturns(): array
    {
        if (!$this->selected_category_id || !$this->date) {
            return ['markets' => [], 'matrix' => [], 'itemTotals' => [], 'marketTotals' => [], 'grandTotal' => 0];
        }

        $itemIds = $this->result_items->pluck('id')->all();
        if (empty($itemIds)) {
            return ['markets' => [], 'matrix' => [], 'itemTotals' => [], 'marketTotals' => [], 'grandTotal' => 0];
        }

        $mutations = StockMutation::where('warehouse_id', $this->warehouse->id)
            ->whereDate('mutation_date', $this->date)
            ->whereIn('transaction_category', ['Retur', 'Koreksi Retur'])
            ->whereIn('item_id', $itemIds)
            ->get();

        if ($mutations->isEmpty()) {
            return ['markets' => [], 'matrix' => [], 'itemTotals' => [], 'marketTotals' => [], 'grandTotal' => 0];
        }

        $batchIds = $mutations->where('reference_type', ShipmentBatch::class)->pluck('reference_id')->filter()->unique()->all();
        $planIds = $mutations->where('reference_type', ShipmentPlan::class)->pluck('reference_id')->filter()->unique()->all();

        $batches = !empty($batchIds)
            ? ShipmentBatch::with('shipmentPlan.orderBook.market')->whereIn('id', $batchIds)->get()->keyBy('id')
            : collect();

        $plans = !empty($planIds)
            ? ShipmentPlan::with('orderBook.market')->whereIn('id', $planIds)->get()->keyBy('id')
            : collect();

        $markets = [];
        $matrix = [];

        foreach ($mutations as $mut) {
            $market = null;
            if ($mut->reference_type === ShipmentBatch::class && $mut->reference_id) {
                $market = $batches->get($mut->reference_id)?->shipmentPlan?->orderBook?->market;
            } elseif ($mut->reference_type === ShipmentPlan::class && $mut->reference_id) {
                $market = $plans->get($mut->reference_id)?->orderBook?->market;
            }

            $marketKey = $market ? 'm_' . $market->id : 'other';
            $marketName = $market?->name ?? 'Pasar Lainnya';

            $markets[$marketKey] = $marketName;
            $delta = $mut->type === 'in' ? (float) $mut->quantity : -(float) $mut->quantity;
            $matrix[$marketKey][$mut->item_id] = ($matrix[$marketKey][$mut->item_id] ?? 0) + $delta;
        }

        $itemTotals = [];
        $marketTotals = [];
        $grandTotal = 0.0;

        foreach ($matrix as $mKey => $itemsMap) {
            $mSum = 0.0;
            foreach ($itemsMap as $itemId => $qty) {
                $clean = $qty > 0 ? ($qty + 0) : 0;
                $matrix[$mKey][$itemId] = $clean;
                if ($clean > 0) {
                    $mSum += $clean;
                    $itemTotals[$itemId] = ($itemTotals[$itemId] ?? 0) + $clean;
                }
            }
            if ($mSum <= 0) {
                unset($markets[$mKey], $matrix[$mKey]);
            } else {
                $marketTotals[$mKey] = $mSum + 0;
                $grandTotal += $mSum;
            }
        }

        asort($markets);

        return [
            'markets' => $markets,
            'matrix' => $matrix,
            'itemTotals' => $itemTotals,
            'marketTotals' => $marketTotals,
            'grandTotal' => $grandTotal + 0,
        ];
    }

    #[Computed]
    public function availableMarkets(): array
    {
        $usedIds = array_keys($this->grid);

        return Market::when(!empty($usedIds), fn ($q) => $q->whereNotIn('id', $usedIds))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    #[Computed]
    public function categories()
    {
        return ItemCategory::where('name', '!=', 'Bahan Baku Petis')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    #[Computed]
    public function result_items()
    {
        if (!$this->selected_category_id) {
            return collect();
        }

        $cat = ItemCategory::find($this->selected_category_id);
        $items = Item::where('item_category_id', $this->selected_category_id)->get();

        return $cat ? $this->sortItems($items, $cat->name) : $items;
    }

    #[Computed]
    public function spreadsheet_title(): string
    {
        $catName = ItemCategory::find($this->selected_category_id)?->name ?? '';
        return strtoupper($catName);
    }

    #[Computed]
    public function canEdit(): bool
    {
        return auth()->user()?->can('daily_sales:create') || auth()->user()?->can('daily_sales:update');
    }

    public function render()
    {
        return view('livewire.daily-sales.show')
            ->title("Penjualan Harian: {$this->warehouse->name}");
    }
}
