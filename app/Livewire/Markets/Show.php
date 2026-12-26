<?php

namespace App\Livewire\Markets;

use App\Models\Market;
use App\Models\Customer;
use App\Models\OrderBook;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use WithPagination;

    public Market $market;
    
    public $search = '';
    public $streakFilter = 'all';
    public $sortBy = 'name';
    public $sortDirection = 'asc';

    public function mount(Market $market)
    {
        $this->market = $market;
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedStreakFilter()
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

    #[Computed]
    public function marketOrderBookIds()
    {
        return OrderBook::where('market_id', $this->market->id)
            ->where('book_date', '<=', now()->toDateString())
            ->orderBy('book_date', 'desc')
            ->pluck('id');
    }

    #[Computed]
    public function allFilteredCustomersWithStreak()
    {
        $bookIds = $this->marketOrderBookIds;

        $list = $this->market->customers()
            ->when($this->search, function ($query) {
                $term = '%' . $this->search . '%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhereHas('category', fn ($q) => $q->where('name', 'like', $term));
                });
            })
            ->with(['category', 'orders' => function ($query) {
                $query->select('id', 'customer_id', 'order_book_id');
            }])
            ->orderBy($this->sortBy, $this->sortDirection)
            ->get();

        foreach ($list as $customer) {
            $customer->missed_streak = $customer->getMissedStreak($bookIds);
        }

        return $list;
    }

    #[Computed]
    public function streakCounts(): array
    {
        $all = $this->allFilteredCustomersWithStreak;

        return [
            'all' => $all->count(),
            '0' => $all->where('missed_streak', 0)->count(),
            '1' => $all->where('missed_streak', 1)->count(),
            '2' => $all->where('missed_streak', 2)->count(),
            '3' => $all->where('missed_streak', 3)->count(),
            '4+' => $all->where('missed_streak', '>', 3)->count(),
        ];
    }

    #[Computed]
    public function customers()
    {
        $filtered = $this->allFilteredCustomersWithStreak->filter(function ($c) {
            return match ((string) $this->streakFilter) {
                '0' => $c->missed_streak === 0,
                '1' => $c->missed_streak === 1,
                '2' => $c->missed_streak === 2,
                '3' => $c->missed_streak === 3,
                '4+' => $c->missed_streak > 3,
                default => true,
            };
        })->values();

        $perPage = 10;
        $page = $this->getPage();

        return new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    public function render()
    {
        return view('livewire.markets.show');
    }
}
