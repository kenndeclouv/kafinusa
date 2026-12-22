<?php

namespace App\Livewire\Logs;

use App\Services\LogService;
use Flux\Flux;
use Livewire\Component;

class Index extends Component
{
    public string $sortBy = 'modified';
    public string $sortDirection = 'desc';
    public array $selected = [];
    public bool $selectAll = false;

    public function mount()
    {
        $this->authorize('logs.view');
    }

    public function updatedSelectAll($value, LogService $service)
    {
        if ($value) {
            $this->selected = collect($service->getLogFiles())->pluck('name')->all();
        } else {
            $this->selected = [];
        }
    }

    public function updatedSelected($value, LogService $service)
    {
        $total = count($service->getLogFiles());
        $this->selectAll = $total > 0 && count($this->selected) === $total;
    }

    public function deleteSelected(LogService $service)
    {
        $this->authorize('logs.delete');

        $deleted = 0;
        foreach ($this->selected as $filename) {
            if ($service->deleteLogFile($filename)) {
                $deleted++;
            }
        }

        $this->selected = [];
        $this->selectAll = false;

        if ($deleted > 0) {
            Flux::toast(heading: 'Berhasil', text: "{$deleted} file log berhasil dihapus.", variant: 'success');
        } else {
            Flux::toast(heading: 'Gagal', text: 'Tidak ada file log yang terhapus.', variant: 'danger');
        }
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

    public function delete(string $filename, LogService $service)
    {
        $this->authorize('logs.delete');

        if ($service->deleteLogFile($filename)) {
            $this->dispatch('alert', 'success', 'Log file deleted successfully!');
        } else {
            $this->dispatch('alert', 'error', 'Failed to delete log file.');
        }
    }

    public function download(string $filename)
    {
        $this->authorize('logs.export');

        $filePath = storage_path("logs/{$filename}");

        if (file_exists($filePath)) {
            return response()->download($filePath);
        }

        $this->dispatch('alert', 'error', 'Log file not found.');
    }

    public function render(LogService $service)
    {
        $logs = collect($service->getLogFiles());

        if ($this->sortBy) {
            $logs = $this->sortDirection === 'asc' 
                ? $logs->sortBy($this->sortBy)
                : $logs->sortByDesc($this->sortBy);
        }

        return view('livewire.logs.index', [
            'logs' => $logs->all(),
            'stats' => $service->getStats(),
        ])
            ->title('System Logs');
    }
}
