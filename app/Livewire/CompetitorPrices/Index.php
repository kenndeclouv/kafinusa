<?php

namespace App\Livewire\CompetitorPrices;

use App\Models\Competitor;
use App\Models\CompetitorPrice;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Market;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Daftar Harga Kompetitor')]
class Index extends Component
{
    public string $search = '';
    public string $marketId = ''; // '' = Default / Global
    public string $ourPriceType = 'umum';
    public string $categoryId = '';

    // Form Modal Kompetitor
    public ?int $editingCompetitorId = null;
    public string $competitorName = '';
    public string $competitorNotes = '';
    public bool $competitorIsActive = true;

    public function mount(): void
    {
        Gate::authorize('competitor_prices:read');

        // Default kategori ke TNE jika tersedia
        $tne = ItemCategory::whereRaw('LOWER(TRIM(name)) = ?', ['tne'])->first();
        if ($tne) {
            $this->categoryId = (string) $tne->id;
        }
    }

    #[Computed]
    public function categories()
    {
        return ItemCategory::whereHas('items', fn ($q) => $q->saleable())
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function markets()
    {
        return Market::orderBy('name')->get(['id', 'name', 'code']);
    }

    #[Computed]
    public function competitors()
    {
        return Competitor::where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function allCompetitors()
    {
        return Competitor::orderBy('name')->get();
    }

    #[Computed]
    public function availablePriceTypes(): array
    {
        $types = ['umum' => 'Umum'];
        foreach (Item::saleable()->get(['prices']) as $item) {
            if (!is_array($item->prices)) {
                continue;
            }
            foreach (array_keys($item->prices) as $key) {
                if (!isset($types[$key])) {
                    $types[$key] = ucwords(str_replace('_', ' ', $key));
                }
            }
        }
        return $types;
    }

    #[Computed]
    public function items()
    {
        $term = trim($this->search);

        return Item::with('category')
            ->saleable()
            ->when($this->categoryId !== '' && $this->categoryId !== 'all', function ($query) {
                $query->where('item_category_id', (int) $this->categoryId);
            })
            ->when($term !== '', function ($query) use ($term) {
                $like = "%{$term}%";
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhereHas('category', fn ($q) => $q->where('name', 'like', $like));
                });
            })
            ->orderBy('item_category_id')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function priceMatrix(): array
    {
        $selectedMarketId = $this->marketId !== '' ? (int) $this->marketId : null;
        $marketNames = $this->markets->pluck('name', 'id')->all();

        $rows = CompetitorPrice::query()
            ->get(['competitor_id', 'item_id', 'market_id', 'price']);

        $defaultMap = [];
        $overrideMap = [];
        $allOverrides = []; // [item_id][competitor_id] => [['market_id', 'market_name', 'price'], ...]

        foreach ($rows as $row) {
            if ($row->market_id === null) {
                $defaultMap[$row->item_id][$row->competitor_id] = (int) $row->price;
            } else {
                $mId = (int) $row->market_id;
                if ($selectedMarketId !== null && $mId === $selectedMarketId) {
                    $overrideMap[$row->item_id][$row->competitor_id] = (int) $row->price;
                }
                $allOverrides[$row->item_id][$row->competitor_id][] = [
                    'market_id' => $mId,
                    'market_name' => $marketNames[$mId] ?? "Pasar #{$mId}",
                    'price' => (int) $row->price,
                ];
            }
        }

        $matrix = [];
        foreach ($this->items as $item) {
            foreach ($this->competitors as $comp) {
                $overrides = $allOverrides[$item->id][$comp->id] ?? [];
                usort($overrides, fn ($a, $b) => strcmp($a['market_name'], $b['market_name']));

                if ($selectedMarketId !== null && array_key_exists($comp->id, $overrideMap[$item->id] ?? [])) {
                    $matrix[$item->id][$comp->id] = [
                        'price' => $overrideMap[$item->id][$comp->id],
                        'is_override' => true,
                        'is_fallback' => false,
                        'overrides' => $overrides,
                    ];
                } elseif (array_key_exists($comp->id, $defaultMap[$item->id] ?? [])) {
                    $matrix[$item->id][$comp->id] = [
                        'price' => $defaultMap[$item->id][$comp->id],
                        'is_override' => false,
                        'is_fallback' => $selectedMarketId !== null,
                        'overrides' => $overrides,
                    ];
                } else {
                    $matrix[$item->id][$comp->id] = [
                        'price' => null,
                        'is_override' => false,
                        'is_fallback' => false,
                        'overrides' => $overrides,
                    ];
                }
            }
        }

        return $matrix;
    }

    public function savePrice(int $itemId, int $competitorId, $rawValue): void
    {
        Gate::authorize('competitor_prices:update');

        $selectedMarketId = $this->marketId !== '' ? (int) $this->marketId : null;
        $cleaned = preg_replace('/[^\d]/', '', (string) $rawValue);

        try {
            DB::transaction(function () use ($itemId, $competitorId, $selectedMarketId, $cleaned) {
                $existingQuery = CompetitorPrice::where('competitor_id', $competitorId)
                    ->where('item_id', $itemId);

                if ($selectedMarketId === null) {
                    $existingQuery->whereNull('market_id');
                } else {
                    $existingQuery->where('market_id', $selectedMarketId);
                }

                if ($cleaned === '' || (int) $cleaned <= 0) {
                    $existingQuery->delete();
                    return;
                }

                $existing = $existingQuery->first();
                if ($existing) {
                    $existing->update([
                        'price' => (int) $cleaned,
                        'updated_by' => auth()->id(),
                    ]);
                } else {
                    CompetitorPrice::create([
                        'competitor_id' => $competitorId,
                        'item_id' => $itemId,
                        'market_id' => $selectedMarketId,
                        'price' => (int) $cleaned,
                        'updated_by' => auth()->id(),
                    ]);
                }
            });

            unset($this->priceMatrix);
        } catch (\Throwable $e) {
            \Log::error('Save competitor price error: ' . $e->getMessage());
            Flux::toast(heading: 'Gagal', text: 'Gagal menyimpan harga kompetitor.', variant: 'danger');
        }
    }

    public function openCompetitorsModal(): void
    {
        Gate::authorize('competitors:read');
        $this->resetCompetitorForm();
        $this->modal('competitors-modal')->show();
    }

    public function editCompetitor(int $id): void
    {
        Gate::authorize('competitors:update');
        $comp = Competitor::findOrFail($id);
        $this->editingCompetitorId = $comp->id;
        $this->competitorName = $comp->name;
        $this->competitorNotes = (string) ($comp->notes ?? '');
        $this->competitorIsActive = (bool) $comp->is_active;
        $this->resetValidation();
    }

    public function resetCompetitorForm(): void
    {
        $this->editingCompetitorId = null;
        $this->competitorName = '';
        $this->competitorNotes = '';
        $this->competitorIsActive = true;
        $this->resetValidation();
    }

    public function saveCompetitor(): void
    {
        Gate::authorize($this->editingCompetitorId ? 'competitors:update' : 'competitors:create');

        $this->validate([
            'competitorName' => 'required|string|max:120',
            'competitorNotes' => 'nullable|string|max:500',
            'competitorIsActive' => 'boolean',
        ], [
            'competitorName.required' => 'Nama kompetitor wajib diisi.',
        ]);

        Competitor::updateOrCreate(
            ['id' => $this->editingCompetitorId],
            [
                'name' => trim($this->competitorName),
                'notes' => trim($this->competitorNotes) !== '' ? trim($this->competitorNotes) : null,
                'is_active' => $this->competitorIsActive,
            ]
        );

        $isEdit = $this->editingCompetitorId !== null;
        $this->resetCompetitorForm();
        unset($this->competitors, $this->allCompetitors, $this->priceMatrix);

        Flux::toast(
            heading: 'Berhasil',
            text: $isEdit ? 'Data kompetitor diperbarui.' : 'Kompetitor baru ditambahkan.',
            variant: 'success'
        );
    }

    public function deleteCompetitor(int $id): void
    {
        Gate::authorize('competitors:delete');
        Competitor::findOrFail($id)->delete();

        if ($this->editingCompetitorId === $id) {
            $this->resetCompetitorForm();
        }

        unset($this->competitors, $this->allCompetitors, $this->priceMatrix);

        Flux::toast(heading: 'Berhasil', text: 'Kompetitor berhasil dihapus.', variant: 'success');
    }

    public function render()
    {
        return view('livewire.competitor-prices.index');
    }
}
