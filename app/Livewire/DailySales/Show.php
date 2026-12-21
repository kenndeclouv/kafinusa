<?php

namespace App\Livewire\DailySales;

use App\Models\DailySale;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Market;
use App\Models\Warehouse;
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
    public Warehouse $warehouse;
    public $date;
    public $selected_category_id;
    public string $search = '';
    public bool $showAllMarkets = false;

    /** @var array<int, array{daily_sale_id: int|null, market_name: string, market_code: string, has_order_book: bool, items: array<int, mixed>}> */
    public array $grid = [];

    public function mount(Warehouse $warehouse): void
    {
        Gate::authorize('daily_sales:read');

        if (
            auth()->user()->hasRole('checker') &&
            !auth()->user()->hasRole('kepala_checker') &&
            !auth()->user()->hasRole('superadmin')
        ) {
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
            $this->loadGrid();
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

        $markets = Market::orderBy('name')->get();
        $resultItems = $this->result_items;

        $existingSales = DailySale::with('items')
            ->where('warehouse_id', $this->warehouse->id)
            ->where('item_category_id', $this->selected_category_id)
            ->whereDate('date', $this->date)
            ->orderBy('id')
            ->get();

        $orderBookMarketIds = \App\Models\OrderBook::whereDate('book_date', $this->date)
            ->pluck('market_id')
            ->unique()
            ->all();

        foreach ($markets as $market) {
            $sale = $existingSales->firstWhere('market_id', $market->id);

            $itemsMap = [];
            foreach ($resultItems as $item) {
                if ($sale) {
                    $rowItem = $sale->items->firstWhere('item_id', $item->id);
                    $itemsMap[$item->id] = ($rowItem && $rowItem->quantity > 0) ? ($rowItem->quantity + 0) : '';
                } else {
                    $itemsMap[$item->id] = '';
                }
            }

            $this->grid[$market->id] = [
                'daily_sale_id' => $sale?->id,
                'market_name' => $market->name,
                'market_code' => $market->code ?? '',
                'has_order_book' => in_array($market->id, $orderBookMarketIds, true),
                'items' => $itemsMap,
            ];
        }
    }

    public function saveRow(int $marketId): void
    {
        if (!auth()->user()?->can('daily_sales:create') && !auth()->user()?->can('daily_sales:update')) {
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
                // Mutex baris Market untuk mencegah race condition / duplikat DailySale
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

                // Bersihkan duplikat jika ada akibat input paralel sebelumnya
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

        return Item::where('item_category_id', $this->selected_category_id)
            ->orderBy('weight', 'asc')
            ->orderBy('name', 'asc')
            ->get();
    }

    #[Computed]
    public function filteredGrid(): array
    {
        $term = mb_strtolower(trim($this->search));
        $result = [];

        foreach ($this->grid as $marketId => $row) {
            if ($term !== '') {
                $haystack = mb_strtolower($row['market_name'] . ' ' . ($row['market_code'] ?? ''));
                if (!str_contains($haystack, $term)) {
                    continue;
                }
            }

            if ($this->onlyFilled) {
                $hasValue = false;
                foreach ($row['items'] as $qty) {
                    if ((float) ($qty ?: 0) > 0) {
                        $hasValue = true;
                        break;
                    }
                }
                if (!$hasValue) {
                    continue;
                }
            }

            $result[$marketId] = $row;
        }

        return $result;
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
