<?php

namespace App\Livewire\CompetitorPrices;

use App\Models\Competitor;
use App\Models\CompetitorPrice;
use App\Models\CompetitorPriceHistory;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemPriceHistory;
use App\Models\Market;
use Carbon\Carbon;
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
    public string $viewMode = 'current'; // 'current' | 'history'
    public string $historyMonth = '';

    // Form Modal Kompetitor
    public ?int $editingCompetitorId = null;
    public string $competitorName = '';
    public string $competitorNotes = '';
    public bool $competitorIsActive = true;

    public function mount(): void
    {
        Gate::authorize('competitor_prices:read');

        $this->historyMonth = now()->format('Y-m');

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

                $item = Item::find($itemId);
                $ourPrice = (int) data_get($item?->prices, $this->ourPriceType, 0);
                $this->recordHistory($competitorId, $itemId, $selectedMarketId, $ourPrice, (int) $cleaned);
            });

            unset($this->priceMatrix, $this->historyMatrix, $this->availableHistoryMonths);
        } catch (\Throwable $e) {
            \Log::error('Save competitor price error: ' . $e->getMessage());
            Flux::toast(heading: 'Gagal', text: 'Gagal menyimpan harga kompetitor.', variant: 'danger');
        }
    }

    protected function recordHistory(int $competitorId, int $itemId, ?int $marketId, int $ourPrice, int $compPrice): void
    {
        $today = now()->format('Y-m-d');
        $query = CompetitorPriceHistory::where('competitor_id', $competitorId)
            ->where('item_id', $itemId)
            ->where('our_price_type', $this->ourPriceType)
            ->whereDate('recorded_date', $today);

        if ($marketId === null) {
            $query->whereNull('market_id');
        } else {
            $query->where('market_id', $marketId);
        }

        $hist = $query->first();
        if ($hist) {
            $hist->update([
                'our_price' => $ourPrice,
                'competitor_price' => $compPrice,
                'recorded_by' => auth()->id(),
            ]);
        } else {
            CompetitorPriceHistory::create([
                'competitor_id' => $competitorId,
                'item_id' => $itemId,
                'market_id' => $marketId,
                'recorded_date' => $today,
                'our_price_type' => $this->ourPriceType,
                'our_price' => $ourPrice,
                'competitor_price' => $compPrice,
                'recorded_by' => auth()->id(),
            ]);
        }
    }

    public function saveSnapshot(): void
    {
        Gate::authorize('competitor_prices:update');

        $selectedMarketId = $this->marketId !== '' ? (int) $this->marketId : null;
        $matrix = $this->priceMatrix;
        $count = 0;

        DB::transaction(function () use ($matrix, $selectedMarketId, &$count) {
            foreach ($this->items as $item) {
                $ourPrice = (int) data_get($item->prices, $this->ourPriceType, 0);
                foreach ($this->competitors as $comp) {
                    $cell = $matrix[$item->id][$comp->id] ?? null;
                    $compPrice = $cell['price'] ?? null;
                    if ($compPrice === null && $ourPrice <= 0) {
                        continue;
                    }
                    $this->recordHistory(
                        $comp->id,
                        $item->id,
                        $selectedMarketId,
                        $ourPrice,
                        (int) ($compPrice ?? 0)
                    );
                    $count++;
                }
            }
        });

        unset($this->historyMatrix, $this->availableHistoryMonths);
        Flux::toast(
            heading: 'Snapshot Tersimpan',
            text: "Berhasil menyimpan {$count} riwayat harga untuk hari ini.",
            variant: 'success'
        );
    }

    #[Computed]
    public function availableHistoryMonths(): array
    {
        $options = [];
        $base = now()->startOfMonth();
        for ($i = 0; $i >= -12; $i--) {
            $d = $base->copy()->addMonths($i);
            $options[$d->format('Y-m')] = $d->translatedFormat('F Y');
        }

        $dbMonths = CompetitorPriceHistory::selectRaw("DATE_FORMAT(recorded_date, '%Y-%m') as ym")
            ->distinct()
            ->pluck('ym');

        foreach ($dbMonths as $ym) {
            if ($ym && !isset($options[$ym])) {
                $options[$ym] = Carbon::parse($ym . '-01')->translatedFormat('F Y');
            }
        }

        krsort($options);
        return $options;
    }

    #[Computed]
    public function historyMatrix(): array
    {
        $ym = $this->historyMonth ?: now()->format('Y-m');
        $start = Carbon::parse($ym . '-01')->startOfMonth()->format('Y-m-d');
        $end = Carbon::parse($ym . '-01')->endOfMonth()->format('Y-m-d');
        $selectedMarketId = $this->marketId !== '' ? (int) $this->marketId : null;

        $rows = CompetitorPriceHistory::whereBetween('recorded_date', [$start, $end])
            ->where('our_price_type', $this->ourPriceType)
            ->orderByDesc('recorded_date')
            ->orderByDesc('id')
            ->get();

        $ourPrices = [];
        $defaultCells = [];
        $overrideCells = [];

        // Fallback harga kita dari ItemPriceHistory s/d akhir bulan yang dipilih
        $itemIds = $this->items->pluck('id')->all();
        if (!empty($itemIds)) {
            $itemHistRows = ItemPriceHistory::whereIn('item_id', $itemIds)
                ->where('price_type', $this->ourPriceType)
                ->where('created_at', '<=', $end . ' 23:59:59')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get(['item_id', 'new_price']);
            foreach ($itemHistRows as $ih) {
                if (!isset($ourPrices[$ih->item_id]) && $ih->new_price > 0) {
                    $ourPrices[$ih->item_id] = (int) $ih->new_price;
                }
            }
        }

        foreach ($rows as $row) {
            if (!isset($ourPrices[$row->item_id]) && $row->our_price > 0) {
                $ourPrices[$row->item_id] = (int) $row->our_price;
            }
            if ($row->market_id === null) {
                if (!isset($defaultCells[$row->item_id][$row->competitor_id])) {
                    $defaultCells[$row->item_id][$row->competitor_id] = [
                        'price' => (int) $row->competitor_price,
                        'our_price' => (int) $row->our_price,
                        'date' => $row->recorded_date->translatedFormat('d M Y'),
                    ];
                }
            } elseif ($selectedMarketId !== null && (int) $row->market_id === $selectedMarketId) {
                if (!isset($overrideCells[$row->item_id][$row->competitor_id])) {
                    $overrideCells[$row->item_id][$row->competitor_id] = [
                        'price' => (int) $row->competitor_price,
                        'our_price' => (int) $row->our_price,
                        'date' => $row->recorded_date->translatedFormat('d M Y'),
                    ];
                }
            }
        }

        $cells = [];
        foreach ($this->items as $item) {
            foreach ($this->competitors as $comp) {
                if ($selectedMarketId !== null && isset($overrideCells[$item->id][$comp->id])) {
                    $c = $overrideCells[$item->id][$comp->id];
                    $cells[$item->id][$comp->id] = $c + ['is_override' => true, 'is_fallback' => false];
                } elseif (isset($defaultCells[$item->id][$comp->id])) {
                    $c = $defaultCells[$item->id][$comp->id];
                    $cells[$item->id][$comp->id] = $c + ['is_override' => false, 'is_fallback' => $selectedMarketId !== null];
                } else {
                    $cells[$item->id][$comp->id] = null;
                }
            }
        }

        return [
            'ourPrices' => $ourPrices,
            'cells' => $cells,
        ];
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
