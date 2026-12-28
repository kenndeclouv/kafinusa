<?php

namespace App\Livewire\Items;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemPriceHistory;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Computed;
use Flux\Flux;

class Index extends Component
{
    use WithPagination;
    use WithFileUploads;

    public $search = '';
    public $categoryId = 'all';
    public $priceTypeFilter = 'all';
    public $tab = 'list'; // 'list' | 'price_history'
    public $sortBy = 'code';
    public $sortDirection = 'asc';

    public $itemId;
    public $item_category_id = '';
    public $code = '';
    public $name = '';
    public $voice_aliases = '';
    public $weight = '';
    public $photo;
    public $existingPhoto;
    
    public $prices = [];

    public $is_saleable = true;

    public $showItem = null;

    public function rules()
    {
        return [
            'item_category_id' => 'required|exists:item_categories,id',
            'code' => 'required|string|max:50|unique:items,code,' . $this->itemId,
            'name' => 'required|string|max:255',
            'voice_aliases' => 'nullable|string|max:1000',
            'weight' => 'required|integer|min:0',
            'photo' => 'nullable|image|max:2048',
            'prices' => 'array',
            'prices.*.name' => 'required|string|max:50',
            'prices.*.value' => 'required|integer|min:0',
            'is_saleable' => 'boolean',
        ];
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedCategoryId()
    {
        $this->resetPage();
    }

    public function updatedPriceTypeFilter()
    {
        $this->resetPage();
    }

    public function updatedTab()
    {
        $this->resetPage();
    }

    public function sort($column)
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    public function openCreateModal()
    {
        \Illuminate\Support\Facades\Gate::authorize('items:create');
        $this->reset(['itemId', 'item_category_id', 'code', 'name', 'voice_aliases', 'weight', 'photo', 'existingPhoto']);
        $this->is_saleable = true;
        $this->prices = [
            ['name' => 'normal', 'value' => ''],
        ];
        $this->resetValidation();
        $this->modal('create-item-modal')->show();
    }

    public function openEditModal($id)
    {
        \Illuminate\Support\Facades\Gate::authorize('items:update');
        $this->resetValidation();
        $item = Item::findOrFail($id);
        $this->itemId = $item->id;
        $this->item_category_id = $item->item_category_id;
        $this->code = $item->code;
        $this->name = $item->name;
        $this->voice_aliases = $item->voice_aliases ?? '';
        $this->weight = $item->weight;
        $this->is_saleable = (bool) $item->is_saleable;
        $this->reset('photo');
        $this->existingPhoto = $item->photo;
        $this->prices = [];
        if (is_array($item->prices)) {
            foreach ($item->prices as $name => $value) {
                $this->prices[] = ['name' => $name, 'value' => $value];
            }
        }
        $this->modal('create-item-modal')->show();
    }

    public function save()
    {
        \Illuminate\Support\Facades\Gate::authorize($this->itemId ? 'items:update' : 'items:create');
        $this->validate();

        $pricesJson = [];
        foreach ($this->prices as $price) {
            if (!empty($price['name'])) {
                // Konversi nama menjadi lowercase slug-like untuk key
                $key = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim($price['name'])));
                $pricesJson[$key] = (int) $price['value'];
            }
        }

        $data = [
            'item_category_id' => $this->item_category_id,
            'code' => $this->code,
            'name' => $this->name,
            'voice_aliases' => trim((string) $this->voice_aliases) !== '' ? trim((string) $this->voice_aliases) : null,
            'weight' => $this->weight,
            'prices' => $pricesJson,
            'is_saleable' => (bool) $this->is_saleable,
        ];

        if ($this->photo) {
            $data['photo'] = $this->photo->store('items', 'public');
        }

        Item::updateOrCreate(
            ['id' => $this->itemId],
            $data
        );

        $this->modal('create-item-modal')->close();

        Flux::toast(heading: 'Success', text: 'Barang berhasil disimpan.', variant: 'success');
    }

    public function delete($id)
    {
        \Illuminate\Support\Facades\Gate::authorize('items:delete');
        $item = Item::findOrFail($id);
        $item->delete();

        Flux::toast(heading: 'Success', text: 'Barang berhasil dihapus.', variant: 'success');
    }

    public function addPrice()
    {
        $this->prices[] = ['name' => '', 'value' => ''];
    }

    public function removePrice($index)
    {
        unset($this->prices[$index]);
        $this->prices = array_values($this->prices);
    }

    public function openShowModal($id)
    {
        $this->showItem = Item::with('category')->findOrFail($id);
        $this->modal('detail-item-modal')->show();
    }

    #[Computed]
    public function items()
    {
        return Item::query()
            ->with('category')
            ->when($this->search, fn($q) => $q->search($this->search))
            ->when($this->categoryId !== 'all' && $this->categoryId !== '', fn($q) => $q->where('item_category_id', (int) $this->categoryId))
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate(10);
    }

    #[Computed]
    public function priceHistories()
    {
        $term = trim((string) $this->search);

        return ItemPriceHistory::query()
            ->with(['item.category', 'changer'])
            ->when($this->categoryId !== 'all' && $this->categoryId !== '', function ($q) {
                $q->whereHas('item', fn($iq) => $iq->where('item_category_id', (int) $this->categoryId));
            })
            ->when($this->priceTypeFilter !== 'all' && $this->priceTypeFilter !== '', function ($q) {
                $q->where('price_type', $this->priceTypeFilter);
            })
            ->when($term !== '', function ($q) use ($term) {
                $like = "%{$term}%";
                $q->whereHas('item', function ($iq) use ($like) {
                    $iq->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhereHas('category', fn($cq) => $cq->where('name', 'like', $like));
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(15, pageName: 'historyPage');
    }

    #[Computed]
    public function availablePriceTypes(): array
    {
        $types = ['all' => 'Semua Tipe'];
        $dbTypes = ItemPriceHistory::select('price_type')->distinct()->pluck('price_type');
        foreach ($dbTypes as $t) {
            if ($t) {
                $types[$t] = ucwords(str_replace('_', ' ', $t));
            }
        }
        return $types;
    }

    #[Computed]
    public function categories()
    {
        return ItemCategory::orderBy('name')->pluck('name', 'id')->toArray();
    }

    public function render()
    {
        return view('livewire.items.index');
    }
}
