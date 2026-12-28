/**
 * Pure Alpine.js + Spring Physics engine for the iOS 26 Mobile Bottom Nav.
 * Zero React, zero Framer Motion, zero WebGL2 — < 4 KB total.
 */

function stepSpring(state, target, stiffness, damping, dt) {
    const force = (target - state.value) * stiffness;
    const accel = force - state.velocity * damping;
    state.velocity += accel * dt;
    state.value += state.velocity * dt;
    return Math.abs(target - state.value) < 0.04 && Math.abs(state.velocity) < 0.08;
}

function buildLiquidLensMapUri(w, h) {
    const pad = Math.max(4, Math.round(Math.min(w, h) * 0.08));
    const innerW = Math.max(10, w - pad * 2);
    const innerH = Math.max(10, h - pad * 2);
    const rx = Math.round(innerH / 2);
    const innerBlur = Math.max(3, Math.round(Math.min(w, h) * 0.08));

    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}"><defs><linearGradient id="Y" x1="0" x2="0" y1="4%" y2="96%"><stop offset="0%" stop-color="#0F0"/><stop offset="100%" stop-color="#000"/></linearGradient><linearGradient id="X" x1="3%" x2="97%" y1="0" y2="0"><stop offset="0%" stop-color="#F00"/><stop offset="100%" stop-color="#000"/></linearGradient></defs><rect width="${w}" height="${h}" fill="#808080"/><g filter="blur(1.5px)"><rect width="${w}" height="${h}" fill="#000080"/><rect width="${w}" height="${h}" fill="url(#Y)" style="mix-blend-mode:screen"/><rect width="${w}" height="${h}" fill="url(#X)" style="mix-blend-mode:screen"/><rect x="${pad}" y="${pad}" width="${innerW}" height="${innerH}" rx="${rx}" ry="${rx}" fill="#808080" filter="blur(${innerBlur}px)"/></g></svg>`;

    return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`;
}

window.mobileLiquidNav = function (initialActive, items) {
    return {
        active: initialActive || 'dashboard',
        items: items || [],
        openMenu: null,
        pressed: false,
        dragIndex: null,
        lensW: 84,
        lensH: 54,
        lensMapUri: buildLiquidLensMapUri(84, 54),

        // Spring states
        _raf: null,
        _lastTs: 0,
        _lens: { value: 0, velocity: 0, target: 0 },
        _nudge: { value: 0, velocity: 0, target: 0 },
        _jelly: { value: 0, velocity: 0, target: 0 },
        _drag: { armed: false, moved: false, startX: 0, tabWidth: 78, lastX: 0, lastT: 0 },

        get count() {
            return Math.max(1, this.items.length);
        },

        get displayIndex() {
            const target = this.openMenu ?? this.active;
            const idx = this.items.findIndex((i) => i.value === target);
            return idx >= 0 ? idx : 0;
        },

        get litIndex() {
            return this.dragIndex !== null ? this.dragIndex : this.displayIndex;
        },

        getTabWidth() {
            const track = this.$refs.track;
            if (!track) return 78;
            return Math.max(60, (track.clientWidth - 8) / this.count);
        },

        updateLensDimensions() {
            const w = Math.round(this.getTabWidth());
            if (w !== this.lensW) {
                this.lensW = w;
                this.lensMapUri = buildLiquidLensMapUri(w, this.lensH);
            }
        },

        init() {
            this.$nextTick(() => {
                this.updateLensDimensions();
                const startX = this.displayIndex * this.getTabWidth();
                this._lens.value = startX;
                this._lens.target = startX;
                this.applyTransforms();
            });

            this._onNavigated = () => {
                const stateEl = document.getElementById('mobile-nav-state');
                if (stateEl?.dataset.active) {
                    this.active = stateEl.dataset.active;
                }
                this.openMenu = null;
                this.$nextTick(() => {
                    this.updateLensDimensions();
                    this._lens.target = this.displayIndex * this.getTabWidth();
                    this.startLoop();
                });
            };

            this._onResize = () => {
                if (this.dragIndex !== null) return;
                this.updateLensDimensions();
                const x = this.displayIndex * this.getTabWidth();
                this._lens.value = x;
                this._lens.target = x;
                this._lens.velocity = 0;
                this.applyTransforms();
            };

            this._onKeydown = (e) => {
                if (e.key === 'Escape' && this.openMenu) {
                    this.openMenu = null;
                }
            };

            document.addEventListener('livewire:navigated', this._onNavigated);
            window.addEventListener('resize', this._onResize);
            window.addEventListener('keydown', this._onKeydown);
        },

        destroy() {
            if (this._raf) cancelAnimationFrame(this._raf);
            document.removeEventListener('livewire:navigated', this._onNavigated);
            window.removeEventListener('resize', this._onResize);
            window.removeEventListener('keydown', this._onKeydown);
        },

        applyTransforms() {
            if (this.$refs.track) {
                this.$refs.track.style.transform = `translate3d(${this._nudge.value.toFixed(2)}px, ${this.pressed ? -1 : 0}px, 0) scale(${this.pressed ? 1.035 : 1})`;
            }
            if (this.$refs.lensWrap) {
                this.$refs.lensWrap.style.transform = `translate3d(${this._lens.value.toFixed(2)}px, 0, 0)`;
            }
            if (this.$refs.lensJelly) {
                const s = this._jelly.value;
                const sx = 1 + s;
                const sy = 1 - s * 0.4;
                this.$refs.lensJelly.style.transform = `scale3d(${sx.toFixed(4)}, ${sy.toFixed(4)}, 1)`;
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
                    if (!stepSpring(this._lens, this._lens.target, 300, 20, dt)) done = false;
                    // Liquid droplet stretch during tap-glide based on spring velocity
                    this._jelly.target = Math.min(0.24, (Math.abs(this._lens.velocity) / 850) * 0.24);
                }
                if (!stepSpring(this._nudge, this._nudge.target, 340, 19, dt)) done = false;
                if (!stepSpring(this._jelly, this._jelly.target, 280, 18, dt)) done = false;

                this.applyTransforms();

                if (!done || this._drag.moved) {
                    this._raf = requestAnimationFrame(tick);
                } else {
                    this._raf = null;
                }
            };
            this._raf = requestAnimationFrame(tick);
        },

        activateTab(item) {
            if (!item) return;
            if (item.value === 'database') {
                this.openMenu = this.openMenu === 'database' ? null : 'database';
                this.$nextTick(() => {
                    this._lens.target = this.displayIndex * this.getTabWidth();
                    this.startLoop();
                });
                return;
            }
            if (item.value === 'more') {
                this.openMenu = this.openMenu === 'more' ? null : 'more';
                this.$nextTick(() => {
                    this._lens.target = this.displayIndex * this.getTabWidth();
                    this.startLoop();
                });
                return;
            }

            this.openMenu = null;
            this.active = item.value;
            this._lens.target = this.displayIndex * this.getTabWidth();
            this.startLoop();

            if (item.href && item.href !== window.location.href) {
                if (window.Livewire?.navigate) {
                    window.Livewire.navigate(item.href);
                } else {
                    window.location.href = item.href;
                }
            }
        },

        onPointerDown(e) {
            if (e.pointerType === 'mouse' && e.button !== 0) return;
            const track = this.$refs.track;
            if (!track) return;
            this.updateLensDimensions();
            const w = this.getTabWidth();
            this._drag = {
                armed: true,
                moved: false,
                startX: e.clientX,
                tabWidth: w,
                lastX: this._lens.value,
                lastT: performance.now(),
            };
            this.pressed = true;
            this.applyTransforms();
            try {
                track.setPointerCapture(e.pointerId);
            } catch {}
        },

        onPointerMove(e) {
            const st = this._drag;
            if (!st.armed) return;
            const track = this.$refs.track;
            if (!track) return;

            if (!st.moved && Math.abs(e.clientX - st.startX) > 6) {
                st.moved = true;
                this.startLoop();
            }

            if (st.moved) {
                const rect = track.getBoundingClientRect();
                const max = (this.count - 1) * st.tabWidth;
                const rawX = e.clientX - rect.left - 4 - st.tabWidth / 2;

                let pos = rawX;
                let nudge = 0;
                if (rawX < 0) {
                    pos = Math.tanh(rawX / 40) * 5;
                    nudge = Math.tanh(rawX / 70) * 4;
                } else if (rawX > max) {
                    const excess = rawX - max;
                    pos = max + Math.tanh(excess / 40) * 5;
                    nudge = Math.tanh(excess / 70) * 4;
                }

                const now = performance.now();
                const dt = Math.max(0.008, (now - st.lastT) / 1000);
                const vel = Math.abs((pos - st.lastX) / dt);
                st.lastX = pos;
                st.lastT = now;

                this._lens.value = pos;
                this._lens.target = pos;
                this._nudge.target = nudge;
                this._jelly.target = Math.min(0.24, (vel / 950) * 0.24);

                const clamped = Math.max(0, Math.min(max, rawX));
                this.dragIndex = Math.max(0, Math.min(this.count - 1, Math.round(clamped / st.tabWidth)));
            }
        },

        finishPointer(e, cancelled = false) {
            const st = this._drag;
            if (!st.armed) return;
            const wasMoved = st.moved;
            st.armed = false;
            st.moved = false;
            this.pressed = false;
            this._nudge.target = 0;
            this._jelly.target = 0;

            const track = this.$refs.track;
            if (track) {
                try {
                    track.releasePointerCapture(e.pointerId);
                } catch {}
            }

            if (cancelled) {
                this.dragIndex = null;
                this._lens.target = this.displayIndex * st.tabWidth;
                this.startLoop();
                return;
            }

            if (wasMoved && this.dragIndex !== null) {
                const targetItem = this.items[this.dragIndex];
                const targetIdx = this.dragIndex;
                this.dragIndex = null;
                this._lens.target = targetIdx * st.tabWidth;
                this.startLoop();
                this.activateTab(targetItem);
                return;
            }

            this.dragIndex = null;
            if (track) {
                const rect = track.getBoundingClientRect();
                const idx = Math.max(0, Math.min(this.count - 1, Math.floor((e.clientX - rect.left - 4) / st.tabWidth)));
                this.activateTab(this.items[idx]);
            }
            this.startLoop();
        },
    };
};
