<?php

namespace App\Livewire\MarketTargets;

use App\Models\Market;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $sortBy = 'name';
    public string $sortDirection = 'asc';

    /** @var array<int, float|string> */
    public array $targets = [];

    public function mount(): void
    {
        Gate::authorize('markets:read');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    public function updatedTargets($value, $marketId): void
    {
        Gate::authorize('markets:update');

        $market = Market::find((int) $marketId);
        if (!$market) {
            return;
        }

        $kg = max(0, (float) ($value ?: 0));
        $market->update(['daily_target_kg' => $kg]);
        $this->targets[(int) $marketId] = $kg;

        Flux::toast(
            heading: 'Target Disimpan',
            text: "Target harian {$market->name} diperbarui menjadi " . number_format($kg, 0, ',', '.') . " kg.",
            variant: 'success'
        );
    }

    #[Computed]
    public function markets()
    {
        $paginator = Market::query()
            ->when($this->search, fn ($q) => $q->search($this->search))
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate(15);

        foreach ($paginator as $m) {
            if (!array_key_exists($m->id, $this->targets)) {
                $this->targets[$m->id] = $m->daily_target_kg ? (float) $m->daily_target_kg : 0;
            }
        }

        return $paginator;
    }

    public function render()
    {
        return view('livewire.market-targets.index')
            ->title('Target Pasar');
    }
}
