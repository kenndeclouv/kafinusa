<?php

namespace App\Livewire\StockOpnames;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\StockOpname;
use App\Models\Warehouse;
use App\Traits\BustsDashboardCache;
use App\Traits\SortsReportCategories;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class Show extends Component
{
    use SortsReportCategories;

    public Warehouse $warehouse;

    #[Url]
    public string $month = '';

    #[Url]
    public $selected_category_id = null;

    public array $matrix = []; // ["{$day}_{$itemId}" => actual_stock]

    public function mount(Warehouse $warehouse): void
    {
        Gate::authorize('stock_mutations:read');
        $this->warehouse = $warehouse;

        if (empty($this->month)) {
            $this->month = now()->format('Y-m');
        }
        if (!$this->selected_category_id) {
            $this->selected_category_id = ItemCategory::where('name', 'TNE')->value('id')
                ?? ItemCategory::where('name', '!=', 'Bahan Baku Petis')->orderBy('name')->value('id');
        }

        $this->loadMatrix();
    }

    public function updatedMonth(): void
    {
        $this->loadMatrix();
    }

    public function updatedSelectedCategoryId(): void
    {
        $this->loadMatrix();
    }

    #[Computed]
    public function canEdit(): bool
    {
        return auth()->user()?->can('stock_mutations:create') ?? false;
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
    public function days(): array
    {
        $start = Carbon::parse($this->month . '-01')->startOfMonth();
        return range(1, $start->daysInMonth);
    }

    #[Computed]
    public function lastActuals(): array
    {
        $last = [];
        foreach ($this->items as $item) {
            $val = null;
            foreach ($this->days as $day) {
                $cell = $this->matrix["{$day}_{$item->id}"] ?? '';
                if ($cell !== '' && $cell !== null) {
                    $val = (float) $cell;
                }
            }
            $last[$item->id] = $val;
        }
        return $last;
    }

    public function loadMatrix(): void
    {
        $this->matrix = [];
        $itemIds = $this->items->pluck('id')->all();
        if (empty($itemIds) || empty($this->month)) {
            return;
        }

        $start = Carbon::parse($this->month . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $rows = StockOpname::where('warehouse_id', $this->warehouse->id)
            ->whereIn('item_id', $itemIds)
            ->whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get();

        foreach ($rows as $row) {
            $day = (int) Carbon::parse($row->date)->format('j');
            $this->matrix["{$day}_{$row->item_id}"] = (float) $row->actual_stock;
        }
    }

    public function updatedMatrix($value, $key): void
    {
        if (!$this->canEdit || !str_contains((string) $key, '_')) {
            return;
        }
        Gate::authorize('stock_mutations:create');

        [$day, $itemId] = explode('_', (string) $key, 2);
        $day = (int) $day;
        $itemId = (int) $itemId;
        $targetDate = Carbon::parse($this->month . '-01')->day($day)->format('Y-m-d');

        try {
            DB::transaction(function () use ($itemId, $targetDate, $value) {
                if ($value !== '' && $value !== null) {
                    $actual = (float) $value;
                    $book = (float) DB::table('stock_mutations')
                        ->where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', $itemId)
                        ->where('mutation_date', '<=', $targetDate)
                        ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN quantity WHEN type = 'out' THEN -quantity ELSE 0 END), 0) as qty")
                        ->value('qty');

                    StockOpname::updateOrCreate(
                        [
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => $itemId,
                            'date' => $targetDate,
                        ],
                        [
                            'system_stock' => $book,
                            'actual_stock' => $actual,
                            'difference' => $actual - $book,
                            'recorded_by_id' => auth()->id(),
                        ]
                    );
                } else {
                    StockOpname::where('warehouse_id', $this->warehouse->id)
                        ->where('item_id', $itemId)
                        ->whereDate('date', $targetDate)
                        ->delete();
                }
            });

            if ($value !== '' && $value !== null) {
                $this->matrix[$key] = (float) $value;
            } else {
                unset($this->matrix[$key]);
            }

            BustsDashboardCache::bust();
            unset($this->lastActuals);
        } catch (\Throwable $e) {
            Log::error("Gagal auto-save stok gudang matriks {$key}: " . $e->getMessage());
            Flux::toast(heading: 'Gagal Menyimpan', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function render()
    {
        return view('livewire.stock-opnames.show')->title('Stok Gudang: ' . $this->warehouse->name);
    }
}
