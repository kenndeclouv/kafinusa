@php
    $hasMissingRaw = $selected_category_id && collect($grid)->contains(function ($row) {
        $resTotal = collect($row['results'] ?? [])->sum(fn ($v) => (float) ($v ?: 0));
        $rawQty = (float) ($row['raw_quantity'] ?? 0);
        return $resTotal > 0 && $rawQty <= 0;
    });
@endphp

<div class="space-y-4"
     data-missing-raw="{{ $hasMissingRaw ? '1' : '0' }}"
     x-data="{
        isBlocked() {
            return this.$el.dataset.missingRaw === '1';
        },
        init() {
            this._onBeforeUnload = (e) => {
                if (this.isBlocked()) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            };
            this._onNavigate = (e) => {
                if (!this.isBlocked()) return;
                e.preventDefault();
                // Pastikan global loading spinner langsung mati saat navigasi dibatalkan
                document.dispatchEvent(new CustomEvent('livewire:navigated'));
                $flux.modal('missing-raw-modal').show();
            };
            window.addEventListener('beforeunload', this._onBeforeUnload);
            document.addEventListener('livewire:navigate', this._onNavigate);
            this.$cleanup?.(() => {
                window.removeEventListener('beforeunload', this._onBeforeUnload);
                document.removeEventListener('livewire:navigate', this._onNavigate);
            });
        }
     }">
    <!-- Compact Header (sama dengan Stok Gudang) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button variant="filled" icon="arrow-left" href="{{ route('productions.index') }}" wire:navigate class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">Produksi: {{ $warehouse->name }}</flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Input Spreadsheet Harian</p>
            </div>
        </div>
        @if($selected_category_id)
            <div class="flex items-center gap-2 shrink-0">
                @if (!$this->isCompleted)
                    @can('productions:create')
                        <flux:modal.trigger name="complete-production-modal">
                            <flux:button variant="primary" icon="check-circle" class="whitespace-nowrap">
                                Selesai Input
                            </flux:button>
                        </flux:modal.trigger>
                    @endcan
                @elseif ($this->isAdminUnlocked)
                    <flux:button wire:click="lockAgain" variant="outline" icon="lock-closed" class="whitespace-nowrap">
                        Kunci Kembali
                    </flux:button>
                @endif
                <flux:button variant="outline" icon="printer" title="Cetak"
                    href="{{ route('productions.print', ['warehouse' => $warehouse->id, 'date' => $date, 'category' => $selected_category_id]) }}" wire:navigate
                    class="shrink-0" />
            </div>
        @endif
    </div>

    @if ($selected_category_id && $this->isCompleted)
        @if ($this->isAdminUnlocked)
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex gap-3 items-start">
                    <flux:icon.lock-open class="w-5 h-5 text-amber-600 dark:text-amber-400 mt-0.5 shrink-0" />
                    <div>
                        <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-400">Mode Edit Admin Aktif</h3>
                        <p class="text-sm text-amber-700 dark:text-amber-500 mt-0.5">Kunci edit telah dibuka dengan password admin. Segera kunci kembali setelah selesai mengedit.</p>
                    </div>
                </div>
                <flux:button wire:click="lockAgain" variant="outline" size="sm" icon="lock-closed" class="shrink-0">
                    Kunci Kembali
                </flux:button>
            </div>
        @else
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex gap-3 items-start">
                    <flux:icon.lock-closed class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" />
                    <div>
                        <h3 class="text-sm font-semibold text-emerald-800 dark:text-emerald-400">Input Produksi Selesai &amp; Terkunci</h3>
                        <p class="text-sm text-emerald-700 dark:text-emerald-500 mt-0.5">
                            @can('productions:bypass-lock')
                                Data tanggal ini sudah dikunci. Klik Buka Kunci Edit dan masukkan password Anda untuk mengubah.
                            @else
                                Data tanggal ini sudah dikunci. Untuk mengedit, silakan hubungi admin.
                            @endcan
                        </p>
                    </div>
                </div>
                @can('productions:bypass-lock')
                    <flux:button wire:click="openUnlockModal" variant="outline" size="sm" icon="key" class="shrink-0">
                        Buka Kunci Edit
                    </flux:button>
                @endcan
            </div>
        @endif
    @endif

    <!-- Filter Row (1 row compact) -->
    <div class="grid grid-cols-2 lg:flex lg:items-center gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10">
        <div class="lg:w-44 min-w-0">
            <x-date-picker wire:model.live="date" type="date" variant="ios" :clearable="false" />
        </div>
        <div class="lg:w-52 min-w-0">
            <x-searchable-select wire:model.live="selected_category_id" :options="$this->categories" variant="ios" size="sm" placeholder="Pilih Kategori..." />
        </div>
    </div>

    @if(!$selected_category_id)
        <div class="py-16 flex flex-col items-center justify-center text-center rounded-3xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5">
            <div class="rounded-full bg-white dark:bg-zinc-800 p-4 mb-4 shadow-sm border border-zinc-200 dark:border-white/10">
                <flux:icon.table-cells class="w-8 h-8 text-zinc-400" />
            </div>
            <flux:heading size="lg">Pilih Kategori Produksi</flux:heading>
            <flux:text class="mt-2 text-sm text-zinc-500">Pilih Kategori Produksi di atas untuk mulai mengisi spreadsheet.</flux:text>
        </div>
    @elseif(empty($grid))
        <div class="py-16 flex flex-col items-center justify-center text-center rounded-3xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5">
            <div class="rounded-full bg-white dark:bg-zinc-800 p-4 mb-4 shadow-sm border border-zinc-200 dark:border-white/10">
                <flux:icon.users class="w-8 h-8 text-zinc-400" />
            </div>
            <flux:heading size="lg">Belum Ada Tim</flux:heading>
            <flux:text class="mt-2 text-sm text-zinc-500">Belum ada tim yang ditugaskan ke gudang ini. Anda bisa menambah tim sementara untuk tanggal ini.</flux:text>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                @if (!$this->isLocked)
                    @can('productions:create')
                        <flux:button wire:click="openAddTempTeamModal" variant="primary" icon="plus">
                            Tambah Tim Sementara
                        </flux:button>
                    @endcan
                @endif
                @can('warehouses:read')
                    <flux:button href="{{ route('teams.index') }}" variant="outline" wire:navigate>Ke Master Tim</flux:button>
                @endcan
            </div>
        </div>
    @else
        <div>
            <div class="rounded-2xl border border-zinc-200 dark:border-white/10 overflow-hidden bg-white dark:bg-zinc-900 shadow-sm">
                <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-6 py-3.5 border-b border-zinc-200 dark:border-white/5 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <flux:icon.document-text class="w-5 h-5 text-zinc-400 shrink-0" />
                        <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">{{ $this->spreadsheet_title }}</span>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        @if (!$this->isLocked)
                            @can('productions:create')
                                <flux:button wire:click="openAddTempTeamModal" size="xs" variant="outline" icon="user-plus">
                                    Tim Sementara
                                </flux:button>
                            @endcan
                            <div class="hidden sm:flex items-center gap-1.5 text-xs text-zinc-500">
                                <flux:icon.check-circle class="w-4 h-4 text-green-500" />
                                Tersimpan Otomatis
                            </div>
                        @else
                            <div class="flex items-center gap-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                <flux:icon.lock-closed class="w-3.5 h-3.5" />
                                Terkunci
                            </div>
                        @endif
                    </div>
                </div>
                
                <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-zinc-700 dark:text-zinc-300 uppercase bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 sticky top-0 z-20 shadow-xs">
                            <tr>
                                <th class="px-4 py-3 font-semibold sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 w-32 min-w-[128px] shadow-[1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">NO / TIM</th>
                                @foreach($this->result_items as $item)
                                    <th class="px-2 py-3 font-semibold text-center min-w-[80px]">{{ $item->name }}</th>
                                @endforeach
                                <th class="px-3 py-3 font-semibold text-center border-l border-zinc-200 dark:border-zinc-700 min-w-[140px]">BAHAN BAKU</th>
                                <th class="px-3 py-3 font-semibold text-center border-l border-zinc-200 dark:border-zinc-700 min-w-[100px] bg-accent/5">TTL BAHAN</th>
                                <th class="px-4 py-3 font-semibold text-center min-w-[140px] z-10 bg-zinc-100 dark:bg-zinc-800 border-l border-zinc-200 dark:border-zinc-700 shadow-[-1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">KETERANGAN</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach($grid as $teamId => $row)
                                <tr class="hover:bg-zinc-50 dark:hover:bg-white/[0.02] transition-colors group">
                                    <td class="px-4 py-2 sticky left-0 z-10 bg-white dark:bg-zinc-900 group-hover:bg-zinc-50 dark:group-hover:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 font-medium shadow-[1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">
                                        <div class="flex items-center gap-2">
                                            <span class="text-zinc-400 text-xs w-4 shrink-0">{{ $loop->iteration }}</span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="truncate">{{ $row['team_name'] }}</span>
                                                    @if (!empty($row['is_temp']) && !$this->isLocked)
                                                        <button type="button" wire:click="removeTempTeam({{ $teamId }})"
                                                            title="Lepas tim sementara dari tanggal ini"
                                                            class="w-4 h-4 rounded text-zinc-400 hover:text-rose-500 hover:bg-rose-500/10 flex items-center justify-center shrink-0 cursor-pointer">
                                                            <flux:icon.x-mark class="w-3 h-3" />
                                                        </button>
                                                    @endif
                                                </div>
                                                @if (!empty($row['is_temp']))
                                                    <div class="text-[10px] font-medium text-amber-600 dark:text-amber-400 leading-tight truncate">
                                                        Sementara &bull; {{ $row['home_warehouse'] ?: 'Gudang lain' }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    
                                    @foreach($this->result_items as $item)
                                        <td class="px-1 py-1.5">
                                            <input type="number" step="0.01" min="0" wire:key="res-{{ $teamId }}-{{ $item->id }}" wire:model.live.blur="grid.{{ $teamId }}.results.{{ $item->id }}"
                                                @disabled($this->isLocked)
                                                x-on:keydown.enter.prevent="$el.blur()"
                                                class="w-full text-center bg-transparent border-transparent hover:border-zinc-300 dark:hover:border-zinc-600 focus:bg-white dark:focus:bg-zinc-800 focus:border-accent focus:ring-1 focus:ring-accent rounded-md transition-all py-1.5 text-[15px] disabled:opacity-60 disabled:cursor-not-allowed"
                                                placeholder="" />
                                        </td>
                                    @endforeach
                                    
                                    @php
                                        $rawRows = $row['raw_materials'] ?? [['raw_item_id' => $row['raw_item_id'] ?? null, 'raw_quantity' => $row['raw_quantity'] ?? '']];
                                        $rowRawSum = collect($rawRows)->sum(fn ($rm) => (float) ($rm['raw_quantity'] ?: 0));
                                        $rowResTotal = collect($row['results'] ?? [])->sum(fn ($v) => (float) ($v ?: 0));
                                        $rowMissingRaw = $rowResTotal > 0 && $rowRawSum <= 0;
                                    @endphp
                                    <td class="px-2 py-1.5 border-l border-zinc-200 dark:border-zinc-700 align-top">
                                        <div class="flex flex-col gap-1.5">
                                            @foreach ($rawRows as $rmIdx => $rm)
                                                <div class="flex items-center gap-1" wire:key="raw-item-{{ $teamId }}-{{ $rmIdx }}">
                                                    <div class="flex-1 min-w-[140px]">
                                                        <x-searchable-select wire:model.live="grid.{{ $teamId }}.raw_materials.{{ $rmIdx }}.raw_item_id"
                                                            :options="$this->raw_items->mapWithKeys(fn($i) => [$i->id => ($i->category?->name ?? '') . ' ' . $i->name])"
                                                            :disabled="$this->isLocked"
                                                            size="sm" placeholder="Pilih..." />
                                                    </div>
                                                    @if (count($rawRows) > 1 && !$this->isLocked)
                                                        <button type="button" wire:click="removeRawMaterialRow({{ $teamId }}, {{ $rmIdx }})"
                                                            title="Hapus merk ini"
                                                            class="w-6 h-6 rounded-lg text-zinc-400 hover:text-rose-500 hover:bg-rose-500/10 flex items-center justify-center shrink-0 cursor-pointer">
                                                            <flux:icon.x-mark class="w-3.5 h-3.5" />
                                                        </button>
                                                    @endif
                                                </div>
                                            @endforeach
                                            @if (!$this->isLocked)
                                                <button type="button" wire:click="addRawMaterialRow({{ $teamId }})"
                                                    class="self-start inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/10 cursor-pointer">
                                                    <flux:icon.plus class="w-3 h-3" />
                                                    Tambah Merk
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    
                                    <td class="px-2 py-1.5 border-l border-zinc-200 dark:border-zinc-700 align-top {{ $rowMissingRaw ? 'bg-rose-500/10 ring-1 ring-inset ring-rose-500/50' : 'bg-accent/5' }}">
                                        <div class="flex flex-col gap-1.5">
                                            @foreach ($rawRows as $rmIdx => $rm)
                                                <div class="w-[100px] mx-auto" wire:key="raw-qty-{{ $teamId }}-{{ $rmIdx }}">
                                                    <x-stepper step="1" min="0" variant="inside" :disabled="$this->isLocked" wire:model.live.blur="grid.{{ $teamId }}.raw_materials.{{ $rmIdx }}.raw_quantity" />
                                                </div>
                                            @endforeach
                                        </div>
                                        @if($rowMissingRaw)
                                            <div class="text-[10px] font-semibold text-rose-600 dark:text-rose-400 text-center mt-0.5">
                                                Wajib diisi
                                            </div>
                                        @endif
                                    </td>
                                    
                                    @if($loop->first)
                                        <td rowspan="{{ count($grid) }}" class="p-4 align-top border-l border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 min-w-[200px] w-[240px]">
                                            <div class="flex flex-col gap-1.5 font-medium text-[15px] tracking-tight text-zinc-700 dark:text-zinc-300 whitespace-nowrap">
                                                <div class="flex items-center" title="Bahan Jadi">
                                                    <span class="w-8 shrink-0">BJ</span>
                                                    <span class="w-4 text-center">=</span>
                                                    <span class="ml-2 flex-1">{{ $this->formatQty($this->summary['L']) }} kg</span>
                                                </div>
                                                
                                                <div class="flex items-center" title="Bahan Baku">
                                                    <span class="w-8 shrink-0">BB</span>
                                                    <span class="w-4 text-center">=</span>
                                                    <span class="ml-2 flex-1">{{ $this->formatQty($this->summary['P']) }} kg</span>
                                                </div>
                                                
                                                <div class="flex items-center pt-1 mt-1">
                                                    <span class="w-8 shrink-0"></span>
                                                    <span class="w-4 text-center"></span>
                                                    <span class="ml-2 flex-1 font-bold {{ $this->summary['selisih'] < 0 ? 'text-red-500' : 'text-zinc-700 dark:text-zinc-300' }}">
                                                        {{ $this->summary['selisih'] == 0 ? '-' : $this->formatQty($this->summary['selisih']) . ' kg' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-zinc-100 dark:bg-zinc-800 border-t border-zinc-200 dark:border-zinc-700 font-bold sticky bottom-0 z-20">
                            <tr>
                                <td class="px-4 py-3 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400 text-right shadow-[1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">TTL</td>
                                @foreach($this->result_items as $item)
                                    @php
                                        $colTotal = collect($grid)->sum(fn($row) => (float)($row['results'][$item->id] ?? 0));
                                    @endphp
                                    <td class="px-2 py-3 text-center text-accent">{{ $colTotal > 0 ? $colTotal : '' }}</td>
                                @endforeach
                                <td class="px-2 py-3 border-l border-zinc-200 dark:border-zinc-700"></td>
                                <td class="px-2 py-3 text-center bg-accent/10 border-l border-zinc-200 dark:border-zinc-700">
                                    @php
                                        $rawTotal = collect($grid)->sum(fn($row) => (float)($row['raw_quantity'] ?? 0));
                                    @endphp
                                    {{ $rawTotal > 0 ? $rawTotal : '' }}
                                </td>
                                <td class="px-4 py-3 border-l border-zinc-200 dark:border-zinc-700"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <flux:modal :closable="false" scroll="body" name="missing-raw-modal" class="md:w-96 !rounded-3xl">
        <div class="space-y-4 text-center">
            <div class="w-12 h-12 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center mx-auto">
                <flux:icon.exclamation-triangle class="w-6 h-6" />
            </div>
            <div>
                <flux:heading size="lg">TTL Bahan Belum Diisi!</flux:heading>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1.5">
                    Ada baris produksi yang sudah diisi hasilnya (<strong>BJ</strong>), tetapi kolom <strong>TTL BAHAN (BB)</strong> masih kosong. Lengkapi terlebih dahulu sebelum keluar.
                </p>
            </div>
            <div class="pt-2">
                <flux:modal.close>
                    <flux:button variant="primary" class="w-full !rounded-full">Mengerti, Isi Sekarang</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    <!-- Modal Tambah Tim Sementara (tidak mengubah gudang permanen tim) -->
    <flux:modal :closable="false" scroll="body" name="add-temp-team-modal" class="md:w-96 !rounded-3xl">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">Tambah Tim Sementara</flux:heading>
                <flux:description>
                    Pilih tim dari gudang lain untuk ikut tercatat di <strong>{{ $warehouse->name }}</strong> pada tanggal <strong>{{ \Carbon\Carbon::parse($date)->translatedFormat('d M Y') }}</strong>. Posisi permanen tim di Master Tim tidak berubah.
                </flux:description>
            </div>

            <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 overflow-hidden max-h-72 overflow-y-auto divide-y divide-zinc-200/70 dark:divide-white/10">
                @forelse ($this->availableExtraTeams as $availTeam)
                    <button type="button" wire:click="addTempTeam({{ $availTeam->id }})"
                        class="w-full flex items-center justify-between px-4 py-3 text-left hover:bg-zinc-50 dark:hover:bg-white/[0.06] transition-colors cursor-pointer">
                        <div>
                            <div class="text-[15px] font-medium text-zinc-900 dark:text-white">{{ $availTeam->name }}</div>
                            <div class="text-xs text-zinc-500 dark:text-zinc-400">Asal: {{ $availTeam->warehouse?->name ?? 'Belum ada gudang' }}</div>
                        </div>
                        <flux:icon.plus-circle class="w-5 h-5 text-emerald-500 shrink-0" />
                    </button>
                @empty
                    <div class="px-4 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                        Semua tim sudah ditampilkan di tabel ini.
                    </div>
                @endforelse
            </div>

            <flux:modal.close>
                <flux:button type="button" variant="outline" class="!rounded-full w-full">Tutup</flux:button>
            </flux:modal.close>
        </div>
    </flux:modal>

    <!-- Modal Konfirmasi Selesai Input -->
    <flux:modal :closable="false" scroll="body" name="complete-production-modal" class="md:w-96 !rounded-3xl">
        <div class="space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <flux:icon.lock-closed class="w-5 h-5" />
                </div>
                <div>
                    <flux:heading size="lg">Selesai Input Produksi?</flux:heading>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        Setelah dikunci, data produksi tanggal <strong>{{ \Carbon\Carbon::parse($date)->translatedFormat('d M Y') }}</strong> tidak bisa diedit lagi kecuali dibuka dengan password admin.
                    </p>
                </div>
            </div>
            <div class="flex flex-col gap-2 pt-2">
                <flux:button wire:click="completeInput" variant="primary" icon="check-circle" class="!rounded-full w-full">
                    Ya, Selesai &amp; Kunci
                </flux:button>
                <flux:modal.close>
                    <flux:button type="button" variant="outline" class="!rounded-full w-full">Batal</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    @can('productions:bypass-lock')
        <!-- Modal Buka Kunci Edit Produksi (Password Admin) -->
        <flux:modal :closable="false" scroll="body" name="unlock-production-modal" class="md:w-96 !rounded-3xl">
            <form wire:submit="unlockWithPassword" class="space-y-4">
                <div>
                    <flux:heading size="lg">Buka Kunci Edit</flux:heading>
                    <flux:description>
                        Masukkan password akun Anda untuk mengedit data produksi yang sudah dikunci.
                    </flux:description>
                </div>

                <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs overflow-hidden">
                    <label class="flex items-center px-4 py-1.5 cursor-text" x-data="{ showPw: false }">
                        <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Password</span>
                        <div class="flex-1 flex items-center gap-1.5">
                            <input :type="showPw ? 'text' : 'password'" wire:model="adminPassword" placeholder="Masukkan password..." autocomplete="current-password"
                                class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-900 dark:text-white placeholder-zinc-400 px-0 py-2 text-right" />
                            <button type="button" @click.prevent="showPw = !showPw" tabindex="-1"
                                class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200 p-1 shrink-0 cursor-pointer">
                                <flux:icon.eye x-show="!showPw" class="w-4 h-4" />
                                <flux:icon.eye-slash x-show="showPw" x-cloak class="w-4 h-4" />
                            </button>
                        </div>
                    </label>
                    <x-error-ios name="adminPassword" />
                </div>

                <div class="flex flex-col gap-2">
                    <flux:button type="submit" variant="primary" icon="lock-open" class="!rounded-full w-full">
                        Buka Kunci
                    </flux:button>
                    <flux:modal.close>
                        <flux:button type="button" variant="outline" class="!rounded-full w-full">Batal</flux:button>
                    </flux:modal.close>
                </div>
            </form>
        </flux:modal>
    @endcan
</div>
