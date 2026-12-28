<div>
    @if (\App\Models\MonthlyBackup::isLocked($orderBook->book_date))
        <div class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 flex gap-3 items-start">
            <flux:icon.lock-closed class="w-5 h-5 text-amber-600 dark:text-amber-400 mt-0.5 shrink-0" />
            <div>
                <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-400">Buku Order Telah Ditutup</h3>
                <p class="text-sm text-amber-700 dark:text-amber-500 mt-1">Data pada bulan ini telah dikunci (di-backup). Anda dapat melihat dan mengubahnya karena memiliki hak akses khusus (Super Admin). Pengguna biasa tidak dapat melihat atau mengubah data ini.</p>
            </div>
        </div>
    @endif

    @if ($orderBook->status !== 'draft')
        @if ($this->isAdminUnlocked)
            <div class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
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
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex gap-3 items-start">
                    <flux:icon.lock-closed class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" />
                    <div>
                        <h3 class="text-sm font-semibold text-emerald-800 dark:text-emerald-400">Buku Order Selesai &amp; Terkunci</h3>
                        <p class="text-sm text-emerald-700 dark:text-emerald-500 mt-0.5">
                            @can('order_books:bypass-lock')
                                Bisa dilihat &amp; dicetak. Untuk mengedit pesanan setelah Selesai Order, diperlukan konfirmasi password.
                            @else
                                Bisa dilihat &amp; dicetak. Untuk mengedit pesanan ini, silakan hubungi admin.
                            @endcan
                        </p>
                    </div>
                </div>
                @can('order_books:bypass-lock')
                    <flux:button wire:click="openUnlockModal" variant="outline" size="sm" icon="key" class="shrink-0">
                        Buka Kunci Edit
                    </flux:button>
                @endcan
            </div>
        @endif
    @endif

    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Isi Buku Order: {{ $orderBook->market?->name }}</flux:heading>
            <flux:subheading>
                Tanggal: {{ $orderBook->book_date->format('d M Y') }} &bull; Sales: {{ $orderBook->employee?->name }}
            </flux:subheading>
        </div>
        <div class="flex items-center gap-2 w-full lg:w-auto">
            <flux:button href="{{ route('order-books.index') }}" wire:navigate variant="filled" icon="arrow-left"
                class="shrink-0" title="Kembali" />

            @if (!$this->isLocked)
                @can('orders:create')
                    <flux:button wire:click="openCreateModal" variant="primary" icon="plus" class="flex-1 lg:flex-none">
                        Tambah Pesanan
                    </flux:button>
                @endcan
            @endif
        </div>
    </div>

    <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
        <div class="overflow-x-auto">
            <flux:table
                class="[&_th:first-child]:!ps-6 [&_td:first-child]:!ps-6 [&_th:last-child]:!pe-6 [&_td:last-child]:!pe-6">
                <flux:table.columns>
                    <flux:table.column>No.</flux:table.column>
                    <flux:table.column class="!sticky !left-0 z-10 bg-zinc-50 dark:bg-zinc-800">Nama Pelanggan
                    </flux:table.column>
                    <flux:table.column>Daftar Barang (Item)</flux:table.column>
                    <flux:table.column>Tonase (Berat)</flux:table.column>
                    <flux:table.column>Estimasi Harga</flux:table.column>
                    <flux:table.column>Aksi</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->orders as $index => $order)
                        <flux:table.row :key="$order->id">
                            <flux:table.cell>{{ $this->orders->firstItem() + $index }}</flux:table.cell>
                            <flux:table.cell class="!sticky !left-0 z-10 bg-zinc-50 dark:bg-zinc-800">
                                <span @class([
                                    'font-medium px-1.5 py-0.5 rounded-sm',
                                    'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' =>
                                        $order->customer?->has_debt,
                                    'text-zinc-900 dark:text-white' =>
                                        !$order->customer?->has_debt,
                                ])>
                                    {{ $order->customer?->name ?? 'Customer Terhapus' }}
                                </span>
                                @if ($order->customer?->customerCategory)
                                    <div class="text-xs text-zinc-500 mt-0.5 flex items-center gap-1.5">
                                        <span>{{ $order->customer?->customerCategory?->name }}</span>
                                    </div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <ul class="list-disc list-inside text-sm text-zinc-700 dark:text-zinc-300">
                                    @foreach ($order->orderItems as $orderItem)
                                        <li class="mb-0.5">
                                            <span>{{ $orderItem->item?->name ?? 'Produk Terhapus' }}</span>
                                            
                                            <flux:badge :color="match($orderItem->price_type) { 'promo' => 'green', 'khusus' => 'orange', 'lain_lain' => 'red', 'umum' => 'zinc', default => 'blue' }" size="sm">{{ $orderItem->quantity }} item</flux:badge>
                                        </li>
                                    @endforeach
                                </ul>
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ formatWeight($order->total_calculated_weight) }}
                            </flux:table.cell>
                            <flux:table.cell>
                                @php
                                    $estimatedPrice = $order->orderItems->sum(function ($orderItem) {
                                        $priceTypeKey = $orderItem->price_type ?? 'umum';
                                        $price = ($orderItem->price > 0)
                                            ? (float) $orderItem->price
                                            : data_get($orderItem->item ?? [], "prices.{$priceTypeKey}", 0);
                                        if ($price == 0) {
                                            $price = data_get($orderItem->item ?? [], 'prices.umum', 0);
                                        }
                                        return $price * $orderItem->quantity;
                                    });
                                @endphp
                                Rp {{ number_format($estimatedPrice, 0, ',', '.') }}
                            </flux:table.cell>
                            <flux:table.cell>
                                @if (!$this->isLocked)
                                    <flux:dropdown>
                                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" />
                                        <flux:menu>
                                            @can('orders:update')
                                                <flux:menu.item wire:click="editOrder({{ $order->id }})" icon="pencil">Edit
                                                </flux:menu.item>
                                            @endcan
                                            @can('orders:delete')
                                                <x-delete-modal id="delete-order-{{ $order->id }}"
                                                    action="deleteOrder({{ $order->id }})" requireSlide="true"
                                                    title="Hapus Pesanan?"
                                                    description="Menghapus pesanan pelanggan ini tidak dapat dibatalkan." />
                                            @endcan
                                        </flux:menu>
                                    </flux:dropdown>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <tr>
                            <td colspan="100%" class="py-12">
                                <div class="flex flex-col items-center justify-center text-center">
                                    <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-3 mb-4">
                                        <flux:icon.folder-open class="w-6 h-6 text-zinc-500 dark:text-zinc-400" />
                                    </div>
                                    <flux:heading size="lg">Belum ada pesanan</flux:heading>
                                    <flux:text class="mt-2 mb-4 text-sm text-zinc-500 dark:text-zinc-400">Tambahkan
                                        pelanggan dan daftar belanjaan mereka ke buku ini.</flux:text>
                                    @if (!$this->isLocked)
                                        @can('orders:create')
                                            <div class="mt-2">
                                                <flux:button wire:click="openCreateModal" variant="primary" icon="plus">
                                                    Tambah Pesanan</flux:button>
                                            </div>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </flux:table.rows>
                @if ($this->orders->count() > 0)
                    <tfoot class="border-t border-zinc-200 dark:border-white/10">
                        <flux:table.row class="bg-zinc-50 dark:bg-white/5">
                            <flux:table.cell></flux:table.cell>
                            <flux:table.cell>
                                <span class="font-semibold text-zinc-900 dark:text-white">Total Keseluruhan</span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:button x-on:click="$flux.modal('item-summary').show()" size="sm"
                                    variant="subtle" icon="list-bullet">Lihat Rekap Barang</flux:button>
                            </flux:table.cell>
                            <flux:table.cell>
                                <span
                                    class="font-semibold text-zinc-900 dark:text-white">{{ formatWeight($this->summary['totalWeight']) }}</span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <span class="font-semibold text-zinc-900 dark:text-white">
                                    Rp {{ number_format($this->summary['totalEstimatedPrice'] ?? 0, 0, ',', '.') }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell></flux:table.cell>
                        </flux:table.row>
                    </tfoot>
                @endif
            </flux:table>
        </div>

        @if ($this->orders->total() > 0)
            <flux:pagination :paginator="$this->orders" class="p-4" />
        @endif

    </div>

    @if ($this->orders->total() > 0)
        <div class="py-4 flex items-center justify-end gap-2">
            @can('order_books:read')
                <flux:button href="{{ route('order-books.unordered-customers', $orderBook) }}" wire:navigate
                    variant="outline" icon="users" class="flex-auto lg:flex-none whitespace-nowrap">
                    Tidak Beli
                </flux:button>
            @endcan

            @can('order_books:manage-shipments')
                <flux:button href="{{ route('order-books.shipments', $orderBook) }}" wire:navigate variant="primary"
                    icon="truck" class="flex-auto lg:flex-none whitespace-nowrap">
                    Atur Muatan
                </flux:button>
            @endcan
        </div>
    @endif

    <!-- Create/Edit Modal -->
    <flux:modal :closable="false" scroll="body" name="create-order-modal" class="md:max-w-2xl !rounded-3xl">
        <form wire:submit="save">
            <flux:heading>{{ $editingOrderId ? 'Edit Pesanan Pelanggan' : 'Tambah Pesanan Pelanggan' }}</flux:heading>
            <flux:description>
                {{ $editingOrderId ? 'Anda akan mengedit data pesanan.' : 'Masukkan daftar barang yang dipesan oleh pelanggan.' }}
            </flux:description>

            <div class="mt-6 space-y-6">
                @if (config('services.voice_order.enabled'))
                <!-- Input Suara (Web Speech API — Auto-Sync ke Form, 100% Lokal, 0 Kuota API) -->
                <div wire:ignore
                     x-data="window.voiceOrderWidget(@js($this->voiceCatalog), @js((bool) $editingOrderId), $wire)"
                     class="space-y-3">
                    <style>
                        @keyframes voiceWaveBar {
                            0%, 100% { transform: scaleY(0.32); opacity: 0.45; }
                            50% { transform: scaleY(1); opacity: 1; }
                        }
                        @keyframes voiceOrbRipple {
                            0% { transform: scale(0.92); opacity: 0.55; }
                            100% { transform: scale(1.65); opacity: 0; }
                        }
                        .voice-bar {
                            width: 3px;
                            border-radius: 9999px;
                            transform-origin: center;
                            transition: height 0.25s ease, opacity 0.25s ease;
                        }
                        .voice-bar-active {
                            animation: voiceWaveBar 1.05s cubic-bezier(0.4, 0, 0.2, 1) infinite;
                        }
                        .voice-orb-ring {
                            animation: voiceOrbRipple 1.9s cubic-bezier(0.2, 0.8, 0.2, 1) infinite;
                        }
                        .voice-orb-surface {
                            background: radial-gradient(circle at 32% 28%, #a7f3d0 0%, #34d399 28%, #10b981 62%, #047857 100%);
                            box-shadow:
                                inset 0 2px 10px rgba(255, 255, 255, 0.55),
                                inset 0 -6px 14px rgba(6, 78, 59, 0.45),
                                0 0 0 1px rgba(167, 243, 208, 0.35);
                        }
                        .voice-orb-listening {
                            background: radial-gradient(circle at 32% 28%, #6ee7b7 0%, #10b981 36%, #059669 72%, #065f46 100%);
                            box-shadow:
                                inset 0 2px 12px rgba(255, 255, 255, 0.65),
                                inset 0 -6px 14px rgba(6, 78, 59, 0.55),
                                0 0 0 1px rgba(110, 231, 183, 0.45);
                        }
                    </style>

                    <!-- Mobile: Centered Emerald Orb + Equalizer Bars (No clipped glow) -->
                    <div class="sm:hidden relative flex flex-col items-center justify-center pt-3 pb-1 px-2">

                        <!-- Orb & Waveforms Row -->
                        <div class="relative flex items-center justify-center gap-5 w-full">
                            <!-- Left Equalizer -->
                            <div class="flex items-center gap-[5px] h-11">
                                <span class="voice-bar bg-emerald-400/70 h-3" :class="listening && 'voice-bar-active'" style="animation-delay: 0.1s"></span>
                                <span class="voice-bar bg-emerald-400/80 h-6" :class="listening && 'voice-bar-active'" style="animation-delay: 0.25s"></span>
                                <span class="voice-bar bg-emerald-400 h-9" :class="listening && 'voice-bar-active'" style="animation-delay: 0.4s"></span>
                                <span class="voice-bar bg-emerald-300 h-7" :class="listening && 'voice-bar-active'" style="animation-delay: 0.18s"></span>
                                <span class="voice-bar bg-emerald-400/70 h-4" :class="listening && 'voice-bar-active'" style="animation-delay: 0.35s"></span>
                            </div>

                            <!-- Glowing Orb Button -->
                            <div class="relative flex items-center justify-center">
                                <!-- Static subtle concentric halo -->
                                <span class="pointer-events-none absolute w-24 h-24 rounded-full border border-emerald-400/20"></span>
                                <span class="pointer-events-none absolute w-[7.25rem] h-[7.25rem] rounded-full border border-emerald-400/10"></span>

                                <!-- Animated ripples while listening -->
                                <span x-show="listening" x-cloak class="pointer-events-none absolute w-20 h-20 rounded-full border-2 border-emerald-400/60 voice-orb-ring"></span>
                                <span x-show="listening" x-cloak class="pointer-events-none absolute w-20 h-20 rounded-full border border-emerald-300/40 voice-orb-ring" style="animation-delay: 0.9s"></span>

                                <button type="button" @click="toggle()" :disabled="!supported"
                                    aria-label="Input Suara"
                                    class="relative z-10 w-[4.75rem] h-[4.75rem] rounded-full flex items-center justify-center text-white transition-transform duration-200 active:scale-95 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                    :class="listening ? 'voice-orb-listening scale-105' : 'voice-orb-surface'">
                                    <flux:icon.microphone class="w-8 h-8 drop-shadow-sm" x-show="!listening" />
                                    <flux:icon.stop class="w-7 h-7 drop-shadow-sm" x-show="listening" x-cloak />
                                </button>
                            </div>

                            <!-- Right Equalizer -->
                            <div class="flex items-center gap-[5px] h-11">
                                <span class="voice-bar bg-emerald-400/70 h-4" :class="listening && 'voice-bar-active'" style="animation-delay: 0.32s"></span>
                                <span class="voice-bar bg-emerald-300 h-7" :class="listening && 'voice-bar-active'" style="animation-delay: 0.14s"></span>
                                <span class="voice-bar bg-emerald-400 h-9" :class="listening && 'voice-bar-active'" style="animation-delay: 0.38s"></span>
                                <span class="voice-bar bg-emerald-400/80 h-6" :class="listening && 'voice-bar-active'" style="animation-delay: 0.2s"></span>
                                <span class="voice-bar bg-emerald-400/70 h-3" :class="listening && 'voice-bar-active'" style="animation-delay: 0.08s"></span>
                            </div>
                        </div>

                        <!-- Caption & Reset -->
                        <div class="relative mt-4 flex flex-col items-center gap-1.5 text-center">
                            <p class="text-[12.5px] font-medium text-zinc-500 dark:text-zinc-400"
                               x-text="!supported
                                   ? 'Browser ini belum mendukung rekaman suara'
                                   : (listening ? 'Mendengarkan... tap untuk berhenti' : 'Tap untuk mulai voice input')"></p>

                            <div class="flex items-center gap-2">
                                <span x-show="parsedItems.length > 0 || matchedCustomer" x-cloak
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                    <flux:icon.check class="w-3 h-3" />
                                    <span x-text="parsedItems.length + ' barang masuk'"></span>
                                </span>
                                <button type="button" x-show="transcript.trim().length > 0" x-cloak @click="resetAll()"
                                    class="text-[11px] font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-white px-2 py-0.5 rounded-full bg-zinc-200/70 dark:bg-white/10 cursor-pointer">
                                    Ulang
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Desktop: Compact Horizontal Card -->
                    <div class="hidden sm:flex items-center justify-between gap-3 rounded-3xl border border-zinc-200 dark:border-white/10 bg-zinc-50 dark:bg-white/[0.04] p-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <button type="button" @click="toggle()" :disabled="!supported"
                                class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 transition-all active:scale-95 cursor-pointer text-white disabled:opacity-40 disabled:cursor-not-allowed"
                                :class="listening ? 'voice-orb-listening animate-pulse' : 'voice-orb-surface'">
                                <flux:icon.microphone class="w-5 h-5" x-show="!listening" />
                                <flux:icon.stop class="w-4 h-4" x-show="listening" x-cloak />
                            </button>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-zinc-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                    <span>Input Suara</span>
                                    <span x-show="listening" x-cloak class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/15 text-emerald-500">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                        Mendengarkan...
                                    </span>
                                    <span x-show="parsedItems.length > 0 || matchedCustomer" x-cloak
                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                        <flux:icon.check class="w-3 h-3" />
                                        <span x-text="parsedItems.length + ' barang masuk'"></span>
                                    </span>
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate"
                                    x-text="supported ? 'Ngomong langsung otomatis mengisi form di bawah.' : 'Browser ini belum mendukung rekaman suara.'"></div>
                            </div>
                        </div>

                        <button type="button" x-show="transcript.trim().length > 0" x-cloak @click="resetAll()"
                            class="text-[11px] font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-white px-2.5 py-1 rounded-lg hover:bg-zinc-200/60 dark:hover:bg-white/10 cursor-pointer shrink-0">
                            Ulang
                        </button>
                    </div>

                    <!-- Live / Editable Transcript (Always visible below orb/bar when active) -->
                    <div x-show="listening || transcript.trim().length > 0 || errorMsg" x-cloak class="space-y-2">
                        <div x-show="errorMsg" x-cloak class="text-[11px] text-rose-500 bg-rose-500/10 rounded-xl px-3 py-2" x-text="errorMsg"></div>

                        <textarea x-model="transcript" @input="parseTranscript(true)" rows="2"
                            placeholder="Hasil suara muncul di sini... otomatis mengisi daftar barang"
                            class="w-full rounded-2xl bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 px-3.5 py-2.5 text-xs text-zinc-900 dark:text-white placeholder-zinc-400 focus:outline-none focus:border-emerald-500 resize-none"></textarea>

                        <!-- Unmatched notice -->
                        <div x-show="unmatchedText" x-cloak class="text-[11px] text-amber-600 dark:text-amber-400 bg-amber-500/10 border border-amber-500/20 rounded-xl px-3 py-1.5">
                            Belum dikenali: <span class="font-medium" x-text="unmatchedText"></span>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Customer and Price Type Selection -->
                <div>
                    <div
                        class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">
                        <!-- Customer Selection -->
                        <label
                            class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] {{ $editingOrderId ? 'cursor-not-allowed opacity-75' : 'cursor-text' }}">
                            <span
                                class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                                Pelanggan
                            </span>
                            <div class="flex-1">
                                @if ($editingOrderId)
                                    <x-searchable-select wire:model="customer_id" :options="$this->editingCustomerOptions" :disabled="true"
                                        variant="ios" />
                                @else
                                    <x-searchable-select wire:model="customer_id" :options="$this->customerOptions" :searchable="true"
                                        variant="ios" placeholder="Pilih pelanggan..." />
                                @endif
                            </div>
                        </label>
                    </div>
                    <x-error-ios name="customer_id" />
                </div>

                <!-- Dynamic Order Items -->
                <div>
                    <flux:heading size="sm" class="mb-3 px-1">Daftar Barang (Item)</flux:heading>

                    <div
                        class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">
                        @foreach ($orderItems as $index => $item)
                            <div class="flex flex-row items-center px-4 py-2 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07]"
                                wire:key="item-{{ $index }}">
                                <div class="flex-1 w-full">
                                    <x-searchable-select wire:model="orderItems.{{ $index }}.item_id"
                                        :options="$this->items->mapWithKeys(fn($i) => [$i->id => ($i->category?->name ?? 'Lain-lain') . ' ' . $i->name])->toArray()" variant="ios" placeholder="Pilih Barang..."
                                        class="[&>button]:!ms-0 [&>button]:!w-full" />
                                </div>

                                <div class="w-24 ml-2 shrink-0">
                                    <x-stepper wire:model="orderItems.{{ $index }}.quantity" variant="inside"
                                        min="1" step="1" placeholder="1" />
                                </div>

                                <div class="ml-3 shrink-0">
                                    <flux:dropdown align="end">
                                        <flux:button variant="subtle" size="sm" icon="ellipsis-vertical" class="text-zinc-500" />
                                        <flux:menu class="min-w-48">
                                            <div class="px-3 py-2 text-xs font-medium text-zinc-500 dark:text-zinc-400">Tipe Harga</div>
                                            <flux:menu.radio.group wire:model.live="orderItems.{{ $index }}.price_type">
                                                @php
                                                    $selectedItem = $this->items()->firstWhere('id', $item['item_id'] ?? null);
                                                    $availablePrices = $selectedItem ? ($selectedItem->prices ?? ['umum' => 0]) : ['umum' => 0];
                                                @endphp
                                                @foreach(array_keys($availablePrices) as $priceKey)
                                                    <flux:menu.radio value="{{ $priceKey }}">{{ ucwords(str_replace('_', ' ', $priceKey)) }}</flux:menu.radio>
                                                @endforeach
                                            </flux:menu.radio.group>
                                            
                                            <flux:menu.separator />
                                            
                                            <flux:menu.item variant="danger" icon="trash" wire:click="removeOrderItem({{ $index }})" :disabled="count($orderItems) <= 1">Hapus Barang</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>

                                @if (!$loop->last)
                                    <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10">
                                    </div>
                                @endif
                            </div>
                            @error('orderItems.' . $index . '.item_id')
                                <div class="px-4 py-1.5 text-xs text-red-500 bg-red-50 dark:bg-red-500/10">
                                    {{ $message }}</div>
                            @enderror
                            @error('orderItems.' . $index . '.price_type')
                                <div class="px-4 py-1.5 text-xs text-red-500 bg-red-50 dark:bg-red-500/10">
                                    {{ $message }}</div>
                            @enderror
                        @endforeach

                        <div class="relative">
                            <div class="absolute top-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                            <button type="button" wire:click="addOrderItem"
                                class="w-full py-3 flex items-center justify-center gap-2 text-[14px] font-medium text-accent hover:bg-zinc-50 dark:hover:bg-white/[0.02] transition-colors cursor-text">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                Tambah Barang
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <flux:button class="!rounded-full" type="submit" variant="primary">
                    {{ $editingOrderId ? 'Simpan Perubahan' : 'Tambah Pesanan' }}</flux:button>
                <flux:button class="!rounded-full" x-on:click="$flux.modal('create-order-modal').close()"
                    variant="outline">
                    Batal</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Item Summary Modal -->
    <flux:modal :closable="false" scroll="body" name="item-summary" class="md:max-w-xl !rounded-3xl">
        <flux:heading>Rekap Barang</flux:heading>
        <flux:subheading>Total keseluruhan barang yang dipesan di buku ini.</flux:subheading>

        <div class="mt-6">
            <div
                class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
                <flux:table
                    class="[&_th:first-child]:!ps-6 [&_td:first-child]:!ps-6 [&_th:last-child]:!pe-6 [&_td:last-child]:!pe-6">
                    <flux:table.columns>
                        <flux:table.column>Nama Barang</flux:table.column>
                        <flux:table.column>Total Dipesan</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse($this->summary['items'] as $item)
                            <flux:table.row>
                                <flux:table.cell>{{ $item['name'] }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge color="sky">{{ $item['quantity'] }} item</flux:badge>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="2" class="text-center text-zinc-500 py-6">Belum ada
                                    barang
                                    yang dipesan.</flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                    <tfoot class="border-t border-zinc-200 dark:border-white/10">
                        <flux:table.row class="bg-zinc-50 dark:bg-white/5">
                            <flux:table.cell>
                                <span class="font-semibold text-zinc-900 dark:text-white">Total Keseluruhan</span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <span
                                    class="font-semibold text-zinc-900 dark:text-white">{{ $this->summary['totalItemsCount'] }}
                                    item</span>
                            </flux:table.cell>
                        </flux:table.row>
                    </tfoot>
                </flux:table>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <flux:button x-on:click="$flux.modal('item-summary').close()" variant="ghost">Tutup</flux:button>
        </div>
    </flux:modal>

    @can('order_books:bypass-lock')
        <!-- Unlock Edit Modal (Password Admin setelah Selesai Order) -->
        <flux:modal :closable="false" scroll="body" name="unlock-order-book-modal" class="md:w-96 !rounded-3xl">
            <form wire:submit="unlockWithPassword" class="space-y-4">
                <div>
                    <flux:heading size="lg">Buka Kunci Edit</flux:heading>
                    <flux:description>
                        Masukkan password akun Anda untuk mengedit buku order yang sudah selesai.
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

    @if (config('services.voice_order.enabled'))
    <script src="{{ asset('js/voice-dictionary.js') }}?v={{ file_exists(public_path('js/voice-dictionary.js')) ? filemtime(public_path('js/voice-dictionary.js')) : 1 }}"></script>
    <script>
        window.voiceOrderWidget = function (catalog, isEditing, $wire) {
            // Kamus dimuat dari public/js/voice-dictionary.js (mudah diedit tanpa npm run build)
            const PHRASE_MAP = window.VOICE_PHRASE_MAP || [];
            const POST_NORMALIZE = window.VOICE_POST_NORMALIZE || [];

            const normalize = (str) => {
                let s = ' ' + String(str || '').toLowerCase() + ' ';
                // Ubah koma desimal (4,5) agar tetap utuh, koma pemisah jadi spasi
                s = s.replace(/(\d),(\d)/g, '$1.$2');
                s = s.replace(/[,;.\n]+/g, ' ');
                for (const [regex, rep] of PHRASE_MAP) {
                    s = s.replace(regex, rep);
                }
                for (const [regex, rep] of POST_NORMALIZE) {
                    s = s.replace(regex, rep);
                }
                return s.replace(/\s+/g, ' ').trim();
            };

            const buildCandidates = (items) => {
                const list = [];
                for (const it of items) {
                    const catAliasTerms = (it.category_aliases || []).map(ca => `${ca} ${it.name}`);
                    const rawTerms = [
                        ...(it.aliases || []),
                        ...catAliasTerms,
                        it.label,
                        it.name,
                        it.code,
                    ].filter(Boolean);

                    const seen = new Set();
                    for (const term of rawTerms) {
                        const norm = normalize(term);
                        if (!norm || norm.length < 2 || seen.has(norm)) continue;
                        seen.add(norm);
                        // Buat varian tanpa spasi/slash untuk kode seperti "4k/10" -> "4k 10"
                        const spaced = norm.replace(/[\/\-]+/g, ' ').replace(/\s+/g, ' ').trim();
                        list.push({ item: it, key: norm, raw: term, priority: (it.aliases || []).includes(term) ? 2 : 1 });
                        if (spaced !== norm && !seen.has(spaced)) {
                            seen.add(spaced);
                            list.push({ item: it, key: spaced, raw: term, priority: 1 });
                        }
                    }
                }
                // Urutkan dari frasa terpanjang agar "kpl 1/4" menang atas "1/4"
                list.sort((a, b) => (b.key.length - a.key.length) || (b.priority - a.priority));
                return list;
            };

            const candidates = buildCandidates(catalog.items || []);
            const customers = (catalog.customers || []).map(c => ({
                ...c,
                norm: normalize(c.name),
            })).sort((a, b) => b.norm.length - a.norm.length);

            const escapeRegex = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

            return {
                supported: !!(window.SpeechRecognition || window.webkitSpeechRecognition),
                isEditing: !!isEditing,
                listening: false,
                recognition: null,
                transcript: '',
                finalTranscript: '',
                errorMsg: '',
                parsedItems: [],
                matchedCustomer: null,
                unmatchedText: '',
                syncTimer: null,
                lastSignature: '',

                toggle() {
                    if (this.listening) {
                        this.stop();
                    } else {
                        this.start();
                    }
                },

                start() {
                    if (!this.supported) return;
                    this.errorMsg = '';
                    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
                    this.recognition = new SR();
                    this.recognition.lang = 'id-ID';
                    this.recognition.continuous = true;
                    this.recognition.interimResults = true;
                    this.recognition.maxAlternatives = 5;

                    this.finalTranscript = this.transcript ? this.transcript.trim() + ' ' : '';

                    const scoreAlternative = (text) => {
                        const norm = normalize(text);
                        if (!norm) return -1;
                        let work = ' ' + norm + ' ';
                        let hits = 0;
                        let matchedChars = 0;
                        const used = [];
                        for (const cand of candidates) {
                            const re = new RegExp('(^|\\s)(' + escapeRegex(cand.key) + ')(?=\\s|$)', 'g');
                            let m;
                            while ((m = re.exec(work)) !== null) {
                                const start = m.index + m[1].length;
                                const end = start + m[2].length;
                                if (used.some(h => !(end <= h.start || start >= h.end))) continue;
                                used.push({ start, end });
                                hits++;
                                matchedChars += m[2].length;
                            }
                        }
                        return hits * 100 + matchedChars;
                    };

                    this.recognition.onresult = (event) => {
                        let interim = '';
                        let gotFinal = false;
                        for (let i = event.resultIndex; i < event.results.length; i++) {
                            const res = event.results[i];
                            if (res.isFinal) {
                                // Pilih alternatif terbaik dari 5 tebakan Google berdasarkan kecocokan katalog barang
                                let bestTxt = res[0].transcript;
                                let bestScore = scoreAlternative(bestTxt);
                                for (let j = 1; j < res.length; j++) {
                                    const altTxt = res[j].transcript;
                                    const altScore = scoreAlternative(altTxt);
                                    if (altScore > bestScore) {
                                        bestScore = altScore;
                                        bestTxt = altTxt;
                                    }
                                }
                                this.finalTranscript += bestTxt + ' ';
                                gotFinal = true;
                            } else {
                                interim += res[0].transcript;
                            }
                        }
                        this.transcript = (this.finalTranscript + interim).trim();
                        this.parseTranscript(gotFinal);
                    };

                    this.recognition.onerror = (event) => {
                        if (event.error === 'not-allowed') {
                            this.errorMsg = 'Izin mikrofon ditolak browser. Aktifkan izin mic untuk situs ini.';
                        } else if (event.error !== 'no-speech' && event.error !== 'aborted') {
                            this.errorMsg = 'Gagal merekam suara: ' + event.error;
                        }
                        this.listening = false;
                    };

                    this.recognition.onend = () => {
                        this.listening = false;
                        this.parseTranscript(true);
                    };

                    try {
                        this.recognition.start();
                        this.listening = true;
                    } catch (e) {
                        this.errorMsg = 'Tidak bisa memulai mikrofon.';
                        this.listening = false;
                    }
                },

                stop() {
                    if (this.recognition) {
                        try { this.recognition.stop(); } catch (e) {}
                    }
                    this.listening = false;
                },

                resetAll() {
                    this.stop();
                    clearTimeout(this.syncTimer);
                    this.transcript = '';
                    this.finalTranscript = '';
                    this.parsedItems = [];
                    this.matchedCustomer = null;
                    this.unmatchedText = '';
                    this.errorMsg = '';
                    this.lastSignature = '';
                },

                scheduleSync() {
                    clearTimeout(this.syncTimer);
                    this.syncTimer = setTimeout(() => {
                        const items = this.parsedItems.map(r => ({ item_id: r.item_id, quantity: r.quantity }));
                        const customerId = (!this.isEditing && this.matchedCustomer) ? this.matchedCustomer.id : null;
                        if (items.length === 0 && !customerId) return;

                        const sig = JSON.stringify({ items, customerId });
                        if (sig === this.lastSignature) return;
                        this.lastSignature = sig;

                        $wire.applyVoiceItems(items, customerId, true);
                    }, 400);
                },

                parseTranscript(shouldSync = false) {
                    const normText = normalize(this.transcript);
                    if (!normText) {
                        this.parsedItems = [];
                        this.matchedCustomer = null;
                        this.unmatchedText = '';
                        return;
                    }

                    // 1. Cari semua kemunculan item (terpanjang dulu, tanpa tumpang tindih)
                    let work = ' ' + normText + ' ';
                    const hits = [];

                    for (const cand of candidates) {
                        const re = new RegExp('(^|\\s)(' + escapeRegex(cand.key) + ')(?=\\s|$)', 'g');
                        let m;
                        while ((m = re.exec(work)) !== null) {
                            const start = m.index + m[1].length;
                            const end = start + m[2].length;
                            // Pastikan tidak menimpa posisi hit sebelumnya
                            if (hits.some(h => !(end <= h.start || start >= h.end))) continue;
                            hits.push({ start, end, item: cand.item, matchedText: m[2] });
                        }
                    }

                    hits.sort((a, b) => a.start - b.start);

                    // 2. Ambil angka qty di sebelah kanan tiap item (atau kiri jika di akhir tidak ada)
                    const byItem = new Map();
                    const consumedRanges = [];

                    for (let i = 0; i < hits.length; i++) {
                        const h = hits[i];
                        const nextStart = i + 1 < hits.length ? hits[i + 1].start : work.length;
                        const afterSlice = work.slice(h.end, nextStart);
                        const afterMatch = afterSlice.match(/^\s*(?:x|kali|sebanyak|jumlah|qty)?\s*(\d+)\b/);

                        let qty = 1;
                        let rangeStart = h.start;
                        let rangeEnd = h.end;

                        if (afterMatch) {
                            qty = Math.max(1, parseInt(afterMatch[1], 10));
                            rangeEnd = h.end + afterMatch[0].length;
                        } else {
                            const prevEnd = i > 0 ? consumedRanges[i - 1]?.end ?? 0 : 0;
                            const beforeSlice = work.slice(prevEnd, h.start);
                            const beforeMatch = beforeSlice.match(/(\d+)\s*(?:x|kali)?\s*$/);
                            if (beforeMatch) {
                                qty = Math.max(1, parseInt(beforeMatch[1], 10));
                                rangeStart = h.start - beforeMatch[0].length;
                            }
                        }

                        consumedRanges.push({ start: rangeStart, end: rangeEnd });

                        if (byItem.has(h.item.id)) {
                            byItem.get(h.item.id).quantity += qty;
                        } else {
                            byItem.set(h.item.id, {
                                item_id: h.item.id,
                                label: h.item.label,
                                quantity: qty,
                                matchedText: h.matchedText,
                            });
                        }
                    }

                    this.parsedItems = Array.from(byItem.values());

                    // 3. Kumpulkan sisa teks yang belum terpakai untuk deteksi pelanggan & peringatan
                    let leftover = '';
                    let cursor = 0;
                    for (const r of consumedRanges) {
                        leftover += ' ' + work.slice(cursor, r.start);
                        cursor = Math.max(cursor, r.end);
                    }
                    leftover += ' ' + work.slice(cursor);
                    leftover = leftover.replace(/\b(dan|terus|sama|lalu|tambah|pesan|order|pesanan|bu|ibu|pak|bapak|toko|mas|mbak)\b/g, ' ').replace(/\s+/g, ' ').trim();

                    // Deteksi pelanggan dari sisa teks
                    this.matchedCustomer = null;
                    if (!this.isEditing && leftover) {
                        for (const c of customers) {
                            if (c.norm.length < 3) continue;
                            if (leftover.includes(c.norm) || normText.includes(c.norm)) {
                                this.matchedCustomer = { id: c.id, name: c.name };
                                leftover = leftover.replace(c.norm, ' ').replace(/\s+/g, ' ').trim();
                                break;
                            }
                        }
                    }

                    this.unmatchedText = leftover.length >= 2 ? leftover : '';

                    if (shouldSync) {
                        this.scheduleSync();
                    }
                },
            };
        };
    </script>
    @endif
</div>
