<?php

namespace App\Livewire\Purchases;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\SheetLock;
use App\Models\StockMutation;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Traits\BustsDashboardCache;
use App\Traits\SortsReportCategories;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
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

    public array $matrix = []; // ["{$day}_{$itemId}" => qty]
    public string $adminPassword = '';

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
        unset($this->lockRecord, $this->isCompleted, $this->isAdminUnlocked, $this->isLocked);
        $this->loadMatrix();
    }

    public function updatedSelectedCategoryId(): void
    {
        unset($this->lockRecord, $this->isCompleted, $this->isAdminUnlocked, $this->isLocked);
        $this->loadMatrix();
    }

    private function lockSessionKey(): string
    {
        return "purchases_{$this->warehouse->id}_{$this->selected_category_id}_{$this->month}";
    }

    #[Computed]
    public function lockRecord(): ?SheetLock
    {
        if (!$this->selected_category_id || empty($this->month)) {
            return null;
        }

        return SheetLock::where('module', 'purchases')
            ->where('warehouse_id', $this->warehouse->id)
            ->where('item_category_id', $this->selected_category_id)
            ->where('period', $this->month)
            ->first();
    }

    #[Computed]
    public function isCompleted(): bool
    {
        return (bool) $this->lockRecord?->locked_at;
    }

    #[Computed]
    public function isAdminUnlocked(): bool
    {
        if (!$this->isCompleted) {
            return false;
        }

        return (bool) (auth()->user()?->can('purchases:bypass-lock')
            && session("unlocked_sheets.{$this->lockSessionKey()}", false));
    }

    #[Computed]
    public function isLocked(): bool
    {
        return $this->isCompleted && !$this->isAdminUnlocked;
    }

    #[Computed]
    public function canEdit(): bool
    {
        return (auth()->user()?->can('stock_mutations:create') ?? false) && !$this->isLocked;
    }

    public function completeInput(): void
    {
        Gate::authorize('stock_mutations:create');
        if (!$this->selected_category_id || empty($this->month)) return;

        SheetLock::updateOrCreate(
            [
                'module' => 'purchases',
                'warehouse_id' => $this->warehouse->id,
                'item_category_id' => $this->selected_category_id,
                'period' => $this->month,
            ],
            [
                'locked_at' => now(),
                'locked_by' => auth()->id(),
            ]
        );

        session()->forget("unlocked_sheets.{$this->lockSessionKey()}");
        unset($this->lockRecord, $this->isCompleted, $this->isAdminUnlocked, $this->isLocked, $this->canEdit);
        $this->modal('complete-purchase-modal')->close();

        Flux::toast(
            heading: 'Input Selesai & Dikunci',
            text: 'Data pembelian periode ini sudah dikunci. Untuk mengedit kembali diperlukan password admin.',
            variant: 'success'
        );
    }

    public function openUnlockModal(): void
    {
        Gate::authorize('purchases:bypass-lock');
        $this->adminPassword = '';
        $this->resetValidation('adminPassword');
        $this->modal('unlock-purchase-modal')->show();
    }

    public function unlockWithPassword(): void
    {
        Gate::authorize('purchases:bypass-lock');

        $this->validate([
            'adminPassword' => 'required|string',
        ], [
            'adminPassword.required' => 'Password wajib diisi.',
        ]);

        $currentUser = auth()->user();
        if (!$currentUser || !Hash::check($this->adminPassword, $currentUser->password)) {
            $this->addError('adminPassword', 'Password salah.');
            return;
        }

        session(["unlocked_sheets.{$this->lockSessionKey()}" => true]);
        $this->adminPassword = '';
        $this->modal('unlock-purchase-modal')->close();
        unset($this->isAdminUnlocked, $this->isLocked, $this->canEdit);

        Flux::toast(
            heading: 'Kunci Edit Dibuka',
            text: 'Mode edit admin aktif. Jangan lupa kunci kembali setelah selesai.',
            variant: 'success'
        );
    }

    public function lockAgain(): void
    {
        Gate::authorize('purchases:bypass-lock');
        session()->forget("unlocked_sheets.{$this->lockSessionKey()}");
        unset($this->isAdminUnlocked, $this->isLocked, $this->canEdit);

        Flux::toast(
            heading: 'Dikunci Kembali',
            text: 'Input pembelian kembali dikunci.',
            variant: 'success'
        );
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
    public function colTotals(): array
    {
        $totals = [];
        foreach ($this->items as $item) {
            $sum = 0.0;
            foreach ($this->days as $day) {
                $val = $this->matrix["{$day}_{$item->id}"] ?? '';
                if ($val !== '' && $val !== null) {
                    $sum += (float) $val;
                }
            }
            $totals[$item->id] = $sum;
        }
        return $totals;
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

        $rows = StockMutation::where('warehouse_id', $this->warehouse->id)
            ->whereIn('item_id', $itemIds)
            ->whereBetween('mutation_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->where('type', 'in')
            ->where('transaction_category', 'Pembelian')
            ->selectRaw('DATE(mutation_date) as d, item_id, SUM(quantity) as total_qty')
            ->groupByRaw('DATE(mutation_date), item_id')
            ->get();

        foreach ($rows as $row) {
            $day = (int) Carbon::parse($row->d)->format('j');
            $qty = (float) $row->total_qty;
            if ($qty > 0) {
                $this->matrix["{$day}_{$row->item_id}"] = $qty;
            }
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
        $newQty = ($value === '' || $value === null) ? 0.0 : max(0.0, (float) $value);

        try {
            DB::transaction(function () use ($itemId, $targetDate, $newQty) {
                $existing = StockMutation::where('warehouse_id', $this->warehouse->id)
                    ->where('item_id', $itemId)
                    ->whereDate('mutation_date', $targetDate)
                    ->where('type', 'in')
                    ->where('transaction_category', 'Pembelian')
                    ->lockForUpdate()
                    ->get();

                $oldQty = (float) $existing->sum('quantity');
                $delta = $newQty - $oldQty;

                if ($delta == 0.0) {
                    return;
                }

                $stock = WarehouseStock::firstOrCreate(
                    ['warehouse_id' => $this->warehouse->id, 'item_id' => $itemId],
                    ['current_stock' => 0, 'physical_stock' => 0]
                );
                $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
                $stock->current_stock = (float) $stock->current_stock + $delta;
                $stock->save();

                if ($newQty > 0) {
                    if ($existing->isNotEmpty()) {
                        $primary = $existing->first();
                        $primary->update(['quantity' => $newQty, 'user_id' => auth()->id()]);
                        if ($existing->count() > 1) {
                            StockMutation::whereIn('id', $existing->slice(1)->pluck('id'))->delete();
                        }
                    } else {
                        StockMutation::create([
                            'warehouse_id' => $this->warehouse->id,
                            'item_id' => $itemId,
                            'type' => 'in',
                            'quantity' => $newQty,
                            'mutation_date' => $targetDate,
                            'transaction_category' => 'Pembelian',
                            'user_id' => auth()->id(),
                            'notes' => 'Input Pembelian Harian',
                        ]);
                    }
                } else {
                    StockMutation::whereIn('id', $existing->pluck('id'))->delete();
                }
            });

            if ($newQty > 0) {
                $this->matrix[$key] = $newQty;
            } else {
                unset($this->matrix[$key]);
            }

            BustsDashboardCache::bust();
            unset($this->colTotals);
        } catch (\Throwable $e) {
            Log::error("Gagal auto-save pembelian matriks {$key}: " . $e->getMessage());
            Flux::toast(heading: 'Gagal Menyimpan', text: $e->getMessage(), variant: 'danger');
        }
    }

    public function render()
    {
        return view('livewire.purchases.show')->title('Pembelian: ' . $this->warehouse->name);
    }
}
