{{-- x-tabs: Segmented Control with Spring Physics, Drag-to-Switch & Clear Liquid Glass --}}
@props(['active' => null, 'full' => false])

@once
    <style>
        .x-tabs-track {
            position: relative;
            display: inline-flex;
            align-items: center;
            padding: 3px;
            margin: 4px 0;
            border-radius: 100px;
            background: rgba(0, 0, 0, 0.07);
            border: 1px solid rgba(0, 0, 0, 0.09);
            touch-action: none;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
            will-change: transform;
            transition: transform 180ms cubic-bezier(0.34, 1.45, 0.64, 1);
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

        .x-tabs-pill-wrap {
            position: absolute;
            top: 3px;
            bottom: 3px;
            left: 0;
            pointer-events: none;
            z-index: 0;
            will-change: transform, width;
        }

        .x-tabs-pill-wrap.is-pressed {
            z-index: 2;
        }

        .x-tabs-pill-jelly {
            width: 100%;
            height: 100%;
            will-change: transform;
        }

        .x-tabs-pill {
            width: 100%;
            height: 100%;
            border-radius: 100px;
            will-change: transform;
            transition: transform 200ms cubic-bezier(0.34, 1.45, 0.64, 1);
            background: rgba(255, 255, 255, 0.95);
            box-shadow:
                inset 0 1.5px 0 0 rgba(255, 255, 255, 1),
                inset 0 -1px 0 0 rgba(0, 0, 0, 0.04),
                0 2px 6px rgba(0, 0, 0, 0.14),
                0 1px 2px rgba(0, 0, 0, 0.09);
        }

        .dark .x-tabs-pill {
            background: rgba(80, 80, 90, 0.85);
            box-shadow:
                inset 0 1px 0 0 rgba(255, 255, 255, 0.12),
                inset 0 -1px 0 0 rgba(0, 0, 0, 0.2),
                0 2px 8px rgba(0, 0, 0, 0.4);
        }

        .x-tabs-pill-wrap.is-pressed .x-tabs-pill {
            transform: scale(1.04, 1.12);
            background: rgba(255, 255, 255, 0);
            backdrop-filter: url(#lg-tabs-filter) saturate(1.5) brightness(1.1);
            -webkit-backdrop-filter: saturate(1.8) brightness(1.15) contrast(1.05);
            box-shadow:
                inset 0 0 0 1px rgba(255, 255, 255, 0.2),
                inset 1.5px 1.5px 0 rgba(255, 255, 255, 0.55),
                inset 0 0 10px rgba(255, 255, 255, 0.2),
                0 6px 18px rgba(0, 0, 0, 0.18);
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
            color: #52525b;
        }

        .x-tabs-btn.x-tabs-btn--active {
            color: #09090b;
        }

        .dark .x-tabs-btn {
            color: #a1a1aa;
        }

        .dark .x-tabs-btn.x-tabs-btn--active {
            color: #ffffff;
        }
    </style>

    {{-- Clear Optical Liquid Glass SVG Filter for x-tabs pill --}}
    <svg width="0" height="0" style="position: absolute" aria-hidden="true">
        <filter id="lg-tabs-filter" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
            <feImage x="0" y="0" width="110" height="32" href="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22110%22%20height%3D%2232%22%20viewBox%3D%220%200%20110%2032%22%3E%3Cdefs%3E%3ClinearGradient%20id%3D%22Y%22%20x1%3D%220%22%20x2%3D%220%22%20y1%3D%224%25%22%20y2%3D%2296%25%22%3E%3Cstop%20offset%3D%220%25%22%20stop-color%3D%22%230F0%22%2F%3E%3Cstop%20offset%3D%22100%25%22%20stop-color%3D%22%23000%22%2F%3E%3C%2FlinearGradient%3E%3ClinearGradient%20id%3D%22X%22%20x1%3D%223%25%22%20x2%3D%2297%25%22%20y1%3D%220%22%20y2%3D%220%22%3E%3Cstop%20offset%3D%220%25%22%20stop-color%3D%22%23F00%22%2F%3E%3Cstop%20offset%3D%22100%25%22%20stop-color%3D%22%23000%22%2F%3E%3C%2FlinearGradient%3E%3C%2Fdefs%3E%3Crect%20width%3D%22110%22%20height%3D%2232%22%20fill%3D%22%23808080%22%2F%3E%3Cg%20filter%3D%22blur(1px)%22%3E%3Crect%20width%3D%22110%22%20height%3D%2232%22%20fill%3D%22%23000080%22%2F%3E%3Crect%20width%3D%22110%22%20height%3D%2232%22%20fill%3D%22url(%23Y)%22%20style%3D%22mix-blend-mode%3Ascreen%22%2F%3E%3Crect%20width%3D%22110%22%20height%3D%2232%22%20fill%3D%22url(%23X)%22%20style%3D%22mix-blend-mode%3Ascreen%22%2F%3E%3Crect%20x%3D%224%22%20y%3D%224%22%20width%3D%22102%22%20height%3D%2224%22%20rx%3D%2212%22%20ry%3D%2212%22%20fill%3D%22%23808080%22%20filter%3D%22blur(3px)%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E" result="displacementMap" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="10" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedR" values="1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="9" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedG" values="0 0 0 0 0  0 1 0 0 0  0 0 0 0 0  0 0 0 1 0" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="8" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedB" values="0 0 0 0 0  0 0 0 0 0  0 0 1 0 0  0 0 0 1 0" />
            <feBlend in="displacedR" in2="displacedG" mode="screen" result="rg" />
            <feBlend in="rg" in2="displacedB" mode="screen" />
        </filter>
    </svg>
@endonce

<div class="x-tabs-track {{ $full ? 'x-tabs-full' : '' }}" data-xtabs-active="{{ $active }}" {{ $attributes }}
    @pointerdown="onPointerDown($event)"
    @pointermove="onPointerMove($event)"
    @pointerup="finishPointer($event, false)"
    @pointercancel="finishPointer($event, true)"
    x-data="{
        active: @js((string) $active),
        pressed: false,
        _raf: null,
        _lastTs: 0,
        _px: { value: 0, velocity: 0, target: 0 },
        _pw: { value: 0, velocity: 0, target: 0 },
        _nudge: { value: 0, velocity: 0, target: 0 },
        _jelly: { value: 0, velocity: 0, target: 0 },
        _drag: { armed: false, moved: false, startX: 0, grabOffset: 0, lastX: 0, lastT: 0, hoverBtn: null },

        stepSpring(st, target, k, d, dt) {
            const force = (target - st.value) * k;
            const accel = force - st.velocity * d;
            st.velocity += accel * dt;
            st.value += st.velocity * dt;
            return Math.abs(target - st.value) < 0.05 && Math.abs(st.velocity) < 0.08;
        },

        applyTransforms() {
            const isFull = this.$el.classList.contains('x-tabs-full');
            const s = (this.pressed && !isFull) ? 1.015 : 1;
            this.$el.style.transform = `translate3d(${this._nudge.value.toFixed(2)}px, 0, 0) scale(${s})`;
            if (this.$refs.pillWrap) {
                this.$refs.pillWrap.style.transform = `translate3d(${this._px.value.toFixed(2)}px, 0, 0)`;
                this.$refs.pillWrap.style.width = `${Math.max(20, this._pw.value).toFixed(2)}px`;
            }
            if (this.$refs.pillJelly) {
                const s = this._jelly.value;
                this.$refs.pillJelly.style.transform = `scale3d(${(1 + s).toFixed(4)}, ${(1 - s * 0.4).toFixed(4)}, 1)`;
            }
        },

        startLoop() {
            if (this._raf) return;
            this._lastTs = performance.now();
            const tick = (now) => {
                const dt = Math.min(0.032, Math.max(0.004, (now - this._lastTs) / 1000));
                this._lastTs = now;
                let done = true;
                if (!this._drag.moved) {
                    if (!this.stepSpring(this._px, this._px.target, 360, 27, dt)) done = false;
                }
                if (!this.stepSpring(this._pw, this._pw.target, 360, 27, dt)) done = false;
                if (!this.stepSpring(this._nudge, this._nudge.target, 420, 23, dt)) done = false;
                if (!this.stepSpring(this._jelly, this._jelly.target, 320, 24, dt)) done = false;
                this.applyTransforms();
                if (!done || this._drag.moved) {
                    this._raf = requestAnimationFrame(tick);
                } else {
                    this._raf = null;
                }
            };
            this._raf = requestAnimationFrame(tick);
        },

        init() {
            const mo = new MutationObserver(() => {
                const next = this.$el.dataset.xtabsActive;
                if (next && next !== this.active) {
                    this.active = next;
                }
            });
            mo.observe(this.$el, { attributes: true, attributeFilter: ['data-xtabs-active'] });

            this.$watch('active', () => this.sync());

            this.$nextTick(() => {
                this.sync(true);
            });
            requestAnimationFrame(() => this.snapTo(this.active, true));
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => this.snapTo(this.active, true));
            }
            const ro = new ResizeObserver(() => {
                if (!this._drag.moved) this.snapTo(this.active, true);
            });
            ro.observe(this.$el);

            this.$cleanup = () => {
                if (this._raf) cancelAnimationFrame(this._raf);
                mo.disconnect();
                ro.disconnect();
            };
        },

        sync(instant = false) {
            const litTab = this._drag.hoverBtn ? this._drag.hoverBtn.dataset.tab : this.active;
            this.$el.querySelectorAll('[data-tab]').forEach(b => {
                const shouldActive = b.dataset.tab === litTab;
                if (b.classList.contains('x-tabs-btn--active') !== shouldActive) {
                    b.classList.toggle('x-tabs-btn--active', shouldActive);
                }
            });
            if (!this._drag.moved) {
                this.snapTo(this.active, instant);
            }
        },

        snapTo(val, instant) {
            const btn = this.$el.querySelector('[data-tab=' + JSON.stringify(val) + ']');
            if (!btn || !this.$refs.pillWrap) return;
            this._px.target = btn.offsetLeft;
            this._pw.target = btn.offsetWidth;
            if (instant) {
                this._px.value = btn.offsetLeft;
                this._px.velocity = 0;
                this._pw.value = btn.offsetWidth;
                this._pw.velocity = 0;
                this.applyTransforms();
            } else {
                this.startLoop();
            }
            this.$refs.pillWrap.style.opacity = '1';
        },

        select(val, el) {
            this.active = val;
            this.sync(false);
            this.$dispatch('tab-change', val);
        },

        onPointerDown(e) {
            if (e.pointerType === 'mouse' && e.button !== 0) return;
            const rect = this.$el.getBoundingClientRect();
            const currentPillLeft = this._px.value;
            const grabOffset = Math.max(0, Math.min(this._pw.value || 60, e.clientX - rect.left - currentPillLeft));
            this._drag = {
                armed: true,
                moved: false,
                startX: e.clientX,
                grabOffset: grabOffset,
                lastX: currentPillLeft,
                lastT: performance.now(),
                hoverBtn: null,
            };
            this.pressed = true;
            this.applyTransforms();
        },

        onPointerMove(e) {
            const st = this._drag;
            if (!st.armed) return;
            if (!st.moved && Math.abs(e.clientX - st.startX) > 6) {
                st.moved = true;
                this.startLoop();
                try { this.$el.setPointerCapture(e.pointerId); } catch {}
            }
            if (!st.moved) return;

            const btns = Array.from(this.$el.querySelectorAll('[data-tab]'));
            if (!btns.length) return;
            const first = btns[0];
            const last = btns[btns.length - 1];
            const minX = first.offsetLeft;
            const maxX = last.offsetLeft + last.offsetWidth - this._pw.value;
            const rect = this.$el.getBoundingClientRect();
            const rawX = e.clientX - rect.left - st.grabOffset;

            let pos = rawX;
            let nudge = 0;
            if (rawX < minX) {
                const ex = rawX - minX;
                pos = minX + Math.tanh(ex / 36) * 5;
                nudge = Math.tanh(ex / 60) * 4;
            } else if (rawX > maxX) {
                const ex = rawX - maxX;
                pos = maxX + Math.tanh(ex / 36) * 5;
                nudge = Math.tanh(ex / 60) * 4;
            }

            const now = performance.now();
            const dt = Math.max(0.008, (now - st.lastT) / 1000);
            const vel = Math.abs((pos - st.lastX) / dt);
            st.lastX = pos;
            st.lastT = now;

            this._px.value = pos;
            this._px.target = pos;
            this._nudge.target = nudge;
            this._jelly.target = Math.min(0.14, (vel / 1200) * 0.14);

            // Find closest tab center
            const pillCenter = Math.max(minX, Math.min(maxX, rawX)) + this._pw.value / 2;
            let closest = btns[0];
            let bestDist = Infinity;
            for (const b of btns) {
                const c = b.offsetLeft + b.offsetWidth / 2;
                const d = Math.abs(pillCenter - c);
                if (d < bestDist) {
                    bestDist = d;
                    closest = b;
                }
            }
            if (closest && st.hoverBtn !== closest) {
                st.hoverBtn = closest;
                this._pw.target = closest.offsetWidth;
                this.sync();
            }
        },

        finishPointer(e, cancelled = false) {
            const st = this._drag;
            if (!st.armed) return;
            const wasMoved = st.moved;
            const targetBtn = st.hoverBtn;
            st.armed = false;
            st.moved = false;
            st.hoverBtn = null;
            this.pressed = false;
            this._nudge.target = 0;
            this._jelly.target = 0;

            if (wasMoved) {
                try { this.$el.releasePointerCapture(e.pointerId); } catch {}
            }

            if (cancelled) {
                this.sync(false);
                this.startLoop();
                return;
            }

            if (wasMoved && targetBtn) {
                const nextVal = targetBtn.dataset.tab;
                if (nextVal && nextVal !== this.active) {
                    targetBtn.click();
                    if (this.active !== nextVal) {
                        this.select(nextVal, targetBtn);
                    }
                } else {
                    this.sync(false);
                }
                this.startLoop();
                return;
            }

            this.startLoop();
        }
    }">
    <div class="x-tabs-pill-wrap" :class="{ 'is-pressed': pressed }" x-ref="pillWrap" wire:ignore>
        <div class="x-tabs-pill-jelly" x-ref="pillJelly">
            <div class="x-tabs-pill"></div>
        </div>
    </div>
    {{ $slot }}
</div>
