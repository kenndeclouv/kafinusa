<?php

namespace App\Livewire\Attendances;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Absensi Saya')]
class CheckIn extends Component
{
    public ?float $lat = null;
    public ?float $lng = null;
    public ?float $accuracy = null;
    public string $notes = '';
    public ?string $photoDataUrl = null;

    // Form Izin / Sakit
    public string $leaveStatus = 'izin';
    public string $leaveDate = '';
    public string $leaveNotes = '';

    public function mount(): void
    {
        Gate::authorize('attendances:self');
        $this->leaveDate = now()->format('Y-m-d');
    }

    #[Computed]
    public function employee(): ?Employee
    {
        return auth()->user()?->employee;
    }

    #[Computed]
    public function todayAttendance(): ?Attendance
    {
        if (!$this->employee) {
            return null;
        }

        return Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', now()->toDateString())
            ->first();
    }

    #[Computed]
    public function monthlyHistory()
    {
        if (!$this->employee) {
            return collect();
        }

        return Attendance::where('employee_id', $this->employee->id)
            ->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->get();
    }

    private function storeCapturedPhoto(\Carbon\CarbonInterface $now): ?string
    {
        if (!$this->photoDataUrl) {
            return null;
        }

        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/', $this->photoDataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
            return null;
        }

        $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $path = 'attendances/' . $now->format('Y-m') . '/' . Str::uuid() . '.' . $ext;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function submitCheckIn(): void
    {
        Gate::authorize('attendances:self');

        if (!$this->employee) {
            Flux::toast(heading: 'Akun Belum Terhubung', text: 'Akun Anda belum terhubung dengan data Pegawai. Hubungi admin.', variant: 'danger');
            return;
        }

        $this->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $now = now();
        $today = $now->toDateString();

        $existing = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', $today)
            ->first();

        if ($existing && $existing->check_in_at) {
            Flux::toast(heading: 'Sudah Absen Masuk', text: 'Anda sudah tercatat absen masuk hari ini.', variant: 'warning');
            return;
        }

        $photoPath = $this->storeCapturedPhoto($now);

        Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'date' => $today],
            [
                'status' => Attendance::STATUS_HADIR,
                'check_in_at' => $now,
                'check_in_lat' => $this->lat,
                'check_in_lng' => $this->lng,
                'check_in_accuracy' => $this->accuracy,
                'check_in_photo' => $photoPath,
                'check_in_source' => 'self',
                'notes' => trim($this->notes) !== '' ? trim($this->notes) : ($existing?->notes),
                'recorded_by' => auth()->id(),
            ]
        );

        $this->reset(['photoDataUrl', 'notes']);
        unset($this->todayAttendance, $this->monthlyHistory);

        Flux::toast(
            heading: 'Absen Masuk Berhasil',
            text: 'Tercatat pada ' . $now->translatedFormat('d M Y, H:i:s'),
            variant: 'success'
        );
    }

    public function submitCheckOut(): void
    {
        Gate::authorize('attendances:self');

        if (!$this->employee) {
            return;
        }

        $this->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $now = now();
        $today = $now->toDateString();

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', $today)
            ->first();

        if (!$attendance || !$attendance->check_in_at) {
            Flux::toast(heading: 'Belum Absen Masuk', text: 'Silakan lakukan Absen Masuk terlebih dahulu.', variant: 'warning');
            return;
        }

        if ($attendance->check_out_at) {
            Flux::toast(heading: 'Sudah Absen Pulang', text: 'Anda sudah tercatat absen pulang hari ini.', variant: 'warning');
            return;
        }

        $photoPath = $this->storeCapturedPhoto($now);

        $mergedNotes = trim($this->notes) !== ''
            ? trim(($attendance->notes ? $attendance->notes . ' | Pulang: ' : '') . trim($this->notes))
            : $attendance->notes;

        $attendance->update([
            'check_out_at' => $now,
            'check_out_lat' => $this->lat,
            'check_out_lng' => $this->lng,
            'check_out_accuracy' => $this->accuracy,
            'check_out_photo' => $photoPath,
            'check_out_source' => 'self',
            'notes' => $mergedNotes,
        ]);

        $this->reset(['photoDataUrl', 'notes']);
        unset($this->todayAttendance, $this->monthlyHistory);

        Flux::toast(
            heading: 'Absen Pulang Berhasil',
            text: 'Tercatat pada ' . $now->translatedFormat('d M Y, H:i:s'),
            variant: 'success'
        );
    }

    public function openLeaveModal(): void
    {
        Gate::authorize('attendances:self');
        $this->leaveStatus = Attendance::STATUS_IZIN;
        $this->leaveDate = now()->format('Y-m-d');
        $this->leaveNotes = '';
        $this->resetValidation();
        $this->modal('leave-request-modal')->show();
    }

    public function submitLeave(): void
    {
        Gate::authorize('attendances:self');

        if (!$this->employee) {
            Flux::toast(heading: 'Akun Belum Terhubung', text: 'Akun Anda belum terhubung dengan data Pegawai.', variant: 'danger');
            return;
        }

        $this->validate([
            'leaveStatus' => 'required|in:izin,sakit',
            'leaveDate' => 'required|date',
            'leaveNotes' => 'required|string|max:500',
        ], [
            'leaveNotes.required' => 'Alasan izin / sakit wajib diisi.',
        ]);

        $dateStr = Carbon::parse($this->leaveDate)->toDateString();
        $existing = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', $dateStr)
            ->first();

        if ($existing && $existing->check_in_at) {
            Flux::toast(heading: 'Sudah Absen Masuk', text: 'Tanggal tersebut sudah tercatat absen masuk. Hubungi admin untuk perubahan.', variant: 'warning');
            return;
        }

        Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'date' => $dateStr],
            [
                'status' => $this->leaveStatus,
                'notes' => trim($this->leaveNotes),
                'check_in_source' => 'self',
                'recorded_by' => auth()->id(),
            ]
        );

        $this->modal('leave-request-modal')->close();
        unset($this->todayAttendance, $this->monthlyHistory);

        Flux::toast(
            heading: 'Tercatat',
            text: ucfirst($this->leaveStatus) . ' pada ' . Carbon::parse($dateStr)->translatedFormat('d M Y') . ' berhasil disimpan.',
            variant: 'success'
        );
    }

    public function render()
    {
        return view('livewire.attendances.check-in');
    }
}
