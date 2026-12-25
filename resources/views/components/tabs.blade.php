{{-- x-tabs: Segmented Control with sliding pill indicator --}}
@props(['active' => null, 'full' => false])

@once
    <style>
        .x-tabs-track {
            position: relative;
            display: inline-flex;
            align-items: center;
            padding: 3px;
            border-radius: 100px;
            background: rgba(0, 0, 0, 0.07);
            border: 1px solid rgba(0, 0, 0, 0.09);
        }

        .x-tabs-track.x-tabs-full {
            display: flex;
            width: 100%;
        }

        .x-tabs-track.x-tabs-full .x-tabs-btn {
            flex: 1 1 0%;
            text-align: center;
        }

        @media (min-width: 640px) {
            .x-tabs-track.x-tabs-full {
                display: inline-flex;
                width: auto;
            }

            .x-tabs-track.x-tabs-full .x-tabs-btn {
                flex: 0 0 auto;
            }
        }

        .dark .x-tabs-track {
            background: rgba(255, 255, 255, 0.07);
            border-color: rgba(255, 255, 255, 0.09);
        }

        .x-tabs-pill {
            position: absolute;
            top: 3px;
            bottom: 3px;
            left: 0;
            border-radius: 100px;
            pointer-events: none;
            z-index: 0;
            will-change: transform, width;
            transition: transform 0.42s cubic-bezier(0.2, 0.8, 0.2, 1),
                width 0.42s cubic-bezier(0.2, 0.8, 0.2, 1),
                opacity 0.2s cubic-bezier(0.2, 0.8, 0.2, 1);
            background: rgba(255, 255, 255, 0.95);
            box-shadow: inset 0 1.5px 0 0 rgba(255, 255, 255, 1),
                inset 0 -1px 0 0 rgba(0, 0, 0, 0.04),
                0 2px 6px rgba(0, 0, 0, 0.14),
                0 1px 2px rgba(0, 0, 0, 0.09);
        }

        .x-tabs-pill::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 100px;
            border: 1px solid rgba(255, 255, 255, 0.5);
            pointer-events: none;
        }

        .dark .x-tabs-pill {
            background: rgba(80, 80, 90, 0.85);
            box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.12),
                inset 0 -1px 0 0 rgba(0, 0, 0, 0.2),
                0 2px 8px rgba(0, 0, 0, 0.4);
        }

        .dark .x-tabs-pill::after {
            border-color: rgba(255, 255, 255, 0.12);
        }

        .x-tabs-btn {
            position: relative;
            z-index: 1;
            padding: 5px 16px;
            border-radius: 100px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            user-select: none;
            background: none;
            border: none;
            outline: none;
            white-space: nowrap;
            transition: color 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
            color: #52525b; /* zinc-600 */
        }
        
        .x-tabs-btn.x-tabs-btn--active {
            color: #09090b; /* zinc-950 */
        }

        .dark .x-tabs-btn {
            color: #a1a1aa; /* zinc-400 */
        }
        
        .dark .x-tabs-btn.x-tabs-btn--active {
            color: #ffffff;
        }
    </style>
@endonce

<div class="x-tabs-track {{ $full ? 'x-tabs-full' : '' }}" data-xtabs-active="{{ $active }}" {{ $attributes }} x-data="{
    active: @js((string) $active),
    pill: null,
    init() {
        this.pill = this.$refs.pill;

        // Sync when Livewire re-renders and changes data-xtabs-active
        const mo = new MutationObserver(() => {
            const next = this.$el.dataset.xtabsActive;
            if (next && next !== this.active) {
                this.active = next;
            }
        });
        mo.observe(this.$el, { attributes: true, attributeFilter: ['data-xtabs-active'] });

        // Selalu sinkron (class + pill) setiap `active` berubah
        this.$watch('active', () => this.sync());

        this.$nextTick(() => {
            this.sync();
            this.snapTo(this.active, true);
        });
        // Hitung ulang posisi pill setelah font/layout siap & saat ukuran berubah
        requestAnimationFrame(() => this.snapTo(this.active, true));
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => this.snapTo(this.active, true));
        const ro = new ResizeObserver(() => this.snapTo(this.active, true));
        ro.observe(this.$el);

        // Bersihkan observer saat elemen di-unmount (penting untuk wire:navigate!)
        this.$cleanup = () => {
            mo.disconnect();
            ro.disconnect();
        };
    },
    sync() {
        this.$el.querySelectorAll('[data-tab]').forEach(b => {
            const shouldActive = b.dataset.tab === this.active;
            if (b.classList.contains('x-tabs-btn--active') !== shouldActive) {
                b.classList.toggle('x-tabs-btn--active', shouldActive);
            }
        });
        this.snapTo(this.active, false);
    },
    snapTo(val, instant) {
        const btn = this.$el.querySelector('[data-tab=' + JSON.stringify(val) + ']');
        if (!btn || !this.pill) return;
        if (instant) {
            this.pill.style.transition = 'none';
            this.place(btn);
            this.pill.style.opacity = '1';
            requestAnimationFrame(() => requestAnimationFrame(() => this.pill.style.transition = ''));
        } else {
            this.place(btn);
            this.pill.style.opacity = '1';
        }
    },
    place(el) {
        this.pill.style.transform = 'translateX(' + el.offsetLeft + 'px)';
        this.pill.style.width = el.offsetWidth + 'px';
    },
    select(val, el) {
        this.active = val;
        this.sync();
        this.$dispatch('tab-change', val);
    }
}">
    <div class="x-tabs-pill" x-ref="pill" wire:ignore></div>
    {{ $slot }}
</div>
