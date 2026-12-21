<?php

namespace App\Livewire\OrderBooks;

use App\Models\OrderBook;
use App\Models\Order;
use App\Models\ShipmentPlan;
use App\Models\ShipmentPlanItem;
use App\Models\ShipmentBatch;
use App\Models\WarehouseStock;
use App\Models\StockMutation;
use App\Models\Warehouse;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\PetisRawMaterialEntry;
use App\Models\PetisSale;
use App\Models\ShipmentPetisReturn;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Flux;

class PrintShipments extends Component
{
    public OrderBook $orderBook;
    public ?ShipmentPlan $plan;

    public array $returns = [];
    public array $petisReturns = [];
    public array $checkG = [];
    public array $checkS = [];
    public string $returnDate = '';
    public ?int $returnWarehouseId = null;
    public array $returnWarehouses = [];

    public function mount(OrderBook $orderBook)
    {
        abort_unless(
            auth()->user() && auth()->user()->can('order_books:manage-shipments'),
            403
        );

        $this->orderBook = $orderBook;

        if ($this->orderBook->status === 'draft') {
            Flux::toast(
                heading: 'Belum Selesai Order',
                text: 'Klik tombol "Selesai Order" terlebih dahulu sebelum mencetak daftar pengambilan.',
                variant: 'warning'
            );
            $this->redirect(route('order-books.shipments', $this->orderBook), navigate: true);
            return;
        }
        $this->returnDate = now()->format('Y-m-d');
        $this->returnWarehouseId = Warehouse::whereRaw('LOWER(name) NOT LIKE ?', ['%petis%'])
            ->orderBy('name')
            ->value('id');

        $this->plan = $orderBook->shipmentPlan()->with([
            'items.orderItem.item.category',
            'items.orderItem.order.customer',
            'batches.warehouse',
        ])->first();

        if (!$this->plan) {
            $this->redirect(route('order-books.shipments', $orderBook), navigate: true);
            return;
        }

        // Bersihkan item rencana muatan yang order / order_item aslinya sudah terhapus
        $this->plan->items()->whereDoesntHave('orderItem.order', function ($q) {
            $q->where('order_book_id', $this->orderBook->id);
        })->delete();
        $this->plan->load([
            'items.orderItem.item.category',
            'items.orderItem.order.customer',
            'batches.warehouse',
        ]);

        // Initialize state
        foreach ($this->plan->items as $planItem) {
            if (!$planItem->orderItem || !$planItem->orderItem->order) continue;
            $itemId = $planItem->orderItem->item_id;
            $batch = $planItem->batch_number;

            if (!isset($this->returns[$itemId][$batch])) $this->returns[$itemId][$batch] = 0;
            if (!isset($this->checkG[$itemId][$batch])) $this->checkG[$itemId][$batch] = false;
            if (!isset($this->checkS[$itemId][$batch])) $this->checkS[$itemId][$batch] = false;

            $this->returns[$itemId][$batch] += $planItem->return_quantity;
            $this->checkG[$itemId][$batch] = $this->checkG[$itemId][$batch] || $planItem->is_checked_g;
            $this->checkS[$itemId][$batch] = $this->checkS[$itemId][$batch] || $planItem->is_checked_s;
        }

        // Change 0 to empty string for cleaner UI
        foreach ($this->returns as $itemId => $batches) {
            foreach ($batches as $batch => $val) {
                if ($val == 0) $this->returns[$itemId][$batch] = '';
            }
        }

        // Initialize Kaleng & Tutup returns (always present for Petis production)
        $existingPetisReturns = ShipmentPetisReturn::where('shipment_plan_id', $this->plan->id)->get();
        foreach ($this->petisReturnItems as $petisItem) {
            for ($b = 1; $b <= $this->totalBatches; $b++) {
                $record = $existingPetisReturns->first(fn ($r) => $r->item_id == $petisItem->id && $r->batch_number == $b);
                $this->petisReturns[$petisItem->id][$b] = ($record && $record->quantity > 0) ? $record->quantity : '';
            }
        }
    }

    public function toggleCheck(int $itemId, int $batch, string $type)
    {
        $field = $type === 'G' ? 'checkG' : 'checkS';
        $currentValue = $this->$field[$itemId][$batch] ?? false;
        
        $temp = $this->$field;
        $temp[$itemId][$batch] = !$currentValue;
        $this->$field = $temp;

        // Update DB in transaction
        DB::transaction(function () use ($itemId, $batch, $type, $currentValue) {
            $planItems = $this->plan->items()->whereHas('orderItem', function($q) use ($itemId) {
                $q->where('item_id', $itemId);
            })->where('batch_number', $batch)->get();

            foreach ($planItems as $pi) {
                if ($type === 'G') $pi->update(['is_checked_g' => !$currentValue]);
                else $pi->update(['is_checked_s' => !$currentValue]);
            }
        });
    }

    public function updatedReturns($value, $key)
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $itemId = (int) $parts[0];
            $batch = (int) $parts[1];
            $retValue = (int) ($value ?: 0);

            try {
                $delta = $this->applyReturnChange($itemId, $batch, $retValue);

                if ($delta !== 0) {
                    $batchObj = $this->plan->batches->where('batch_number', $batch)->first();
                    $isShipped = $batchObj && $batchObj->status === 'shipped';

                    Flux::toast(
                        heading: 'Retur Disimpan',
                        text: $isShipped
                            ? "Retur dicatat: stok gudang " . ($delta > 0 ? "+{$delta}" : "{$delta}") . "."
                            : "Jumlah retur diperbarui.",
                        variant: 'success'
                    );
                }
            } catch (\Throwable $e) {
                \Log::error('Gagal memperbarui retur: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
                Flux::toast(
                    heading: 'Gagal Menyimpan Retur',
                    text: 'Terjadi kesalahan: ' . $e->getMessage(),
                    variant: 'danger'
                );
            }
        }
    }

    public function updatedPetisReturns($value, $key)
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $itemId = (int) $parts[0];
            $batch = (int) $parts[1];
            $retValue = max(0, (int) ($value ?: 0));

            try {
                $delta = $this->applyPetisReturnChange($itemId, $batch, $retValue);

                if ($delta !== 0) {
                    $itemName = $this->petisReturnItems->firstWhere('id', $itemId)?->name ?? 'Bahan Petis';
                    Flux::toast(
                        heading: "Retur {$itemName} Disimpan",
                        text: "Stok Gudang Petis & Bahan Baku Petis " . ($delta > 0 ? "+{$delta}" : "{$delta}") . ".",
                        variant: 'success'
                    );
                }
            } catch (\Throwable $e) {
                \Log::error('Gagal memperbarui retur kaleng/tutup: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
                Flux::toast(
                    heading: 'Gagal Menyimpan Retur',
                    text: 'Terjadi kesalahan: ' . $e->getMessage(),
                    variant: 'danger'
                );
            }
        }
    }

    public function saveAllReturns(): void
    {
        try {
            $totalDeltas = DB::transaction(function () {
                $deltas = 0;
                foreach ($this->returns as $itemId => $batches) {
                    foreach ($batches as $batchNumber => $val) {
                        $retVal = (int) ($val ?: 0);
                        $delta = $this->applyReturnChange((int)$itemId, (int)$batchNumber, $retVal);
                        $deltas += abs($delta);
                    }
                }
                foreach ($this->petisReturns as $itemId => $batches) {
                    foreach ($batches as $batchNumber => $val) {
                        $retVal = max(0, (int) ($val ?: 0));
                        $delta = $this->applyPetisReturnChange((int)$itemId, (int)$batchNumber, $retVal);
                        $deltas += abs($delta);
                    }
                }
                return $deltas;
            });

            Flux::toast(
                heading: 'Retur Berhasil Disimpan',
                text: $totalDeltas > 0
                    ? 'Stok gudang otomatis disesuaikan dan mutasi retur telah dicatat.'
                    : 'Data retur telah tersimpan rapi.',
                variant: 'success'
            );
        } catch (\Throwable $e) {
            \Log::error('Gagal menyimpan retur: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            Flux::toast(
                heading: 'Gagal Menyimpan Retur',
                text: 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                variant: 'danger'
            );
        }
    }

    protected function applyReturnChange(int $itemId, int $batchNumber, int $newRetValue): int
    {
        return DB::transaction(function () use ($itemId, $batchNumber, $newRetValue) {
            // Kunci ShipmentBatch agar blur & klik tombol "Simpan Retur" bersamaan tidak menggandakan delta
            $batchObj = ShipmentBatch::where('shipment_plan_id', $this->plan->id)
                ->where('batch_number', $batchNumber)
                ->lockForUpdate()
                ->first();

            $planItems = $this->plan->items()->whereHas('orderItem', function($q) use ($itemId) {
                $q->where('item_id', $itemId);
            })->where('batch_number', $batchNumber)->lockForUpdate()->get();

            $maxMuatan = (int) $planItems->sum('quantity');
            $newRetValue = min(max(0, $newRetValue), $maxMuatan);

            $oldRetValue = (int) $planItems->sum('return_quantity');
            $delta = $newRetValue - $oldRetValue;

            if ($delta === 0) {
                return 0;
            }

            // Distribute new return quantity across ShipmentPlanItems
            $remaining = $newRetValue;
            foreach ($planItems as $pi) {
                if ($remaining >= $pi->quantity) {
                    $pi->update(['return_quantity' => $pi->quantity]);
                    $remaining -= $pi->quantity;
                } else {
                    $pi->update(['return_quantity' => $remaining]);
                    $remaining = 0;
                }
            }

            // Sync local returns property
            $this->returns[$itemId][$batchNumber] = $newRetValue ?: '';

            // Sync warehouse stock & mutation (outgoing stock is now managed via Penjualan Harian)
            if ($batchObj) {
                $this->syncStockAndMutationForReturn($itemId, $batchObj, $delta);
            }

            return $delta;
        });
    }

    protected function applyPetisReturnChange(int $itemId, int $batchNumber, int $newRetValue): int
    {
        return DB::transaction(function () use ($itemId, $batchNumber, $newRetValue) {
            $item = $this->petisReturnItems->firstWhere('id', $itemId);
            if (!$item) {
                return 0;
            }

            $petisWarehouse = Warehouse::where('name', 'Gudang Petis')->first();
            if (!$petisWarehouse) {
                return 0;
            }

            $newRetValue = max(0, $newRetValue);

            $record = ShipmentPetisReturn::where('shipment_plan_id', $this->plan->id)
                ->where('batch_number', $batchNumber)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->first();

            $oldRetValue = (int) ($record?->quantity ?? 0);
            $oldEntryDate = $record?->return_date?->format('Y-m-d');
            $delta = $newRetValue - $oldRetValue;

            if ($delta === 0) {
                return 0;
            }

            $effectiveDate = $this->returnDate ?: ($oldEntryDate ?? now()->format('Y-m-d'));

            if ($newRetValue > 0) {
                if ($record) {
                    $record->update([
                        'quantity' => $newRetValue,
                        'return_date' => $effectiveDate,
                        'user_id' => auth()->id() ?? 1,
                    ]);
                } else {
                    ShipmentPetisReturn::create([
                        'shipment_plan_id' => $this->plan->id,
                        'batch_number' => $batchNumber,
                        'item_id' => $itemId,
                        'quantity' => $newRetValue,
                        'return_date' => $effectiveDate,
                        'user_id' => auth()->id() ?? 1,
                    ]);
                }
            } elseif ($record) {
                $record->delete();
            }

            $this->petisReturns[$itemId][$batchNumber] = $newRetValue ?: '';

            $salesmanName = $this->orderBook->employee?->name ?? 'Sales';
            $marketName = $this->orderBook->market?->name ?? '-';

            // 1. Update WarehouseStock (Gudang Petis) + catat StockMutation
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $petisWarehouse->id, 'item_id' => $itemId],
                ['current_stock' => 0, 'physical_stock' => 0]
            );
            $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();

            if ($delta > 0) {
                $stock->update([
                    'current_stock' => $stock->current_stock + $delta,
                    'physical_stock' => $stock->physical_stock + $delta,
                ]);

                $mutation = new StockMutation([
                    'item_id' => $itemId,
                    'warehouse_id' => $petisWarehouse->id,
                    'user_id' => auth()->id() ?? 1,
                    'type' => 'in',
                    'quantity' => $delta,
                    'mutation_date' => $effectiveDate,
                    'transaction_category' => 'Retur',
                    'reference_type' => ShipmentPlan::class,
                    'reference_id' => $this->plan->id,
                    'sender_name' => "Sales: {$salesmanName}",
                    'notes' => "Retur {$item->name} (Bahan Petis) Muatan {$batchNumber} (Pasar {$marketName})",
                ]);
                $mutation->created_at = $effectiveDate . ' ' . now()->format('H:i:s');
                $mutation->save();
            } else {
                $absDelta = abs($delta);
                $stock->update([
                    'current_stock' => $stock->current_stock - $absDelta,
                    'physical_stock' => $stock->physical_stock - $absDelta,
                ]);

                $mutation = new StockMutation([
                    'item_id' => $itemId,
                    'warehouse_id' => $petisWarehouse->id,
                    'user_id' => auth()->id() ?? 1,
                    'type' => 'out',
                    'quantity' => $absDelta,
                    'mutation_date' => $effectiveDate,
                    'transaction_category' => 'Koreksi Retur',
                    'reference_type' => ShipmentPlan::class,
                    'reference_id' => $this->plan->id,
                    'sender_name' => "Sales: {$salesmanName}",
                    'notes' => "Koreksi Retur {$item->name} (Bahan Petis) Muatan {$batchNumber} (Pasar {$marketName})",
                ]);
                $mutation->created_at = $effectiveDate . ' ' . now()->format('H:i:s');
                $mutation->save();
            }

            // 2. Sinkronkan ke PetisRawMaterialEntry (kurangi di tanggal lama jika tanggal berubah, lalu tambah di tanggal baru)
            if ($oldEntryDate && $oldEntryDate !== $effectiveDate && $oldRetValue > 0) {
                $oldEntry = PetisRawMaterialEntry::where('warehouse_id', $petisWarehouse->id)
                    ->where('item_id', $itemId)
                    ->whereDate('date', $oldEntryDate)
                    ->where('type', PetisRawMaterialEntry::TYPE_PURCHASE)
                    ->lockForUpdate()
                    ->first();

                if ($oldEntry) {
                    $adjustedOldQty = (float) $oldEntry->quantity - $oldRetValue;
                    if ($adjustedOldQty > 0) {
                        $oldEntry->update([
                            'quantity' => $adjustedOldQty,
                            'user_id' => auth()->id() ?? 1,
                        ]);
                    } else {
                        $oldEntry->delete();
                    }
                }

                $entryDelta = $newRetValue;
            } else {
                $entryDelta = $delta;
            }

            $entry = PetisRawMaterialEntry::where('warehouse_id', $petisWarehouse->id)
                ->where('item_id', $itemId)
                ->whereDate('date', $effectiveDate)
                ->where('type', PetisRawMaterialEntry::TYPE_PURCHASE)
                ->lockForUpdate()
                ->first();

            $newEntryQty = (float) ($entry?->quantity ?? 0) + $entryDelta;
            if ($newEntryQty > 0) {
                if ($entry) {
                    $entry->update([
                        'quantity' => $newEntryQty,
                        'user_id' => auth()->id() ?? 1,
                    ]);
                } else {
                    PetisRawMaterialEntry::create([
                        'warehouse_id' => $petisWarehouse->id,
                        'item_id' => $itemId,
                        'date' => $effectiveDate,
                        'type' => PetisRawMaterialEntry::TYPE_PURCHASE,
                        'quantity' => $newEntryQty,
                        'notes' => "Retur dari Pasar {$marketName} (Muatan {$batchNumber})",
                        'user_id' => auth()->id() ?? 1,
                    ]);
                }
            } elseif ($entry) {
                $entry->delete();
            }

            return $delta;
        });
    }

    #[Computed]
    public function petisReturnItems()
    {
        $cat = ItemCategory::where('name', 'Bahan Baku Petis')->first();
        if (!$cat) {
            return collect();
        }

        return Item::where('item_category_id', $cat->id)
            ->whereIn('name', ['Kaleng', 'Tutup'])
            ->orderByRaw("CASE name WHEN 'Kaleng' THEN 1 WHEN 'Tutup' THEN 2 ELSE 3 END")
            ->get();
    }

    #[Computed]
    public function availableWarehouses()
    {
        return Warehouse::whereRaw('LOWER(name) NOT LIKE ?', ['%petis%'])
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    protected function syncStockAndMutationForReturn(int $itemId, ShipmentBatch $batchObj, int $delta): void
    {
        if ($delta === 0) return;

        $item = Item::with('category')->find($itemId);
        if (!$item) return;

        $isPetis = strtolower($item->category?->name ?? '') === 'petis';
        $petisWarehouse = Warehouse::where('name', 'Gudang Petis')->first();
        $petisWarehouseId = $petisWarehouse?->id;

        $chosenWarehouseId = !empty($this->returnWarehouses[$itemId])
            ? (int) $this->returnWarehouses[$itemId]
            : ($this->returnWarehouseId ? (int) $this->returnWarehouseId : null);

        $effectiveWarehouseId = ($isPetis && $petisWarehouseId)
            ? $petisWarehouseId
            : ($chosenWarehouseId ?? $batchObj->warehouse_id ?? Warehouse::first()?->id);

        if (!$effectiveWarehouseId) return;

        $targetDate = $this->returnDate ?: now()->format('Y-m-d');
        $batchDate = $batchObj->shipment_date ? $batchObj->shipment_date->format('Y-m-d') : $this->orderBook->book_date->format('Y-m-d');
        $salesmanName = $this->orderBook->employee?->name ?? 'Sales';

        DB::transaction(function () use ($itemId, $effectiveWarehouseId, $batchObj, $delta, $targetDate, $batchDate, $salesmanName, $isPetis, $petisWarehouseId) {
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $effectiveWarehouseId, 'item_id' => $itemId],
                ['current_stock' => 0, 'physical_stock' => 0]
            );
            $stock = WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();

            if ($delta > 0) {
                // Barang kembali ke gudang: Stok bertambah (+)
                $stock->update([
                    'current_stock' => $stock->current_stock + $delta,
                    'physical_stock' => $stock->physical_stock + $delta,
                ]);

                $mutation = new StockMutation([
                    'item_id' => $itemId,
                    'warehouse_id' => $effectiveWarehouseId,
                    'user_id' => auth()->id() ?? 1,
                    'type' => 'in',
                    'quantity' => $delta,
                    'mutation_date' => $targetDate,
                    'transaction_category' => 'Retur',
                    'reference_type' => ShipmentBatch::class,
                    'reference_id' => $batchObj->id,
                    'sender_name' => "Sales: {$salesmanName}",
                    'notes' => "Retur Pengiriman Muatan {$batchObj->batch_number} (Pasar {$this->orderBook->market->name})",
                ]);
                $mutation->created_at = $targetDate . ' ' . now()->format('H:i:s');
                $mutation->save();
            } else {
                // Koreksi retur: stok gudang dikurangi kembali (-)
                $absDelta = abs($delta);
                $stock->update([
                    'current_stock' => $stock->current_stock - $absDelta,
                    'physical_stock' => $stock->physical_stock - $absDelta,
                ]);

                $mutation = new StockMutation([
                    'item_id' => $itemId,
                    'warehouse_id' => $effectiveWarehouseId,
                    'user_id' => auth()->id() ?? 1,
                    'type' => 'out',
                    'quantity' => $absDelta,
                    'mutation_date' => $targetDate,
                    'transaction_category' => 'Koreksi Retur',
                    'reference_type' => ShipmentBatch::class,
                    'reference_id' => $batchObj->id,
                    'sender_name' => "Sales: {$salesmanName}",
                    'notes' => "Koreksi Pengurangan Retur Muatan {$batchObj->batch_number} (Pasar {$this->orderBook->market->name})",
                ]);
                $mutation->created_at = $targetDate . ' ' . now()->format('H:i:s');
                $mutation->save();
            }

            // Sinkronkan PetisSale jika item adalah petis
            if ($isPetis && $petisWarehouseId) {
                $petisCategory = ItemCategory::where('name', 'PETIS')
                    ->orWhereRaw('LOWER(name) = ?', ['petis'])
                    ->first();

                $petisKalengItem = $petisCategory
                    ? Item::where('item_category_id', $petisCategory->id)->where('name', 'KI')->first()
                    : null;
                $petisKalengItem ??= Item::where('code', 'like', '%032%')->first();

                $petisRefillItem = $petisCategory
                    ? Item::where('item_category_id', $petisCategory->id)->where('name', 'Rf')->first()
                    : null;
                $petisRefillItem ??= Item::where('code', 'like', '%033%')->first();

                $petisSale = PetisSale::firstOrNew([
                    'warehouse_id' => $petisWarehouseId,
                    'date' => $batchDate,
                    'salesman_name' => $salesmanName,
                ]);

                if ($petisKalengItem && $itemId == $petisKalengItem->id) {
                    $petisSale->retur_kaleng = max(0, ($petisSale->retur_kaleng ?? 0) + $delta);
                } elseif ($petisRefillItem && $itemId == $petisRefillItem->id) {
                    $petisSale->retur_refill = max(0, ($petisSale->retur_refill ?? 0) + $delta);
                }
                $petisSale->user_id = auth()->id() ?? 1;
                $petisSale->save();
            }
        });
    }

    #[Computed]
    public function totalBatches(): int
    {
        return $this->plan?->total_batches ?? 1;
    }

    #[Computed]
    public function itemRows()
    {
        if (!$this->plan) return collect();

        $items = [];

        foreach ($this->plan->items as $planItem) {
            if ($planItem->quantity <= 0) continue;
            if (!$planItem->orderItem || !$planItem->orderItem->order || !$planItem->orderItem->item) continue;

            $item = $planItem->orderItem->item;
            $itemId = $item->id;

            if (!isset($items[$itemId])) {
                $items[$itemId] = [
                    'item_id' => $itemId,
                    'name' => $item->name,
                    'category_name' => $item->category->name ?? 'Lain-lain',
                    'batches' => [],
                ];
            }

            $batch = $planItem->batch_number;
            if (!isset($items[$itemId]['batches'][$batch])) {
                $items[$itemId]['batches'][$batch] = 0;
            }

            $items[$itemId]['batches'][$batch] += $planItem->quantity;
        }

        $categoryOrder = [
            'GARAM', 'TNE', 'TNE POLOS', 'LOS', 'PETIS', 'SOHUN', 'AREN', 'TRASI'
        ];

        $itemOrder = [
            'GARAM' => ['B-32', 'K-20', 'G-20', 'KPL 1/4', 'KPL 1/2'],
            'TNE' => ['2 Kg', '3 Kg', 'KK 10', 'KK 20', '4K/10', '4K/20', '1/4 4,5', '1/2 4,5', '1/4 5', '1/2 5', '8 Kg', '9K/10', '9K/20', '10K/10', '10K/20'],
            'TNE POLOS' => ['PLS 1/2', 'PLS 1'],
            'LOS' => ['AGR 50', 'AGR 25', 'DS 50', 'DS 25', 'JGKR', 'JAWA', 'JMR', 'KRKTU', 'DLL'],
            'PETIS' => ['KI', 'Rf'],
            'SOHUN' => ['125', '75', '150', '300'],
            'AREN' => ['1/4 KCL', '1/2 KCL', '1/4 BSR', '1/2 BSR', 'LOS'],
            'TRASI' => ['A J', 'A W', 'LYR']
        ];

        uasort($items, function ($a, $b) use ($categoryOrder, $itemOrder) {
            $catIndexA = array_search(strtoupper($a['category_name']), $categoryOrder);
            $catIndexB = array_search(strtoupper($b['category_name']), $categoryOrder);

            $catIndexA = $catIndexA === false ? 999 : $catIndexA;
            $catIndexB = $catIndexB === false ? 999 : $catIndexB;

            if ($catIndexA === $catIndexB) {
                $catName = strtoupper($a['category_name']);
                if (isset($itemOrder[$catName])) {
                    $orderMap = array_map('strtoupper', $itemOrder[$catName]);
                    $itemIndexA = array_search(strtoupper($a['name']), $orderMap);
                    $itemIndexB = array_search(strtoupper($b['name']), $orderMap);

                    $itemIndexA = $itemIndexA === false ? 999 : $itemIndexA;
                    $itemIndexB = $itemIndexB === false ? 999 : $itemIndexB;

                    if ($itemIndexA === $itemIndexB) {
                        return strcmp($a['name'], $b['name']);
                    }
                    return $itemIndexA <=> $itemIndexB;
                }
                return strcmp($a['name'], $b['name']);
            }

            return $catIndexA <=> $catIndexB;
        });

        return collect($items);
    }

    #[Computed]
    public function totalTonase(): int
    {
        if (!$this->plan) return 0;

        $total = 0;
        foreach ($this->plan->items as $planItem) {
            if ($planItem->quantity > 0 && $planItem->orderItem && $planItem->orderItem->order && $planItem->orderItem->item) {
                $total += $planItem->quantity * $planItem->orderItem->item->weight;
            }
        }
        return $total;
    }

    public function render()
    {
        return view('livewire.order-books.print-shipments')
            ->title("Daftar Pengambilan — {$this->orderBook->market->name}")
            ->layout('layouts.print');
    }
}
