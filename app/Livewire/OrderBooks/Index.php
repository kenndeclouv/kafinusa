<?php

namespace App\Livewire\OrderBooks;

use App\Models\OrderBook;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;
use Flux\Flux;

class Index extends Component
{
    use WithPagination;

    public array $selected = [];
    public bool $selectAll = false;

    public $sortBy = 'book_date';
    public $sortDirection = 'desc';

    public $editingBookId = null;
    public $market_id;
    public $employee_id;
    public $book_date;
    public $status = 'draft';

    // Generator properties
    public $generateStartDate = '';
    public $generateEndDate = '';

    public $filterMonth;
    public $filterDate = '';
    public $search = '';
    public bool $hasCustomSort = false;

    public function mount()
    {
        abort_unless(auth()->user() && auth()->user()->hasAnyPermission(['order_books:read', 'order_books:read-self']), 403, 'Unauthorized.');
        $this->filterMonth = now()->format('Y-m');

        // Pada tanggal 1 & 2, jika di bulan baru belum ada buku order,
        // otomatis tampilkan buku order bulan lalu (jika belum ditutup) agar buku order tanggal 31 langsung terlihat
        if (now()->day <= 2) {
            $hasCurrentMonth = OrderBook::whereBetween('book_date', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])->exists();

            if (!$hasCurrentMonth) {
                $lastMonthKey = now()->subMonth()->format('Y-m');
                $isLastMonthLocked = \App\Models\MonthlyBackup::isLocked(now()->subMonth()->startOfMonth());
                if (!$isLastMonthLocked) {
                    $this->filterMonth = $lastMonthKey;
                }
            }
        }
    }

    public function updatedFilterMonth()
    {
        $this->filterDate = '';
        $this->resetPage();
    }

    public function updatedFilterDate()
    {
        if (filled($this->filterDate)) {
            $this->filterMonth = 'all';
        }
        $this->resetPage();
    }

    public function setQuickDate(string $mode): void
    {
        if ($mode === 'today') {
            $this->filterDate = now()->toDateString();
            $this->filterMonth = 'all';
        } elseif ($mode === 'yesterday') {
            $this->filterDate = now()->subDay()->toDateString();
            $this->filterMonth = 'all';
        } elseif ($mode === 'tomorrow') {
            $this->filterDate = now()->addDay()->toDateString();
            $this->filterMonth = 'all';
        } else {
            $this->filterDate = '';
            $this->filterMonth = now()->format('Y-m');
        }
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function rules()
    {
        return [
            'market_id' => [
                'required',
                'exists:markets,id',
                \Illuminate\Validation\Rule::unique('order_books', 'market_id')
                    ->where(fn ($query) => $query->where('book_date', $this->book_date))
                    ->ignore($this->editingBookId)
            ],
            'employee_id' => 'required|exists:employees,id',
            'book_date' => 'required|date',
            'status' => 'required|in:draft,locked_for_delivery,completed',
        ];
    }

    public function messages()
    {
        return [
            'market_id.unique' => 'Pasar ini sudah memiliki buku order di tanggal yang dipilih.',
        ];
    }

    public function openCreateModal()
    {
        $this->resetValidation();
        $this->editingBookId = null;
        $this->market_id = null;
        $this->book_date = now()->addDay()->format('Y-m-d');
        $this->status = 'draft';
        
        if (auth()->user() && auth()->user()->employee) {
            $this->employee_id = auth()->user()->employee->id;
        } else {
            $this->employee_id = null;
        }
        
        $this->modal('create-book-modal')->show();
    }

    public function editBook($id)
    {
        $this->resetValidation();
        $book = OrderBook::findOrFail($id);
        
        if (!auth()->user()->can('order_books:bypass-lock') && \App\Models\MonthlyBackup::isLocked($book->book_date)) {
            Flux::toast(heading: 'Error', text: 'Buku Order bulan ini sudah ditutup (terkunci).', variant: 'danger');
            return;
        }

        $this->editingBookId = $book->id;
        $this->market_id = $book->market_id;
        $this->employee_id = $book->employee_id;
        $this->book_date = $book->book_date->format('Y-m-d');
        $this->status = $book->status;
        
        $this->modal('create-book-modal')->show();
    }

    public function save()
    {
        $this->validate();
        
        if (!auth()->user()->can('order_books:bypass-lock') && \App\Models\MonthlyBackup::isLocked($this->book_date)) {
            Flux::toast(heading: 'Error', text: 'Tidak dapat menyimpan. Buku Order untuk bulan ini sudah ditutup (terkunci).', variant: 'danger');
            return;
        }

        if ($this->editingBookId) {
            $book = OrderBook::findOrFail($this->editingBookId);
            $book->update([
                'market_id' => $this->market_id,
                'employee_id' => $this->employee_id,
                'book_date' => $this->book_date,
                'status' => $this->status,
            ]);
            $message = 'Buku Order berhasil diperbarui.';
            $redirect = false;
        } else {
            $book = OrderBook::create([
                'market_id' => $this->market_id,
                'employee_id' => $this->employee_id,
                'book_date' => $this->book_date,
                'status' => 'draft',
            ]);
            $message = 'Buku Order berhasil dibuat.';
            $redirect = true;
        }

        $this->modal('create-book-modal')->close();
        Flux::toast(heading: 'Success', text: $message, variant: 'success');
        
        if ($redirect) {
            return $this->redirect(route('order-books.show', $book->id), navigate: true);
        }
    }

    public function openGenerateModal()
    {
        \Illuminate\Support\Facades\Gate::authorize('order_books:generate');

        $this->generateStartDate = now()->format('Y-m-d');
        $this->generateEndDate = now()->addDays(6)->format('Y-m-d'); // 1 minggu
        $this->modal('generate-books-modal')->show();
    }

    public function generateFromSchedule()
    {
        \Illuminate\Support\Facades\Gate::authorize('order_books:generate');

        $this->validate([
            'generateStartDate' => 'required|date',
            'generateEndDate' => 'required|date|after_or_equal:generateStartDate',
        ]);

        $startDate = \Carbon\Carbon::parse($this->generateStartDate);
        $endDate = \Carbon\Carbon::parse($this->generateEndDate);
        
        $schedules = \App\Models\SalesSchedule::all();
        $generatedCount = 0;

        for ($date = $startDate; $date->lte($endDate); $date->addDay()) {
            // Check libur jumat (Jumat = 5 in Carbon dayOfWeekIso, 5 is Friday. Wait, Carbon->dayOfWeek 0=Sun, 1=Mon, 5=Fri).
            // Atau tanggal merah (bisa dikembangkan nanti pake API/table libur, tapi sementara bypass Jumat dulu)
            if ($date->dayOfWeek === \Carbon\Carbon::FRIDAY) {
                continue;
            }

            // Get schedules for this dayOfWeek (0=Minggu, 1=Senin, ..., 6=Sabtu)
            $dayOfWeek = $date->dayOfWeek;
            
            $daySchedules = $schedules->where('day_of_week', $dayOfWeek);
            
            foreach ($daySchedules as $sch) {
                // Check if exists
                $exists = OrderBook::where('book_date', $date->format('Y-m-d'))
                    ->where('market_id', $sch->market_id)
                    ->exists();

                if (!$exists) {
                    OrderBook::create([
                        'employee_id' => $sch->employee_id,
                        'market_id' => $sch->market_id,
                        'book_date' => $date->format('Y-m-d'),
                        'status' => 'draft',
                    ]);
                    $generatedCount++;
                }
            }
        }

        $this->modal('generate-books-modal')->close();
        
        if ($generatedCount > 0) {
            Flux::toast(heading: 'Success', text: "$generatedCount Buku Order berhasil dibuat.", variant: 'success');
        } else {
            Flux::toast(heading: 'Info', text: 'Tidak ada Buku Order baru yang dibuat (sudah ada semua).', variant: 'info');
        }
    }

    public function sort($column)
    {
        $this->hasCustomSort = true;
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    public function delete($id)
    {
        \Illuminate\Support\Facades\Gate::authorize('order_books:delete');

        $orderBook = OrderBook::with('shipmentPlan.batches')->findOrFail($id);
        
        if (!auth()->user()->can('order_books:bypass-lock') && \App\Models\MonthlyBackup::isLocked($orderBook->book_date)) {
            Flux::toast(heading: 'Error', text: 'Buku Order bulan ini sudah ditutup (terkunci).', variant: 'danger');
            return;
        }

        if ($orderBook->shipmentPlan && $orderBook->shipmentPlan->batches->where('status', 'shipped')->isNotEmpty()) {
            Flux::toast(heading: 'Tidak Dapat Dihapus', text: 'Buku Order memiliki muatan yang sudah terkirim dan memotong stok gudang.', variant: 'danger');
            return;
        }

        $orderBook->delete();

        Flux::toast(heading: 'Success', text: 'Buku Order berhasil dihapus.', variant: 'success');
    }

    public function deleteSelected()
    {
        \Illuminate\Support\Facades\Gate::authorize('order_books:delete');

        if (empty($this->selected)) {
            return;
        }

        $books = OrderBook::with('shipmentPlan.batches')->whereIn('id', $this->selected)->get();

        foreach ($books as $book) {
            if (!auth()->user()->can('order_books:bypass-lock') && \App\Models\MonthlyBackup::isLocked($book->book_date)) {
                Flux::toast(heading: 'Error', text: 'Beberapa Buku Order sudah ditutup dan tidak dapat dihapus.', variant: 'danger');
                return;
            }

            if ($book->shipmentPlan && $book->shipmentPlan->batches->where('status', 'shipped')->isNotEmpty()) {
                Flux::toast(heading: 'Tidak Dapat Dihapus', text: 'Beberapa Buku Order memiliki muatan yang sudah terkirim dan memotong stok gudang.', variant: 'danger');
                return;
            }
        }

        OrderBook::whereIn('id', $books->pluck('id'))->delete();
        
        $count = $books->count();
        $this->selected = [];
        $this->selectAll = false;

        Flux::toast(heading: 'Success', text: "$count Buku Order berhasil dihapus.", variant: 'success');
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selected = $this->orderBooks->pluck('id')->toArray();
        } else {
            $this->selected = [];
        }
    }

    public function updatedSelected()
    {
        $selectedIds = collect($this->selected)
            ->flatten()
            ->filter(fn ($v) => is_scalar($v) && $v !== '')
            ->map(fn ($v) => (string) $v)
            ->unique()
            ->values()
            ->all();

        $this->selected = $selectedIds;

        $currentPageIds = $this->orderBooks->pluck('id')->map(fn ($v) => (string) $v)->all();
        $this->selectAll = !empty($currentPageIds) && count(array_intersect($currentPageIds, $selectedIds)) === count($currentPageIds);
    }

    #[Computed]
    public function orderBooks()
    {
        $query = OrderBook::with(['market', 'employee', 'shipmentPlan.batches'])
            ->withCount('orders');

        if ($this->sortBy === 'book_date' && !$this->hasCustomSort && blank($this->filterDate)) {
            $today = now()->toDateString();
            $query->orderByRaw('CASE WHEN DATE(book_date) = ? THEN 0 ELSE 1 END ASC', [$today])
                  ->orderBy('book_date', $this->sortDirection);
        } else {
            $query->orderBy($this->sortBy, $this->sortDirection);
        }

        if (auth()->user() && auth()->user()->can('order_books:read-self') && !auth()->user()->can('order_books:read')) {
            $query->where('employee_id', auth()->user()->employee->id ?? 0);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->whereHas('market', function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('code', 'like', '%' . $this->search . '%');
                })->orWhereHas('employee', function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%');
                })->orWhere('status', 'like', '%' . $this->search . '%');
            });
        }

        if (filled($this->filterDate)) {
            $query->whereDate('book_date', $this->filterDate);
        } elseif ($this->filterMonth && $this->filterMonth !== 'all') {
            $parts = explode('-', $this->filterMonth);
            if (count($parts) === 2) {
                $startDate = "{$parts[0]}-{$parts[1]}-01";
                $endDate = \Carbon\Carbon::parse($startDate)->endOfMonth()->toDateString();
                $query->whereBetween('book_date', [$startDate, $endDate]);
            }
        }

        // Always hide locked months from order books index using indexed range queries (no lag)
        $lockedMonths = \Illuminate\Support\Facades\Cache::remember('all_locked_months', now()->addMinutes(10), function() {
            return \App\Models\MonthlyBackup::whereNotNull('locked_at')->pluck('month')->toArray();
        });

        if (!empty($lockedMonths)) {
            foreach ($lockedMonths as $lm) {
                $lmStart = "{$lm}-01";
                $lmEnd = \Carbon\Carbon::parse($lmStart)->endOfMonth()->toDateString();
                $query->whereNotBetween('book_date', [$lmStart, $lmEnd]);
            }
        }

        return $query->paginate(10);
    }

    #[Computed]
    public function availableMonths()
    {
        $oldest = OrderBook::min('book_date');
        $latest = OrderBook::max('book_date');
        
        $start = $oldest ? \Carbon\Carbon::parse($oldest)->startOfMonth() : now()->startOfMonth();
        $end = $latest ? \Carbon\Carbon::parse($latest)->startOfMonth() : now()->startOfMonth();
        
        if (now()->startOfMonth()->lt($start)) $start = now()->startOfMonth();
        if (now()->startOfMonth()->gt($end)) $end = now()->startOfMonth();
        
        $lockedMonths = \Illuminate\Support\Facades\Cache::remember('all_locked_months', now()->addMinutes(10), function() {
            return \App\Models\MonthlyBackup::whereNotNull('locked_at')->pluck('month')->toArray();
        });

        $months = [];
        $current = $end->copy();
        while ($current->gte($start)) {
            $monthKey = $current->format('Y-m');
            if (!in_array($monthKey, $lockedMonths)) {
                $months[$monthKey] = $current->translatedFormat('F Y');
            }
            $current = $current->subMonth();
        }
        
        return $months;
    }

    public function render()
    {
        return view('livewire.order-books.index', [
            'markets' => \App\Models\Market::all(),
            'employees' => \App\Models\Employee::all(),
        ]);
    }
}
