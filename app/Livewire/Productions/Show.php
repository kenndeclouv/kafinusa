<?php

namespace App\Livewire\Productions;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Production;
use App\Models\ProductionLock;
use App\Models\Team;
use App\Models\Warehouse;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class Show extends Component
{
    public Warehouse $warehouse;
    public $date;
    public $selected_category_id;
    public $global_notes = '';
    
    public $grid = [];
    public array $extraTeamIds = [];
    public string $adminPassword = '';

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
            $this->extraTeamIds = [];
            unset($this->lockRecord, $this->isCompleted, $this->isAdminUnlocked, $this->isLocked, $this->availableExtraTeams);
            $this->loadGrid();
        }

        if (str_starts_with($property, 'grid.')) {
            if ($this->isLocked) {
                $this->loadGrid();
                return;
            }
            $parts = explode('.', $property);
            if (count($parts) >= 2) {
                $teamId = $parts[1];
                $this->saveRow($teamId);
            }
        }
    }

    public function updatedGlobalNotes($value)
    {
        if ($this->isLocked) return;

        Production::where('warehouse_id', $this->warehouse->id)
                  ->where('item_category_id', $this->selected_category_id)
                  ->whereDate('date', $this->date)
                  ->update(['notes' => $value]);
    }

    private function lockSessionKey(): string
    {
        return "{$this->warehouse->id}_{$this->selected_category_id}_{$this->date}";
    }

    #[Computed]
    public function lockRecord(): ?ProductionLock
    {
        if (!$this->selected_category_id || !$this->date) {
            return null;
        }

        return ProductionLock::where('warehouse_id', $this->warehouse->id)
            ->where('item_category_id', $this->selected_category_id)
            ->whereDate('date', $this->date)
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

        return (bool) (auth()->user()?->can('productions:bypass-lock')
            && session("unlocked_productions.{$this->lockSessionKey()}", false));
    }

    #[Computed]
    public function isLocked(): bool
    {
        return $this->isCompleted && !$this->isAdminUnlocked;
    }

    #[Computed]
    public function availableExtraTeams()
    {
        $usedTeamIds = array_map('intval', array_keys($this->grid));

        return Team::with('warehouse:id,name')
            ->when(!empty($usedTeamIds), fn ($q) => $q->whereNotIn('id', $usedTeamIds))
            ->orderBy('name')
            ->get();
    }

    public function openAddTempTeamModal(): void
    {
        abort_unless(auth()->user()->can('productions:create'), 403);
        if ($this->isLocked) {
            Flux::toast(heading: 'Terkunci', text: 'Input produksi sudah selesai. Buka kunci admin untuk mengubah tim.', variant: 'warning');
            return;
        }
        unset($this->availableExtraTeams);
        $this->modal('add-temp-team-modal')->show();
    }

    public function addTempTeam(int $teamId): void
    {
        abort_unless(auth()->user()->can('productions:create'), 403);
        if ($this->isLocked) return;

        $team = Team::find($teamId);
        if (!$team) return;

        if (!in_array($team->id, $this->extraTeamIds)) {
            $this->extraTeamIds[] = $team->id;
        }

        $this->loadGrid();
        unset($this->availableExtraTeams);
        $this->modal('add-temp-team-modal')->close();

        Flux::toast(
            heading: 'Tim Ditambahkan',
            text: "{$team->name} ditambahkan sementara untuk tanggal ini (tidak mengubah gudang asal).",
            variant: 'success'
        );
    }

    public function removeTempTeam(int $teamId): void
    {
        abort_unless(auth()->user()->can('productions:create'), 403);
        if ($this->isLocked) return;

        $row = $this->grid[$teamId] ?? null;
        if (!$row) return;

        $hasData = ((float) ($row['raw_quantity'] ?? 0) > 0)
            || collect($row['results'] ?? [])->sum(fn ($v) => (float) ($v ?: 0)) > 0;

        if ($hasData) {
            Flux::toast(
                heading: 'Tidak Bisa Dilepas',
                text: 'Kosongkan dulu hasil produksi & bahan baku tim ini sebelum melepas dari tanggal ini.',
                variant: 'warning'
            );
            return;
        }

        $this->extraTeamIds = array_values(array_filter($this->extraTeamIds, fn ($id) => (int) $id !== (int) $teamId));
        unset($this->grid[$teamId], $this->availableExtraTeams);
    }

    public function completeInput(): void
    {
        abort_unless(auth()->user()->can('productions:create'), 403);
        if (!$this->selected_category_id) return;

        // Pastikan tidak ada baris yang sudah isi BJ tetapi BB masih kosong
        $hasMissingRaw = collect($this->grid)->contains(function ($row) {
            $resTotal = collect($row['results'] ?? [])->sum(fn ($v) => (float) ($v ?: 0));
            $rawQty = (float) ($row['raw_quantity'] ?? 0);
            return $resTotal > 0 && $rawQty <= 0;
        });

        if ($hasMissingRaw) {
            $this->modal('complete-production-modal')->close();
            $this->modal('missing-raw-modal')->show();
            return;
        }

        ProductionLock::updateOrCreate(
            [
                'warehouse_id' => $this->warehouse->id,
                'item_category_id' => $this->selected_category_id,
                'date' => $this->date,
            ],
            [
                'locked_at' => now(),
                'locked_by' => auth()->id(),
            ]
        );

        session()->forget("unlocked_productions.{$this->lockSessionKey()}");
        unset($this->lockRecord, $this->isCompleted, $this->isAdminUnlocked, $this->isLocked);
        $this->modal('complete-production-modal')->close();

        Flux::toast(
            heading: 'Input Selesai & Dikunci',
            text: 'Data produksi tanggal ini sudah dikunci. Untuk mengedit kembali diperlukan password admin.',
            variant: 'success'
        );
    }

    public function openUnlockModal(): void
    {
        Gate::authorize('productions:bypass-lock');
        $this->adminPassword = '';
        $this->resetValidation('adminPassword');
        $this->modal('unlock-production-modal')->show();
    }

    public function unlockWithPassword(): void
    {
        Gate::authorize('productions:bypass-lock');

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

        session(["unlocked_productions.{$this->lockSessionKey()}" => true]);
        $this->adminPassword = '';
        $this->modal('unlock-production-modal')->close();
        unset($this->isAdminUnlocked, $this->isLocked);

        Flux::toast(
            heading: 'Kunci Edit Dibuka',
            text: 'Mode edit admin aktif. Jangan lupa kunci kembali setelah selesai.',
            variant: 'success'
        );
    }

    public function lockAgain(): void
    {
        Gate::authorize('productions:bypass-lock');
        session()->forget("unlocked_productions.{$this->lockSessionKey()}");
        unset($this->isAdminUnlocked, $this->isLocked);

        Flux::toast(
            heading: 'Dikunci Kembali',
            text: 'Input produksi kembali dikunci.',
            variant: 'success'
        );
    }

    public function loadGrid()
    {
        $this->grid = [];
        
        if (!$this->selected_category_id) {
            return;
        }

        $resultItems = $this->result_items;

        $existingProductions = Production::with(['results', 'rawMaterials'])
            ->where('warehouse_id', $this->warehouse->id)
            ->whereDate('date', $this->date)
            ->where('item_category_id', $this->selected_category_id)
            ->orderBy('id')
            ->get();

        // Gabungkan tim permanen gudang + tim sementara yg sudah punya data hari ini + tim sementara yg baru dipilih
        $existingTeamNames = $existingProductions->pluck('team_name')->filter()->unique()->values()->all();
        $teams = Team::with('warehouse:id,name')
            ->where('warehouse_id', $this->warehouse->id)
            ->when(!empty($existingTeamNames), fn ($q) => $q->orWhereIn('name', $existingTeamNames))
            ->when(!empty($this->extraTeamIds), fn ($q) => $q->orWhereIn('id', $this->extraTeamIds))
            ->orderBy('name')
            ->get();

        $this->global_notes = (string) ($existingProductions->first()?->notes ?? '');
            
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
                'home_warehouse' => $team->warehouse?->name,
                'is_temp' => (int) $team->warehouse_id !== (int) $this->warehouse->id,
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
        if ($this->isLocked) return;
        if (!isset($this->grid[$teamId])) return;

        $this->grid[$teamId]['raw_materials'][] = [
            'raw_item_id' => null,
            'raw_quantity' => '',
        ];
    }

    public function removeRawMaterialRow($teamId, int $index): void
    {
        abort_unless(auth()->user()->can('productions:create'), 403);
        if ($this->isLocked) return;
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
        if ($this->isLocked) return;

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
