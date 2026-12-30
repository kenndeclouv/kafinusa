<?php

namespace App\Livewire\SalesSchedules;

use App\Models\Employee;
use App\Models\Market;
use App\Models\SalesSchedule;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';

    // Form Tambah / Edit satuan
    public ?int $editingId = null;
    public $salesId = null;
    public $dayOfWeek = '';
    public $marketId = '';

    // Form Rolling / Pindah Semua Pasar
    public $transferFromSalesId = null;
    public $transferToSalesId = null;

    public function mount(): void
    {
        Gate::authorize('sales_schedules:read');
    }

    // Day of week mapping
    public array $days = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        0 => 'Minggu',
    ];

    protected $rules = [
        'salesId' => 'required|exists:employees,id',
        'dayOfWeek' => 'required|integer|between:0,6',
        'marketId' => 'required|exists:markets,id',
    ];

    public function openAddModal(): void
    {
        Gate::authorize('sales_schedules:create');
        $this->reset(['editingId', 'salesId', 'dayOfWeek', 'marketId']);
        $this->resetValidation();
        $this->modal('schedule-form-modal')->show();
    }

    public function editSchedule(int $id): void
    {
        Gate::authorize('sales_schedules:update');
        $schedule = SalesSchedule::findOrFail($id);
        $this->editingId = $schedule->id;
        $this->salesId = $schedule->employee_id;
        $this->dayOfWeek = (string) $schedule->day_of_week;
        $this->marketId = $schedule->market_id;
        $this->resetValidation();
        $this->modal('schedule-form-modal')->show();
    }

    public function saveSchedule(): void
    {
        if ($this->editingId) {
            Gate::authorize('sales_schedules:update');
        } else {
            Gate::authorize('sales_schedules:create');
        }

        $this->validate();

        $exists = SalesSchedule::where('employee_id', $this->salesId)
            ->where('day_of_week', $this->dayOfWeek)
            ->where('market_id', $this->marketId)
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->exists();

        if ($exists) {
            Flux::toast(heading: 'Error', text: 'Jadwal ini sudah ada!', variant: 'danger');
            return;
        }

        if ($this->editingId) {
            SalesSchedule::findOrFail($this->editingId)->update([
                'employee_id' => $this->salesId,
                'day_of_week' => $this->dayOfWeek,
                'market_id' => $this->marketId,
            ]);
            $this->modal('schedule-form-modal')->close();
            $this->reset(['editingId', 'salesId', 'dayOfWeek', 'marketId']);
            Flux::toast(heading: 'Berhasil', text: 'Jadwal berhasil diperbarui.', variant: 'success');
        } else {
            SalesSchedule::create([
                'employee_id' => $this->salesId,
                'day_of_week' => $this->dayOfWeek,
                'market_id' => $this->marketId,
            ]);
            $this->reset(['marketId']);
            Flux::toast(heading: 'Berhasil', text: 'Jadwal berhasil ditambahkan.', variant: 'success');
        }

        unset($this->schedules);
    }

    public function openTransferModal(?int $fromSalesId = null): void
    {
        Gate::authorize('sales_schedules:update');
        $this->transferFromSalesId = $fromSalesId;
        $this->transferToSalesId = null;
        $this->resetValidation();
        $this->modal('transfer-schedule-modal')->show();
    }

    public function transferSchedules(): void
    {
        Gate::authorize('sales_schedules:update');

        $this->validate([
            'transferFromSalesId' => 'required|exists:employees,id',
            'transferToSalesId' => 'required|exists:employees,id|different:transferFromSalesId',
        ], [
            'transferFromSalesId.required' => 'Pilih sales asal.',
            'transferToSalesId.required' => 'Pilih sales tujuan.',
            'transferToSalesId.different' => 'Sales tujuan harus berbeda dari sales asal.',
        ]);

        try {
            $moved = 0;
            $skipped = 0;

            DB::transaction(function () use (&$moved, &$skipped) {
                $sources = SalesSchedule::where('employee_id', $this->transferFromSalesId)->get();
                foreach ($sources as $sch) {
                    $duplicate = SalesSchedule::where('employee_id', $this->transferToSalesId)
                        ->where('day_of_week', $sch->day_of_week)
                        ->where('market_id', $sch->market_id)
                        ->exists();

                    if ($duplicate) {
                        $sch->delete();
                        $skipped++;
                    } else {
                        $sch->update(['employee_id' => $this->transferToSalesId]);
                        $moved++;
                    }
                }
            });

            $fromName = Employee::find($this->transferFromSalesId)?->name ?? 'Sales asal';
            $toName = Employee::find($this->transferToSalesId)?->name ?? 'Sales tujuan';

            $this->modal('transfer-schedule-modal')->close();
            $this->reset(['transferFromSalesId', 'transferToSalesId']);
            unset($this->schedules);

            if ($moved === 0 && $skipped === 0) {
                Flux::toast(heading: 'Info', text: "{$fromName} tidak memiliki jadwal untuk dipindahkan.", variant: 'warning');
                return;
            }

            $msg = "{$moved} jadwal dari {$fromName} dipindahkan ke {$toName}.";
            if ($skipped > 0) {
                $msg .= " ({$skipped} duplikat digabung)";
            }

            Flux::toast(heading: 'Rolling Berhasil', text: $msg, variant: 'success');
        } catch (\Throwable $e) {
            \Log::error('Gagal rolling jadwal sales: ' . $e->getMessage());
            Flux::toast(heading: 'Gagal', text: 'Terjadi kesalahan saat memindahkan jadwal.', variant: 'danger');
        }
    }

    public function removeSchedule(int $id): void
    {
        Gate::authorize('sales_schedules:delete');
        SalesSchedule::findOrFail($id)->delete();
        unset($this->schedules);
        Flux::toast(heading: 'Berhasil', text: 'Jadwal berhasil dihapus.', variant: 'success');
    }

    #[Computed]
    public function sales()
    {
        return Employee::orderBy('name')->get();
    }

    #[Computed]
    public function markets()
    {
        return Market::orderBy('name')->get();
    }

    #[Computed]
    public function schedules(): array
    {
        $term = trim(mb_strtolower($this->search));
        $data = SalesSchedule::with(['employee', 'market'])->get();

        $grouped = [];
        foreach ($data as $schedule) {
            if ($term !== '') {
                $empName = mb_strtolower($schedule->employee?->name ?? '');
                $marketName = mb_strtolower($schedule->market?->name ?? '');
                $marketCode = mb_strtolower($schedule->market?->code ?? '');
                if (!str_contains($empName, $term) && !str_contains($marketName, $term) && !str_contains($marketCode, $term)) {
                    continue;
                }
            }
            $grouped[$schedule->employee_id][$schedule->day_of_week][] = $schedule;
        }
        return $grouped;
    }

    public function render()
    {
        return view('livewire.sales-schedules.index');
    }
}
