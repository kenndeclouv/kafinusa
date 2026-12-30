<div>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Template Jadwal Mingguan</flux:heading>
            <flux:subheading>Atur siklus jadwal kunjungan sales per minggu atau rolling pasar antar sales.</flux:subheading>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto mt-2 lg:mt-0">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari pasar atau sales..."
                icon="magnifying-glass" class="w-full lg:w-60" />
            <div class="flex items-center gap-2 shrink-0">
                @can('sales_schedules:update')
                    <flux:button wire:click="openTransferModal" variant="outline" icon="arrows-right-left" class="flex-1 sm:flex-none whitespace-nowrap">
                        Rolling Sales
                    </flux:button>
                @endcan
                @can('sales_schedules:create')
                    <flux:button wire:click="openAddModal" variant="primary" icon="plus" class="flex-1 sm:flex-none whitespace-nowrap">
                        Tambah Jadwal
                    </flux:button>
                @endcan
            </div>
        </div>
    </div>

    <!-- Tampilan Jadwal Per Sales -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach($this->sales as $sale)
            @php
                $hasSchedule = isset($this->schedules[$sale->id]);
            @endphp

            @if($hasSchedule)
                <div wire:key="sale-card-{{ $sale->id }}" class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden flex flex-col">
                    <div class="bg-white dark:bg-white/5 px-4 py-3.5 border-b border-zinc-200 dark:border-white/5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <flux:avatar size="sm" :name="$sale->name" class="shrink-0" />
                            <div class="min-w-0">
                                <flux:heading size="lg" class="truncate">{{ $sale->name }}</flux:heading>
                                <span class="text-xs text-zinc-500">{{ $sale->position }}</span>
                            </div>
                        </div>
                        @can('sales_schedules:update')
                            <flux:button wire:click="openTransferModal({{ $sale->id }})" variant="ghost" size="xs" icon="arrows-right-left" class="shrink-0">
                                Pindah Semua
                            </flux:button>
                        @endcan
                    </div>

                    <div class="overflow-x-auto flex-1">
                        <flux:table class="[&_th:first-child]:!ps-4 [&_td:first-child]:!ps-4 [&_th:last-child]:!pe-4 [&_td:last-child]:!pe-4">
                            <flux:table.columns>
                                <flux:table.column>Hari</flux:table.column>
                                <flux:table.column>Pasar</flux:table.column>
                                <flux:table.column class="text-right">Aksi</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach($this->days as $dayVal => $dayName)
                                    @if(isset($this->schedules[$sale->id][$dayVal]))
                                        @foreach($this->schedules[$sale->id][$dayVal] as $index => $sch)
                                            <flux:table.row :key="$sch->id" class="hover:bg-white dark:hover:bg-zinc-800/50">
                                                <flux:table.cell>
                                                    @if($index === 0)
                                                        <span class="font-medium text-zinc-900 dark:text-white">{{ $dayName }}</span>
                                                    @endif
                                                </flux:table.cell>
                                                <flux:table.cell>
                                                    <span class="text-zinc-900 dark:text-white">{{ $sch->market?->name ?? '-' }}</span>
                                                </flux:table.cell>
                                                <flux:table.cell>
                                                    <div class="flex items-center justify-end gap-1">
                                                        @can('sales_schedules:update')
                                                            <flux:button wire:click="editSchedule({{ $sch->id }})" variant="ghost" size="sm" icon="pencil-square" title="Edit / Ganti Sales" />
                                                        @endcan
                                                        @can('sales_schedules:delete')
                                                            <x-delete-modal action="removeSchedule({{ $sch->id }})" id="delete-schedule-{{ $sch->id }}" requireSlide="true">
                                                                <flux:button variant="ghost" size="sm" icon="trash" class="text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10" title="Hapus" />
                                                            </x-delete-modal>
                                                        @endcan
                                                    </div>
                                                </flux:table.cell>
                                            </flux:table.row>
                                        @endforeach
                                    @endif
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    @if(empty($this->schedules))
        <div class="text-center py-12 bg-zinc-50 dark:bg-white/5 rounded-2xl border border-dashed border-zinc-300 dark:border-white/20">
            <flux:icon.calendar-days class="mx-auto size-12 text-zinc-400" />
            <flux:heading size="lg" class="mt-4">
                {{ $search ? 'Jadwal tidak ditemukan' : 'Belum ada jadwal' }}
            </flux:heading>
            <flux:text class="mt-2 mb-4 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $search ? 'Coba kata kunci pasar atau nama sales lain.' : 'Klik tombol Tambah Jadwal untuk mulai mengatur kunjungan rutin.' }}
            </flux:text>
            @if(!$search)
                @can('sales_schedules:create')
                    <div class="mt-2">
                        <flux:button wire:click="openAddModal" variant="primary" icon="plus">Tambah Jadwal</flux:button>
                    </div>
                @endcan
            @endif
        </div>
    @endif

    <!-- Modal Tambah / Edit Jadwal -->
    <flux:modal :closable="false" scroll="body" name="schedule-form-modal" class="md:max-w-xl !rounded-3xl">
        <form wire:submit="saveSchedule">
            <flux:heading>{{ $editingId ? 'Edit / Pindah Jadwal' : 'Tambah Jadwal' }}</flux:heading>
            <flux:description>
                {{ $editingId ? 'Ubah sales, hari, atau pasar untuk jadwal ini.' : 'Pilih sales, hari, dan pasar yang dituju.' }}
            </flux:description>

            <div class="mt-6 space-y-6">
                <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">

                    <!-- Sales -->
                    <label class="flex flex-row items-center px-4 py-1.5 relative group focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                        <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                            Sales
                        </span>
                        <div class="flex-1">
                            <x-searchable-select wire:model="salesId" :options="$this->sales->pluck('name', 'id')->toArray()" variant="ios" placeholder="Pilih sales..." />
                        </div>
                        <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                    </label>
                    <x-error-ios name="salesId" />

                    <!-- Hari -->
                    <label class="flex flex-row items-center px-4 py-1.5 relative group focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                        <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                            Hari
                        </span>
                        <div class="flex-1">
                            <x-searchable-select wire:model="dayOfWeek" :options="$days" variant="ios" placeholder="Pilih hari..." />
                        </div>
                        <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                    </label>
                    <x-error-ios name="dayOfWeek" />

                    <!-- Pasar -->
                    <label class="flex flex-row items-center px-4 py-1.5 relative group focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                        <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                            Pasar
                        </span>
                        <div class="flex-1">
                            <x-searchable-select wire:model="marketId" :options="$this->markets->pluck('name', 'id')->toArray()" variant="ios" placeholder="Pilih pasar..." />
                        </div>
                    </label>
                    <x-error-ios name="marketId" />

                </div>
            </div>

            <div class="mt-8 flex flex-col gap-2">
                <flux:button type="submit" variant="primary" class="!rounded-full">
                    {{ $editingId ? 'Simpan Perubahan' : 'Simpan' }}
                </flux:button>
                <flux:modal.close>
                    <flux:button type="button" variant="outline" class="!rounded-full w-full">Tutup</flux:button>
                </flux:modal.close>
            </div>
        </form>
    </flux:modal>

    <!-- Modal Rolling / Pindah Semua Pasar Antar Sales -->
    @can('sales_schedules:update')
        <flux:modal :closable="false" scroll="body" name="transfer-schedule-modal" class="md:max-w-xl !rounded-3xl">
            <form wire:submit="transferSchedules">
                <flux:heading>Rolling / Pindah Semua Pasar</flux:heading>
                <flux:description>
                    Pindahkan seluruh template jadwal mingguan dari satu sales ke sales lain sekaligus.
                    Jika ada pasar &amp; hari yang sama di sales tujuan, otomatis digabung tanpa duplikat.
                </flux:description>

                <div class="mt-6 space-y-4">
                    <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">
                        <label class="flex flex-row items-center px-4 py-1.5 relative group focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                            <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                                Dari Sales
                            </span>
                            <div class="flex-1">
                                <x-searchable-select wire:model="transferFromSalesId" :options="$this->sales->pluck('name', 'id')->toArray()" variant="ios" placeholder="Pilih sales asal..." />
                            </div>
                            <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                        </label>
                        <x-error-ios name="transferFromSalesId" />

                        <label class="flex flex-row items-center px-4 py-1.5 relative group focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                            <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                                Ke Sales
                            </span>
                            <div class="flex-1">
                                <x-searchable-select wire:model="transferToSalesId" :options="$this->sales->pluck('name', 'id')->toArray()" variant="ios" placeholder="Pilih sales tujuan..." />
                            </div>
                        </label>
                        <x-error-ios name="transferToSalesId" />
                    </div>

                    <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 text-xs text-amber-800 dark:text-amber-300">
                        <strong>Catatan rolling berantai:</strong> Contoh Puji → Anton &amp; Soleh → Puji,
                        jalankan <strong>Puji → Anton dulu</strong>, baru setelah itu jalankan <strong>Soleh → Puji</strong> agar pasar tidak tercampur.
                    </div>
                </div>

                <div class="mt-8 flex flex-col gap-2">
                    <flux:button type="submit" variant="primary" icon="arrows-right-left" class="!rounded-full">
                        Pindahkan Semua Jadwal
                    </flux:button>
                    <flux:modal.close>
                        <flux:button type="button" variant="outline" class="!rounded-full w-full">Batal</flux:button>
                    </flux:modal.close>
                </div>
            </form>
        </flux:modal>
    @endcan
</div>
