<?php

namespace App\Livewire\Productions;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Production;
use App\Models\Team;
use App\Models\Warehouse;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Flux\Flux;
use Illuminate\Support\Facades\DB;

class Show extends Component
{
    public Warehouse $warehouse;
    public $date;
    public $selected_category_id;
    public $global_notes = '';
    
    public $grid = [];

    public function mount(Warehouse $warehouse)
    {
        $this->warehouse = $warehouse;
        $this->date = Carbon::today()->format('Y-m-d');
        $this->selected_category_id = ItemCategory::where('name', 'TNE')->first()?->id;

        $this->loadGrid();
    }

    public function updated($property)
    {
        if (in_array($property, ['date', 'selected_category_id'])) {
            $this->loadGrid();
        }

        if (str_starts_with($property, 'grid.')) {
            $parts = explode('.', $property);
            if (count($parts) >= 2) {
                $teamId = $parts[1];
                $this->saveRow($teamId);
            }
        }
    }

    public function updatedGlobalNotes($value)
    {
        Production::where('warehouse_id', $this->warehouse->id)
                  ->where('item_category_id', $this->selected_category_id)
                  ->whereDate('date', $this->date)
                  ->update(['notes' => $value]);
    }

    public function loadGrid()
    {
        $this->grid = [];
        
        if (!$this->selected_category_id) {
            return;
        }

        $teams = Team::where('warehouse_id', $this->warehouse->id)->orderBy('name')->get();
        $resultItems = $this->result_items;

        $existingProductions = Production::with(['results', 'rawMaterials'])
            ->where('warehouse_id', $this->warehouse->id)
            ->whereDate('date', $this->date)
            ->where('item_category_id', $this->selected_category_id)
            ->orderBy('id')
            ->get();
            
        $catName = strtolower(ItemCategory::find($this->selected_category_id)?->name ?? '');
        $defaultRawItemId = null;
        if (str_contains($catName, 'tne')) {
            $defaultRawItemId = Item::where('name', 'like', '%candi%')->first()?->id
                ?? Item::whereHas('category', fn($q) => $q->where('name', 'LOS'))->first()?->id;
        } elseif (str_contains($catName, 'aren')) {
            $defaultRawItemId = Item::where('item_category_id', $this->selected_category_id)->where('name', 'LOS')->first()?->id
                ?? Item::where('name', 'LOS')->first()?->id;
        }

        foreach ($teams as $team) {
            $prod = $existingProductions->firstWhere('team_name', $team->name);
            
            $results = [];
            foreach ($resultItems as $item) {
                if ($prod) {
                    $res = $prod->results->firstWhere('item_id', $item->id);
                    $results[$item->id] = ($res && $res->quantity > 0) ? ($res->quantity + 0) : '';
                } else {
                    $results[$item->id] = '';
                }
            }

            $rawMaterials = [];
            if ($prod && $prod->rawMaterials->isNotEmpty()) {
                foreach ($prod->rawMaterials as $rm) {
                    $rawMaterials[] = [
                        'raw_item_id' => $rm->raw_item_id,
                        'raw_quantity' => ($rm->raw_quantity > 0) ? ($rm->raw_quantity + 0) : '',
                    ];
                }
            } elseif ($prod && ($prod->raw_item_id || $prod->raw_quantity > 0)) {
                $rawMaterials[] = [
                    'raw_item_id' => $prod->raw_item_id,
                    'raw_quantity' => ($prod->raw_quantity > 0) ? ($prod->raw_quantity + 0) : '',
                ];
            } else {
                $rawMaterials[] = [
                    'raw_item_id' => $defaultRawItemId,
                    'raw_quantity' => '',
                ];
            }

            $totalRawQty = collect($rawMaterials)->sum(fn ($rm) => (float) ($rm['raw_quantity'] ?: 0));

            $this->grid[$team->id] = [
                'production_id' => $prod ? $prod->id : null,
                'team_name' => $team->name,
                'raw_item_id' => $rawMaterials[0]['raw_item_id'] ?? null,
                'raw_quantity' => $totalRawQty > 0 ? $totalRawQty : '',
                'raw_materials' => $rawMaterials,
                'results' => $results,
            ];
        }
    }

    public function addRawMaterialRow($teamId): void
    {
        abort_unless(auth()->user()->can('productions:create'), 403);
        if (!isset($this->grid[$teamId])) return;

        $this->grid[$teamId]['raw_materials'][] = [
            'raw_item_id' => null,
            'raw_quantity' => '',
        ];
    }

    public function removeRawMaterialRow($teamId, int $index): void
    {
        abort_unless(auth()->user()->can('productions:create'), 403);
        if (!isset($this->grid[$teamId]['raw_materials'][$index])) return;

        unset($this->grid[$teamId]['raw_materials'][$index]);
        $this->grid[$teamId]['raw_materials'] = array_values($this->grid[$teamId]['raw_materials']);

        if (empty($this->grid[$teamId]['raw_materials'])) {
            $this->grid[$teamId]['raw_materials'][] = [
                'raw_item_id' => null,
                'raw_quantity' => '',
            ];
        }

        $this->saveRow($teamId);
    }

    public function saveRow($teamId)
    {
        abort_unless(auth()->user()->can('productions:create'), 403);

        if (!isset($this->grid[$teamId])) return;

        $row = $this->grid[$teamId];
        $rawList = [];
        $rawQty = 0.0;
        foreach (($row['raw_materials'] ?? []) as $rm) {
            $q = (float) ($rm['raw_quantity'] ?: 0);
            $iid = !empty($rm['raw_item_id']) ? (int) $rm['raw_item_id'] : null;
            if ($iid && $q > 0) {
                $rawList[] = ['raw_item_id' => $iid, 'raw_quantity' => $q];
                $rawQty += $q;
            }
        }
        $this->grid[$teamId]['raw_quantity'] = $rawQty > 0 ? $rawQty : '';
        $this->grid[$teamId]['raw_item_id'] = $rawList[0]['raw_item_id'] ?? ($row['raw_materials'][0]['raw_item_id'] ?? null);

        $totalResultQty = 0;
        foreach ($row['results'] as $qty) {
            $totalResultQty += (float)($qty ?: 0);
        }

        $lockKey = "prod_save_{$this->warehouse->id}_{$this->selected_category_id}_{$teamId}_{$this->date}";

        \Illuminate\Support\Facades\Cache::lock($lockKey, 10)->block(5, function () use ($teamId, $row, $rawList, $rawQty, $totalResultQty) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($teamId, $row, $rawList, $rawQty, $totalResultQty) {
            // Kunci baris Team sebagai mutex agar dua request blur yang hampir bersamaan
            // tidak membuat record Production ganda untuk tim & tanggal yang sama.
            Team::where('id', $teamId)->lockForUpdate()->first();

            $matchingProds = Production::where('warehouse_id', $this->warehouse->id)
                ->where('item_category_id', $this->selected_category_id)
                ->where('team_name', $row['team_name'])
                ->whereDate('date', $this->date)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if (!empty($row['production_id']) && !$matchingProds->contains('id', $row['production_id'])) {
                $byId = Production::where('id', $row['production_id'])->lockForUpdate()->first();
                if ($byId) {
                    $matchingProds->push($byId);
                }
            }

            if ($rawQty <= 0 && $totalResultQty <= 0) {
                foreach ($matchingProds as $existingProd) {
                    $this->deleteProduction($existingProd);
                }
                $this->grid[$teamId]['production_id'] = null;
                return;
            }

            $rawItemId = $rawList[0]['raw_item_id'] ?? (!empty($row['raw_item_id']) ? $row['raw_item_id'] : null);

            /** @var Production|null $prod */
            $prod = $matchingProds->shift();

            // Bersihkan jika ada record Production duplikat dari input paralel sebelumnya
            foreach ($matchingProds as $duplicate) {
                $this->deleteProduction($duplicate);
            }

            if ($prod) {
                $this->reverseMutations($prod);
                $prod->update([
                    'raw_quantity' => $rawQty,
                    'raw_item_id' => $rawItemId,
                    'notes' => $this->global_notes,
                ]);
                $prod->results()->delete();
                $prod->rawMaterials()->delete();
            } else {
                $prod = Production::create([
                    'warehouse_id' => $this->warehouse->id,
                    'item_category_id' => $this->selected_category_id,
                    'team_name' => $row['team_name'],
                    'date' => $this->date,
                    'raw_item_id' => $rawItemId,
                    'raw_quantity' => $rawQty,
                    'user_id' => auth()->id(),
                    'notes' => $this->global_notes,
                ]);
            }

            $this->grid[$teamId]['production_id'] = $prod->id;

            foreach ($rawList as $rm) {
                $prod->rawMaterials()->create([
                    'raw_item_id' => $rm['raw_item_id'],
                    'raw_quantity' => $rm['raw_quantity'],
                ]);
            }

            foreach ($row['results'] as $itemId => $qty) {
                if ((float)$qty > 0) {
                    $prod->results()->create([
                        'item_id' => $itemId,
                        'quantity' => (float)$qty,
                    ]);
                }
            }

            $prod->unsetRelation('stockMutations');
            $prod->unsetRelation('results');
            $prod->load('results.item');
            $prod->processMutations();
            });
        });
    }

    public function reverseMutations(Production $prod)
    {
        $mutations = $prod->stockMutations()->lockForUpdate()->get();

        foreach ($mutations as $mutation) {
            $stock = \App\Models\WarehouseStock::firstOrCreate(
                ['warehouse_id' => $mutation->warehouse_id, 'item_id' => $mutation->item_id],
                ['current_stock' => 0, 'physical_stock' => 0]
            );
            $stock = \App\Models\WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
            if ($mutation->type === 'in') {
                $stock->current_stock -= $mutation->quantity;
                $stock->physical_stock -= $mutation->quantity;
            } else {
                $stock->current_stock += $mutation->quantity;
                $stock->physical_stock += $mutation->quantity;
            }
            $stock->save();
            $mutation->delete();
        }
    }

    public function deleteProduction(Production $prod)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($prod) {
            $this->reverseMutations($prod);
            $prod->results()->delete();
            $prod->delete();
        });
    }

    #[Computed]
    public function raw_items()
    {
        if (!$this->selected_category_id) return collect();
        $category = ItemCategory::find($this->selected_category_id);
        if (!$category) return collect();

        $query = Item::with('category')->orderBy('name');
        $catName = strtolower($category->name);

        if (str_contains($catName, 'tne')) {
            $query->whereHas('category', fn($q) => $q->where('name', 'LOS'));
        } elseif (str_contains($catName, 'aren')) {
            $query->where('item_category_id', $category->id);
        } else {
            $query->whereHas('category', fn($q) => $q->where('name', 'LOS'));
        }

        return $query->get();
    }

    #[Computed]
    public function spreadsheet_title()
    {
        $catName = strtolower(ItemCategory::find($this->selected_category_id)?->name ?? '');
        if (str_contains($catName, 'tne')) {
            return 'TNE NAGA TERBANG';
        } elseif (str_contains($catName, 'aren')) {
            return 'AREN NAGA TERBANG';
        }
        return strtoupper($catName);
    }

    #[Computed]
    public function categories()
    {
        return ItemCategory::where('name', 'like', '%TNE%')
            ->orWhere('name', 'like', '%AREN%')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    #[Computed]
    public function result_items()
    {
        if (!$this->selected_category_id) return collect();
        return Item::where('item_category_id', $this->selected_category_id)->orderBy('weight', 'asc')->get();
    }



    #[Computed]
    public function summary()
    {
        $L = 0;
        $P = 0;

        $resultItems = $this->result_items->keyBy('id');
        $rawItems = collect($this->raw_items)->keyBy('id');

        foreach ($this->grid as $teamId => $row) {
            $rms = $row['raw_materials'] ?? [];
            if (!empty($rms)) {
                foreach ($rms as $rm) {
                    $q = (float) ($rm['raw_quantity'] ?? 0);
                    $iid = $rm['raw_item_id'] ?? null;
                    if ($q > 0 && $iid && isset($rawItems[$iid])) {
                        $P += $q * $rawItems[$iid]->weight;
                    }
                }
            } else {
                $rawQty = (float)($row['raw_quantity'] ?? 0);
                $rawItemId = $row['raw_item_id'] ?? null;
                if ($rawQty > 0 && $rawItemId && isset($rawItems[$rawItemId])) {
                    $P += $rawQty * $rawItems[$rawItemId]->weight;
                }
            }

            foreach ($row['results'] ?? [] as $itemId => $qty) {
                $qty = (float)$qty;
                if ($qty > 0 && isset($resultItems[$itemId])) {
                    $L += $qty * $resultItems[$itemId]->weight;
                }
            }
        }

        return [
            'L' => $L / 1000,
            'P' => $P / 1000,
            'selisih' => ($L - $P) / 1000,
        ];
    }

    public function formatQty($qty)
    {
        if ($qty == 0) return '0';
        $formatted = number_format($qty, 2, ',', '.');
        $formatted = rtrim($formatted, '0');
        $formatted = rtrim($formatted, ',');
        return $formatted;
    }

    public function render()
    {
        return view('livewire.productions.show');
    }
}
