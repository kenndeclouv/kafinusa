<?php

namespace App\Livewire\Reports;

use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Market;
use App\Traits\SortsReportCategories;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class PrintDailyRecap extends Component
{
    use SortsReportCategories;

    #[Url]
    public string $month = '';

    #[Url]
    public ?int $categoryId = null;

    #[Url]
    public string $marketId = 'all';

    #[Url]
    public string $tab = 'diff'; // 'sales' | 'warehouse' | 'diff'

    public function mount(): void
    {
        abort_unless(
            auth()->user() && auth()->user()->can('reports:daily-recap'),
            403
        );

        if (empty($this->month)) {
            $this->month = now()->format('Y-m');
        }
        if (!$this->categoryId) {
            $this->categoryId = ItemCategory::where('name', 'TNE')->value('id')
                ?? ItemCategory::orderBy('name')->value('id');
        }
        if (!in_array($this->tab, ['sales', 'warehouse', 'diff'], true)) {
            $this->tab = 'diff';
        }
    }

    #[Computed]
    public function items()
    {
        if (!$this->categoryId) {
            return collect();
        }
        $cat = ItemCategory::find($this->categoryId);
        $items = Item::where('item_category_id', $this->categoryId)->get();
        return $cat ? $this->sortItems($items, $cat->name) : $items;
    }

    #[Computed]
    public function payload(): array
    {
        return DailyRecap::buildMonthlyPayload($this->month, $this->categoryId, $this->marketId);
    }

    #[Computed]
    public function marketLabel(): string
    {
        if ($this->marketId === 'all' || !is_numeric($this->marketId)) {
            return 'Semua Pasar';
        }
        return Market::find((int) $this->marketId)?->name ?? 'Semua Pasar';
    }

    #[Computed]
    public function categoryLabel(): string
    {
        return ItemCategory::find($this->categoryId)?->name ?? '-';
    }

    public function render()
    {
        return view('livewire.reports.print-daily-recap')
            ->title('Cetak Rekap Penjualan')
            ->layout('layouts.print');
    }
}
