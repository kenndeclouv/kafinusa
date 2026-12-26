<?php

namespace App\Livewire\Attendances;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Absensi Karyawan')]
class Index extends Component
{
    public string $activeTab = 'daily'; // daily | recap
    public string $selectedDate = '';
    public string $selectedMonth = '';
    public string $search = '';
    public string $statusFilter = 'all';

    // Modal Input / Edit Admin
    public ?int $formEmployeeId = null;
    public string $formEmployeeName = '';
    public string $formDate = '';
    public string $formStatus = 'hadir';
    public string $formCheckInTime = '';
    public string $formCheckOutTime = '';
    public string $formNotes = '';

    // Modal Preview Foto
    public ?string $previewPhotoUrl = null;
    public string $previewPhotoTitle = '';

    public function mount(): void
    {
        Gate::authorize('attendances:read');
        $this->selectedDate = now()->format('Y-m-d');
        $this->selectedMonth = now()->format('Y-m');
    }

    #[Computed]
    public function employees()
    {
        $term = trim($this->search);

        return Employee::query()
            ->when($term !== '', function ($q) use ($term) {
                $like = "%{$term}%";
                $q->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('position', 'like', $like)
                        ->orWhere('employee_id_number', 'like', $like);
                });
            })
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function dailyAttendances()
    {
        return Attendance::with('recorder:id,name')
            ->whereDate('date', $this->selectedDate)
            ->get()
            ->keyBy('employee_id');
    }

    #[Computed]
    public function dailyRows(): array
    {
        $map = $this->dailyAttendances;
        $rows = [];

        foreach ($this->employees as $emp) {
            $att = $map->get($emp->id);
            $status = $att?->status ?? 'belum';

            if ($this->statusFilter !== 'all' && $status !== $this->statusFilter) {
                continue;
            }

            $rows[] = [
                'employee' => $emp,
                'attendance' => $att,
                'status' => $status,
            ];
        }

        return $rows;
    }

    #[Computed]
    public function dailySummary(): array
    {
        $map = $this->dailyAttendances;
        $summary = [
            'hadir' => 0,
            'telat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpa' => 0,
            'libur' => 0,
            'belum' => 0,
        ];

        foreach ($this->employees as $emp) {
            $att = $map->get($emp->id);
            $st = $att?->status ?? 'belum';
            if (isset($summary[$st])) {
                $summary[$st]++;
            }
        }

        return $summary;
    }

    #[Computed]
    public function monthlyRecap(): array
    {
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $this->selectedMonth)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now()->startOfMonth();
        }
        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        $records = Attendance::whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $byEmpDay = [];
        foreach ($records as $rec) {
            $d = (int) $rec->date->format('j');
            $byEmpDay[$rec->employee_id][$d] = $rec;
        }

        $rows = [];
        foreach ($this->employees as $emp) {
            $counts = ['hadir' => 0, 'telat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'libur' => 0];
            $days = [];

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $rec = $byEmpDay[$emp->id][$d] ?? null;
                $days[$d] = $rec;
                if ($rec && isset($counts[$rec->status])) {
                    $counts[$rec->status]++;
                }
            }

            $totalRecorded = $counts['hadir'] + $counts['telat'] + $counts['izin'] + $counts['sakit'] + $counts['alpa'];
            $pct = $totalRecorded > 0 ? round((($counts['hadir'] + $counts['telat']) / $totalRecorded) * 100, 1) : 0;

            $rows[] = [
                'employee' => $emp,
                'days' => $days,
                'counts' => $counts,
                'pct' => $pct,
            ];
        }

        return [
            'month_label' => $monthStart->translatedFormat('F Y'),
            'month_start' => $monthStart,
            'days_in_month' => $daysInMonth,
            'rows' => $rows,
        ];
    }

    public function openEditModal(int $employeeId, ?string $date = null): void
    {
        $targetDate = $date ?: $this->selectedDate;
        $existing = Attendance::where('employee_id', $employeeId)
            ->whereDate('date', $targetDate)
            ->first();

        Gate::authorize($existing ? 'attendances:update' : 'attendances:create');

        $emp = Employee::findOrFail($employeeId);
        $this->formEmployeeId = $emp->id;
        $this->formEmployeeName = $emp->name;
        $this->formDate = Carbon::parse($targetDate)->format('Y-m-d');
        $this->formStatus = $existing?->status ?? Attendance::STATUS_HADIR;
        $this->formCheckInTime = $existing?->check_in_at?->format('H:i:s') ?? ($existing ? '' : now()->format('H:i:s'));
        $this->formCheckOutTime = $existing?->check_out_at?->format('H:i:s') ?? '';
        $this->formNotes = (string) ($existing?->notes ?? '');

        $this->resetValidation();
        $this->modal('attendance-form-modal')->show();
    }

    public function saveAttendance(): void
    {
        if (!$this->formEmployeeId) {
            return;
        }

        $existing = Attendance::where('employee_id', $this->formEmployeeId)
            ->whereDate('date', $this->formDate)
            ->first();

        Gate::authorize($existing ? 'attendances:update' : 'attendances:create');

        $this->validate([
            'formDate' => 'required|date',
            'formStatus' => 'required|in:hadir,telat,izin,sakit,alpa,libur',
            'formCheckInTime' => 'nullable|string|max:10',
            'formCheckOutTime' => 'nullable|string|max:10',
            'formNotes' => 'nullable|string|max:500',
        ]);

        $dateStr = Carbon::parse($this->formDate)->toDateString();

        $parseTime = function (string $timeStr) use ($dateStr): ?Carbon {
            $t = trim($timeStr);
            if ($t === '') {
                return null;
            }
            if (strlen($t) === 5) {
                $t .= ':00';
            }
            return Carbon::parse("{$dateStr} {$t}");
        };

        $checkInAt = in_array($this->formStatus, ['hadir', 'telat']) ? $parseTime($this->formCheckInTime) : null;
        $checkOutAt = in_array($this->formStatus, ['hadir', 'telat']) ? $parseTime($this->formCheckOutTime) : null;

        Attendance::updateOrCreate(
            ['employee_id' => $this->formEmployeeId, 'date' => $dateStr],
            [
                'status' => $this->formStatus,
                'check_in_at' => $checkInAt,
                'check_in_source' => $existing?->check_in_source ?: 'admin',
                'check_out_at' => $checkOutAt,
                'check_out_source' => $checkOutAt ? ($existing?->check_out_source ?: 'admin') : null,
                'notes' => trim($this->formNotes) !== '' ? trim($this->formNotes) : null,
                'recorded_by' => auth()->id(),
            ]
        );

        $this->modal('attendance-form-modal')->close();
        unset($this->dailyAttendances, $this->dailyRows, $this->dailySummary, $this->monthlyRecap);

        Flux::toast(
            heading: 'Absensi Disimpan',
            text: "{$this->formEmployeeName} — " . (Attendance::statusLabels()[$this->formStatus] ?? $this->formStatus),
            variant: 'success'
        );
    }

    public function deleteAttendance(int $id): void
    {
        Gate::authorize('attendances:delete');
        Attendance::findOrFail($id)->delete();
        unset($this->dailyAttendances, $this->dailyRows, $this->dailySummary, $this->monthlyRecap);

        Flux::toast(heading: 'Berhasil', text: 'Data absensi berhasil dihapus.', variant: 'success');
    }

    public function openPhotoPreview(string $url, string $title): void
    {
        $this->previewPhotoUrl = $url;
        $this->previewPhotoTitle = $title;
        $this->modal('attendance-photo-modal')->show();
    }

    public function render()
    {
        return view('livewire.attendances.index');
    }
}
