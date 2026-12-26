<div class="w-full space-y-5"
    x-data="{
        clock: '',
        dateLabel: '',
        gpsStatus: 'loading',
        gpsError: '',
        lat: @entangle('lat'),
        lng: @entangle('lng'),
        accuracy: @entangle('accuracy'),
        photoDataUrl: @entangle('photoDataUrl'),
        cameraOpen: false,
        cameraError: '',
        cameraStream: null,
        init() {
            this.tick();
            setInterval(() => this.tick(), 1000);
            this.fetchGps();
            if (navigator.permissions?.query) {
                navigator.permissions.query({ name: 'geolocation' }).then((res) => {
                    res.onchange = () => {
                        if (res.state === 'granted') this.fetchGps();
                    };
                }).catch(() => {});
            }
        },
        async openCamera() {
            this.cameraError = '';
            this.cameraOpen = true;
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.cameraError = 'Browser ini tidak mendukung kamera langsung. Gunakan Chrome/Safari via HTTPS.';
                return;
            }
            try {
                this.cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 720 } },
                    audio: false
                });
                this.$nextTick(() => {
                    if (this.$refs.video) {
                        this.$refs.video.srcObject = this.cameraStream;
                    }
                });
            } catch (e) {
                this.cameraError = 'Izin kamera ditolak atau kamera tidak tersedia. Aktifkan izin kamera untuk situs ini.';
            }
        },
        capturePhoto() {
            const video = this.$refs.video;
            if (!video || !video.videoWidth) return;
            const canvas = this.$refs.canvas;
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            // Mirror horizontal supaya hasil foto selfie sama dengan preview kamera depan
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            this.photoDataUrl = canvas.toDataURL('image/jpeg', 0.82);
            this.closeCamera();
        },
        closeCamera() {
            if (this.cameraStream) {
                this.cameraStream.getTracks().forEach(t => t.stop());
                this.cameraStream = null;
            }
            this.cameraOpen = false;
            this.cameraError = '';
        },
        tick() {
            const now = new Date();
            this.clock = now.toLocaleTimeString('id-ID', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' });
            this.dateLabel = now.toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
        },
        fetchGps(highAccuracy = true) {
            if (!navigator.geolocation) {
                this.gpsStatus = 'unsupported';
                this.gpsError = 'Browser ini tidak mendukung GPS.';
                return;
            }
            this.gpsStatus = 'loading';
            this.gpsError = '';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.lat = Number(pos.coords.latitude.toFixed(7));
                    this.lng = Number(pos.coords.longitude.toFixed(7));
                    this.accuracy = Math.round(pos.coords.accuracy);
                    this.gpsStatus = 'ready';
                },
                (err) => {
                    if (highAccuracy && (err.code === 2 || err.code === 3)) {
                        this.fetchGps(false);
                        return;
                    }
                    this.gpsStatus = 'error';
                    if (err.code === 1) {
                        this.gpsError = 'Izin lokasi diblokir browser atau Windows Location Service belum aktif (Settings → Privacy → Location).';
                    } else if (err.code === 2) {
                        this.gpsError = 'Posisi lokasi tidak tersedia. Pastikan GPS / Wi-Fi dan Location Service aktif.';
                    } else if (err.code === 3) {
                        this.gpsError = 'Waktu pencarian GPS habis. Coba tap Refresh GPS.';
                    } else {
                        this.gpsError = 'Gagal mengambil lokasi: ' + (err.message || 'unknown error');
                    }
                },
                {
                    enableHighAccuracy: highAccuracy,
                    timeout: highAccuracy ? 10000 : 15000,
                    maximumAge: highAccuracy ? 0 : 60000,
                }
            );
        }
    }">

    <!-- Header -->
    <div class="flex items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Absensi Saya</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                Catat kehadiran harian Anda beserta waktu &amp; lokasi GPS.
            </flux:text>
        </div>

        @can('attendances:read')
            <flux:button href="{{ route('attendances.index') }}" wire:navigate variant="outline" size="sm" icon="clipboard-document-list">
                Rekap Admin
            </flux:button>
        @endcan
    </div>

    @if (!$this->employee)
        <div class="rounded-3xl border border-amber-500/30 bg-amber-500/10 p-6 text-center space-y-2">
            <flux:icon.exclamation-triangle class="w-8 h-8 text-amber-500 mx-auto" />
            <flux:heading size="md">Akun Belum Terhubung ke Data Pegawai</flux:heading>
            <flux:text class="text-sm text-zinc-600 dark:text-zinc-300">
                Minta admin menghubungkan akun Anda pada menu <strong>Database &rarr; Pegawai</strong> agar bisa melakukan absensi mandiri.
            </flux:text>
        </div>
    @else
        @php $today = $this->todayAttendance; @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Hero Clock & Status Card -->
        <div class="lg:col-span-7 rounded-3xl bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-6 shadow-xs space-y-5">
            <div class="flex flex-col items-center text-center">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400" x-text="dateLabel">
                    {{ now()->translatedFormat('l, d F Y') }}
                </div>
                <div class="mt-1 text-4xl sm:text-5xl font-bold font-mono tracking-tight text-zinc-900 dark:text-white tabular-nums" x-text="clock">
                    {{ now()->format('H:i:s') }}
                </div>
                <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $this->employee->name }} &bull; {{ $this->employee->position ?: 'Pegawai' }}
                </div>
            </div>

            <!-- Today's Check-in / Check-out Summary -->
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-zinc-50 dark:bg-white/[0.04] border border-zinc-200/80 dark:border-white/10 p-3.5 text-center">
                    <div class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400">Jam Masuk</div>
                    <div class="mt-1 text-lg font-bold font-mono tabular-nums {{ $today?->check_in_at ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-400' }}">
                        {{ $today?->check_in_at ? $today->check_in_at->format('H:i:s') : '--:--:--' }}
                    </div>
                    @if ($today?->checkInMapsUrl())
                        <a href="{{ $today->checkInMapsUrl() }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[10px] text-sky-600 dark:text-sky-400 hover:underline">
                            <flux:icon.map-pin class="w-3 h-3" /> Lihat Lokasi
                        </a>
                    @endif
                </div>
                <div class="rounded-2xl bg-zinc-50 dark:bg-white/[0.04] border border-zinc-200/80 dark:border-white/10 p-3.5 text-center">
                    <div class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400">Jam Pulang</div>
                    <div class="mt-1 text-lg font-bold font-mono tabular-nums {{ $today?->check_out_at ? 'text-sky-600 dark:text-sky-400' : 'text-zinc-400' }}">
                        {{ $today?->check_out_at ? $today->check_out_at->format('H:i:s') : '--:--:--' }}
                    </div>
                    @if ($today?->checkOutMapsUrl())
                        <a href="{{ $today->checkOutMapsUrl() }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[10px] text-sky-600 dark:text-sky-400 hover:underline">
                            <flux:icon.map-pin class="w-3 h-3" /> Lihat Lokasi
                        </a>
                    @endif
                </div>
            </div>

            <!-- Live GPS Status Bar -->
            <div class="rounded-2xl border px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs"
                :class="gpsStatus === 'ready'
                    ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                    : (gpsStatus === 'loading'
                        ? 'border-zinc-200 dark:border-white/10 bg-zinc-50 dark:bg-white/5 text-zinc-500 dark:text-zinc-400'
                        : 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300')">
                <div class="flex items-center gap-2 min-w-0">
                    <flux:icon.map-pin class="w-4 h-4 shrink-0" />
                    <div class="min-w-0">
                        <template x-if="gpsStatus === 'loading'">
                            <span>Mendeteksi lokasi GPS...</span>
                        </template>
                        <template x-if="gpsStatus === 'ready'">
                            <div class="truncate">
                                <span class="font-semibold">Lokasi aktif</span>
                                <span class="font-mono text-[11px] opacity-80 ml-1" x-text="`${lat}, ${lng} (±${accuracy}m)`"></span>
                            </div>
                        </template>
                        <template x-if="gpsStatus === 'error' || gpsStatus === 'unsupported'">
                            <span x-text="gpsError"></span>
                        </template>
                    </div>
                </div>
                <button type="button" @click="fetchGps()" class="px-2 py-1 rounded-lg bg-white/70 dark:bg-black/20 font-semibold text-[11px] shrink-0 cursor-pointer hover:opacity-80">
                    Refresh GPS
                </button>
            </div>

            @if (!$today || !$today->check_out_at)
                <!-- Optional Photo + Notes (iOS Connected List) -->
                <div class="bg-zinc-50 dark:bg-white/[0.03] rounded-3xl border border-zinc-200 dark:border-white/10 overflow-hidden">
                    <!-- Foto Selfie (Opsional — Wajib Kamera Langsung, Tanpa Galeri) -->
                    <div class="flex items-center justify-between px-4 py-3 relative hover:bg-zinc-100/70 dark:hover:bg-white/[0.04] transition-colors">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <flux:icon.camera class="w-4 h-4 text-zinc-500 shrink-0" />
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-zinc-900 dark:text-white">Foto Selfie <span class="text-xs font-normal text-zinc-400">(Opsional)</span></div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate" x-text="photoDataUrl ? 'Foto kamera siap dikirim' : 'Wajib langsung dari kamera (tanpa galeri)'"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" x-show="photoDataUrl" x-cloak @click="photoDataUrl = null"
                                class="text-xs font-medium text-rose-500 hover:text-rose-600 cursor-pointer">
                                Hapus
                            </button>
                            <button type="button" @click="openCamera()"
                                class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:opacity-80 cursor-pointer"
                                x-text="photoDataUrl ? 'Ulangi' : 'Ambil Foto'">
                            </button>
                        </div>
                        <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                    </div>

                    <!-- Catatan -->
                    <label class="flex items-center px-4 py-1.5 cursor-text">
                        <span class="text-sm font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2">Catatan</span>
                        <input type="text" wire:model="notes" placeholder="Opsional..."
                            class="w-full bg-transparent border-none outline-none focus:ring-0 text-sm text-zinc-700 dark:text-zinc-200 placeholder-zinc-400 px-0 py-2 text-right" />
                    </label>
                </div>

                <!-- Live Camera Overlay (Zero Gallery Access) -->
                <div x-show="cameraOpen" x-cloak
                    class="fixed inset-0 z-[120] bg-black/90 flex flex-col items-center justify-center p-4 gap-4">
                    <div class="w-full max-w-sm rounded-3xl overflow-hidden bg-zinc-900 border border-white/10 shadow-2xl">
                        <div class="relative aspect-square bg-black flex items-center justify-center">
                            <video x-ref="video" autoplay playsinline muted class="w-full h-full object-cover -scale-x-100"></video>
                            <div x-show="cameraError" x-cloak class="absolute inset-0 bg-zinc-900/95 flex flex-col items-center justify-center p-6 text-center gap-2">
                                <flux:icon.camera class="w-8 h-8 text-amber-400" />
                                <p class="text-xs text-zinc-200" x-text="cameraError"></p>
                            </div>
                        </div>
                        <div class="p-4 flex items-center justify-center gap-3 bg-zinc-900">
                            <button type="button" @click="closeCamera()"
                                class="px-5 py-2.5 rounded-full bg-zinc-800 hover:bg-zinc-700 text-white text-sm font-semibold cursor-pointer">
                                Batal
                            </button>
                            <button type="button" @click="capturePhoto()" x-show="!cameraError"
                                class="px-6 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold flex items-center gap-2 cursor-pointer active:scale-95 transition-transform">
                                <flux:icon.camera class="w-4 h-4" />
                                Jepret Foto
                            </button>
                        </div>
                    </div>
                    <canvas x-ref="canvas" class="hidden"></canvas>
                </div>

                <div x-show="photoDataUrl" x-cloak class="flex items-center justify-center">
                    <img :src="photoDataUrl" alt="Preview Selfie" class="h-32 w-32 object-cover rounded-2xl border border-zinc-200 dark:border-white/10 shadow-xs" />
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col gap-2.5">
                    @if (!$today || !$today->check_in_at)
                        @if ($today && in_array($today->status, ['izin', 'sakit']))
                            <div class="text-center text-xs text-sky-600 dark:text-sky-400 font-medium py-1">
                                Hari ini Anda tercatat <strong>{{ strtoupper($today->status) }}</strong>.
                            </div>
                        @else
                            <flux:button wire:click="submitCheckIn" variant="primary" icon="finger-print" class="!rounded-full !py-3 text-base font-bold w-full">
                                Absen Masuk Sekarang
                            </flux:button>
                            <flux:button wire:click="openLeaveModal" variant="outline" icon="document-text" class="!rounded-full w-full">
                                Ajukan Izin / Sakit
                            </flux:button>
                        @endif
                    @else
                        <flux:button wire:click="submitCheckOut" variant="primary" icon="arrow-right-start-on-rectangle" class="!rounded-full !py-3 text-base font-bold w-full">
                            Absen Pulang Sekarang
                        </flux:button>
                    @endif
                </div>
            @else
                <div class="rounded-2xl bg-emerald-500/10 border border-emerald-500/20 px-4 py-3 text-center text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                    Absensi hari ini sudah lengkap (Masuk &amp; Pulang tercatat). Terima kasih!
                </div>
            @endif
        </div>

        <!-- Riwayat Bulan Ini -->
        <div class="lg:col-span-5 space-y-2.5 lg:sticky lg:top-6">
            <div class="flex items-center justify-between px-1">
                <flux:heading size="md">Riwayat {{ now()->translatedFormat('F Y') }}</flux:heading>
                <flux:badge size="sm" color="zinc">{{ $this->monthlyHistory->count() }} hari</flux:badge>
            </div>

            <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs overflow-hidden">
                @forelse ($this->monthlyHistory as $row)
                    <div class="px-4 py-3 flex items-center justify-between gap-3 relative">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-semibold text-zinc-900 dark:text-white">
                                    {{ $row->date->translatedFormat('D, d M Y') }}
                                </span>
                                <flux:badge size="sm" color="{{ \App\Models\Attendance::statusColor($row->status) }}">
                                    {{ \App\Models\Attendance::statusLabels()[$row->status] ?? ucfirst($row->status) }}
                                </flux:badge>
                            </div>
                            <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400 font-mono">
                                Masuk: {{ $row->check_in_at?->format('H:i:s') ?? '-' }}
                                &bull; Pulang: {{ $row->check_out_at?->format('H:i:s') ?? '-' }}
                            </div>
                            @if ($row->notes)
                                <div class="mt-0.5 text-[11px] text-zinc-500 dark:text-zinc-400 truncate">{{ $row->notes }}</div>
                            @endif
                        </div>
                        @if ($row->checkInMapsUrl())
                            <a href="{{ $row->checkInMapsUrl() }}" target="_blank" title="Lihat lokasi absen masuk"
                                class="p-2 rounded-xl bg-zinc-100 dark:bg-white/10 text-sky-600 dark:text-sky-400 hover:opacity-80 shrink-0">
                                <flux:icon.map-pin class="w-4 h-4" />
                            </a>
                        @endif
                        @if (!$loop->last)
                            <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                        @endif
                    </div>
                @empty
                    <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                        Belum ada riwayat absensi bulan ini.
                    </div>
                @endforelse
            </div>
        </div>
        </div>
    @endif

    <!-- Modal Ajukan Izin / Sakit -->
    <flux:modal :closable="false" scroll="body" name="leave-request-modal" class="md:w-96 !rounded-3xl">
        <form wire:submit="submitLeave" class="space-y-4">
            <div>
                <flux:heading size="lg">Ajukan Izin / Sakit</flux:heading>
                <flux:description>Catat ketidakhadiran Anda untuk diketahui admin.</flux:description>
            </div>

            <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs overflow-hidden">
                <label class="flex items-center px-4 py-1.5 relative">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Jenis</span>
                    <div class="flex-1">
                        <x-searchable-select wire:model="leaveStatus"
                            :options="['izin' => 'Izin', 'sakit' => 'Sakit']"
                            variant="ios" />
                    </div>
                    <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                </label>

                <label class="flex items-center px-4 py-1.5 relative">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Tanggal</span>
                    <div class="flex-1 min-w-0">
                        <x-date-picker type="date" wire:model="leaveDate" variant="ios" :clearable="false" />
                    </div>
                    <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                </label>

                <label class="flex items-center px-4 py-1.5">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Alasan</span>
                    <input type="text" wire:model="leaveNotes" placeholder="Keterangan singkat..."
                        class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-700 dark:text-zinc-200 placeholder-zinc-400 px-0 py-2 text-right" />
                </label>
                <x-error-ios name="leaveNotes" />
            </div>

            <div class="flex flex-col gap-2">
                <flux:button type="submit" variant="primary" class="!rounded-full w-full">Simpan</flux:button>
                <flux:modal.close>
                    <flux:button type="button" variant="outline" class="!rounded-full w-full">Batal</flux:button>
                </flux:modal.close>
            </div>
        </form>
    </flux:modal>
</div>
