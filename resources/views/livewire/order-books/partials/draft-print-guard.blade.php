@if ($orderBook->status === 'draft')
    {{-- Banner mode pratinjau (hidden on print) --}}
    <div class="no-print mb-4 rounded-2xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 flex items-center gap-3 text-amber-800 dark:text-amber-300">
        <flux:icon.lock-closed class="w-5 h-5 shrink-0 text-amber-600 dark:text-amber-400" />
        <div class="text-xs sm:text-sm leading-snug">
            <strong>Mode Pratinjau (Draft):</strong> Halaman ini dapat dilihat untuk pengecekan, tetapi <strong>belum bisa dicetak (Cetak / Ctrl+P dinonaktifkan)</strong>. Klik <strong>Selesai Order</strong> di halaman Pengiriman untuk membuka akses cetak.
        </div>
    </div>

    {{-- Pesan pengganti jika dipaksa print via menu browser --}}
    <div class="draft-print-blocked" aria-hidden="true">
        <div style="text-align:center; padding: 60px 24px; font-family: sans-serif; color: #111;">
            <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 8px;">Tidak Dapat Mencetak</h2>
            <p style="font-size: 14px; color: #444;">
                Buku Order <strong>{{ $orderBook->market?->name }}</strong> ({{ $orderBook->book_date?->format('d M Y') }}) masih berstatus <strong>Draft</strong>.<br>
                Silakan tandai <strong>Selesai Order</strong> terlebih dahulu sebelum mencetak.
            </p>
        </div>
    </div>

    <style>
        .draft-print-blocked {
            display: none;
        }
        @media print {
            body * {
                visibility: hidden !important;
            }
            .draft-print-blocked,
            .draft-print-blocked * {
                visibility: visible !important;
                display: block !important;
            }
            .draft-print-blocked {
                position: fixed !important;
                inset: 0 !important;
                background: #fff !important;
                z-index: 999999 !important;
            }
        }
    </style>

    <script>
        (function () {
            if (window.__draftPrintGuardInstalled) return;
            window.__draftPrintGuardInstalled = true;

            const blockMsg = 'Buku Order masih berstatus Draft — klik "Selesai Order" terlebih dahulu untuk mencetak.';

            const notifyBlocked = () => {
                if (window.Flux && typeof window.Flux.toast === 'function') {
                    window.Flux.toast({ heading: 'Tidak Bisa Dicetak', text: blockMsg, variant: 'warning' });
                } else {
                    alert(blockMsg);
                }
            };

            const onKeyDown = (e) => {
                if (!document.querySelector('.draft-print-blocked')) return;
                if ((e.ctrlKey || e.metaKey) && e.key && e.key.toLowerCase() === 'p') {
                    e.preventDefault();
                    e.stopPropagation();
                    notifyBlocked();
                }
            };

            document.addEventListener('keydown', onKeyDown, true);

            const origPrint = window.print.bind(window);
            window.print = function () {
                if (document.querySelector('.draft-print-blocked')) {
                    notifyBlocked();
                    return;
                }
                origPrint();
            };
        })();
    </script>
@endif
