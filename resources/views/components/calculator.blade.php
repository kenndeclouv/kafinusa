<div x-data="{
    showCalculator: localStorage.getItem('calc_show') === 'true',
    x: localStorage.getItem('calc_x') !== null ? parseInt(localStorage.getItem('calc_x')) : (window.innerWidth > 400 ? window.innerWidth - 360 : 20),
    y: localStorage.getItem('calc_y') !== null ? parseInt(localStorage.getItem('calc_y')) : 80,
    dragging: false,
    startX: 0,
    startY: 0,

    // Pure client-side calculator state (0ms, no server calls)
    mode: 'standard',
    display: '0',
    equation: '',
    prevValue: null,
    operator: null,
    waitingForOperand: false,
    fromUnit: 'l',
    toUnit: 'ml',
    showHistory: false,
    history: JSON.parse(localStorage.getItem('calc_history') || '[]'),

    unitDefs: {
        volume: {
            l:  { label: 'Liters', factor: 1 },
            ml: { label: 'Milliliters', factor: 0.001 },
            gal:{ label: 'Gallons (US)', factor: 3.78541 },
            pt: { label: 'Pints (US)', factor: 0.473176 },
            cup:{ label: 'Cups (US)', factor: 0.236588 },
        },
        length: {
            km: { label: 'Kilometers', factor: 1000 },
            m:  { label: 'Meters', factor: 1 },
            cm: { label: 'Centimeters', factor: 0.01 },
            mm: { label: 'Millimeters', factor: 0.001 },
            mi: { label: 'Miles', factor: 1609.34 },
            yd: { label: 'Yards', factor: 0.9144 },
            ft: { label: 'Feet', factor: 0.3048 },
            in: { label: 'Inches', factor: 0.0254 },
        },
        mass: {
            t:  { label: 'Metric tonnes', factor: 1000 },
            kg: { label: 'Kilograms', factor: 1 },
            g:  { label: 'Grams', factor: 0.001 },
            mg: { label: 'Milligrams', factor: 0.000001 },
            lb: { label: 'Pounds', factor: 0.453592 },
            oz: { label: 'Ounces', factor: 0.0283495 },
        },
    },

    init() {
        this.$watch('showCalculator', val => localStorage.setItem('calc_show', val));
        this.$watch('x', val => localStorage.setItem('calc_x', val));
        this.$watch('y', val => localStorage.setItem('calc_y', val));
        this.$watch('history', val => localStorage.setItem('calc_history', JSON.stringify(val)));
    },

    pushHistory(expr, result) {
        if (!expr || result === 'Error') return;
        this.history.unshift({ expr, result, ts: Date.now() });
        if (this.history.length > 30) this.history = this.history.slice(0, 30);
    },

    clearHistory() {
        this.history = [];
    },

    useHistory(item) {
        this.display = String(item.result);
        this.equation = '';
        this.waitingForOperand = true;
        this.showHistory = false;
    },

    get modeTitle() {
        return this.mode === 'mass' ? 'Weight and mass' : (this.mode.charAt(0).toUpperCase() + this.mode.slice(1));
    },

    get availableUnits() {
        return this.unitDefs[this.mode] || {};
    },

    get convertedValue() {
        const defs = this.unitDefs[this.mode];
        if (!defs || !defs[this.fromUnit] || !defs[this.toUnit]) return '0';
        const val = parseFloat(this.display) || 0;
        const base = val * defs[this.fromUnit].factor;
        const result = base / defs[this.toUnit].factor;
        if (!isFinite(result)) return 'Error';
        return String(parseFloat(result.toPrecision(10)));
    },

    formatNum(n) {
        if (!isFinite(n)) return 'Error';
        return String(parseFloat(n.toPrecision(12)));
    },

    setMode(newMode) {
        this.mode = newMode;
        this.clear();
        if (newMode === 'volume') { this.fromUnit = 'l'; this.toUnit = 'ml'; }
        if (newMode === 'length') { this.fromUnit = 'm'; this.toUnit = 'cm'; }
        if (newMode === 'mass')   { this.fromUnit = 'kg'; this.toUnit = 'g'; }
    },

    input(char) {
        if (this.display === 'Error') { this.display = '0'; }
        if (this.waitingForOperand) {
            this.display = char === '.' ? '0.' : char;
            this.waitingForOperand = false;
            return;
        }
        if (char === '.') {
            if (!this.display.includes('.')) this.display += '.';
            return;
        }
        this.display = this.display === '0' ? char : this.display + char;
    },

    operate(op) {
        const current = parseFloat(this.display) || 0;
        const sym = { '+': '+', '-': '−', '*': '×', '/': '÷' }[op] || op;
        if (this.prevValue !== null && this.operator && !this.waitingForOperand) {
            const res = this.compute(this.prevValue, current, this.operator);
            this.display = this.formatNum(res);
            this.prevValue = isFinite(res) ? res : null;
        } else {
            this.prevValue = current;
        }
        this.operator = op;
        this.waitingForOperand = true;
        this.equation = this.prevValue !== null ? `${this.formatNum(this.prevValue)} ${sym}` : '';
    },

    compute(a, b, op) {
        if (op === '+') return a + b;
        if (op === '-') return a - b;
        if (op === '*') return a * b;
        if (op === '/') return b === 0 ? NaN : a / b;
        return b;
    },

    calculate() {
        if (this.operator === null || this.prevValue === null) return;
        const current = parseFloat(this.display) || 0;
        const sym = { '+': '+', '-': '−', '*': '×', '/': '÷' }[this.operator] || this.operator;
        const res = this.compute(this.prevValue, current, this.operator);
        this.equation = `${this.formatNum(this.prevValue)} ${sym} ${this.formatNum(current)} =`;
        this.display = this.formatNum(res);
        this.pushHistory(this.equation, this.display);
        this.prevValue = null;
        this.operator = null;
        this.waitingForOperand = true;
    },

    clear() {
        this.display = '0';
        this.equation = '';
        this.prevValue = null;
        this.operator = null;
        this.waitingForOperand = false;
    },

    clearEntry() {
        this.display = '0';
    },

    backspace() {
        if (this.waitingForOperand || this.display === 'Error') {
            this.display = '0';
            return;
        }
        this.display = this.display.length > 1 ? this.display.slice(0, -1) : '0';
        if (this.display === '-') this.display = '0';
    },

    negate() {
        if (this.display === '0' || this.display === 'Error') return;
        this.display = this.display.startsWith('-') ? this.display.slice(1) : '-' + this.display;
    },

    percent() {
        const val = parseFloat(this.display) || 0;
        this.display = this.formatNum(val / 100);
    },

    inverse() {
        const val = parseFloat(this.display) || 0;
        this.display = val === 0 ? 'Error' : this.formatNum(1 / val);
        this.waitingForOperand = true;
    },

    square() {
        const val = parseFloat(this.display) || 0;
        this.display = this.formatNum(val * val);
        this.waitingForOperand = true;
    },

    sqrt() {
        const val = parseFloat(this.display) || 0;
        this.display = val < 0 ? 'Error' : this.formatNum(Math.sqrt(val));
        this.waitingForOperand = true;
    },
}" @modal-show.window="if($event.detail.name === 'calculator') showCalculator = true"
    @modal-close.window="if($event.detail.name === 'calculator') showCalculator = false">
    <!-- Draggable Floating Window -->
    <div x-show="showCalculator"
        class="fixed z-[9999] w-[320px] rounded-2xl overflow-hidden bg-zinc-100/95 dark:bg-[#202020]/90 backdrop-blur-xl shadow-2xl border border-zinc-200/50 dark:border-zinc-700/50"
        :style="`left: ${x}px; top: ${y}px;`" style="display: none;"
        x-transition:enter="transition ease-[cubic-bezier(0.2,0.8,0.2,1)] duration-[350ms]"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-[cubic-bezier(0.2,0.8,0.2,1)] duration-[220ms]"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2">
        <div class="flex flex-col text-zinc-900 dark:text-white font-sans select-none"
            @keydown.window="
                if (showCalculator && !$event.ctrlKey && !$event.metaKey) {
                    const key = $event.key;
                    if (/^[0-9\.]$/.test(key)) { input(key); }
                    if (key === '+') { operate('+'); }
                    if (key === '-') { operate('-'); }
                    if (key === '*') { operate('*'); }
                    if (key === '/') { operate('/'); }
                    if (key === 'Enter' || key === '=') { $event.preventDefault(); calculate(); }
                    if (key === 'Escape') { clear(); }
                    if (key === 'Backspace') { backspace(); }
                }
            ">
            <!-- Header (Drag Handle) -->
            <div class="flex items-center justify-between px-3 py-2 text-sm bg-transparent cursor-move"
                @mousedown="dragging = true; startX = $event.clientX - x; startY = $event.clientY - y;"
                @mousemove.window="if (dragging) { x = $event.clientX - startX; y = $event.clientY - startY; }"
                @mouseup.window="dragging = false"
                @touchstart="dragging = true; startX = $event.touches[0].clientX - x; startY = $event.touches[0].clientY - y;"
                @touchmove.window="if (dragging) { x = $event.touches[0].clientX - startX; y = $event.touches[0].clientY - startY; }"
                @touchend.window="dragging = false">
                <div class="flex items-center gap-2 text-zinc-500 dark:text-zinc-300 pointer-events-none">
                    <flux:icon.calculator class="w-4 h-4" />
                    <span class="font-medium text-xs">Calculator</span>
                </div>
                <div class="flex gap-1">
                    <button type="button" @click="showHistory = !showHistory" title="Riwayat"
                        class="text-zinc-500 dark:text-zinc-400 hover:bg-black/10 dark:hover:bg-white/10 p-1 rounded-sm transition-colors"
                        :class="showHistory ? 'bg-black/10 dark:bg-white/10 text-accent' : ''">
                        <flux:icon.clock class="w-4 h-4" />
                    </button>
                    <button type="button" @click="showCalculator = false"
                        class="text-zinc-500 dark:text-zinc-400 hover:bg-red-500 hover:text-white dark:hover:text-white p-1 rounded-sm transition-colors">
                        <flux:icon.x-mark class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <!-- History Panel (localStorage) -->
            <div x-show="showHistory" x-cloak class="px-3 pb-3 max-h-[340px] flex flex-col gap-2">
                <div class="flex items-center justify-between px-1">
                    <span class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider">Riwayat</span>
                    <button type="button" x-show="history.length > 0" @click="clearHistory()"
                        class="text-xs text-rose-500 hover:text-rose-400 font-medium cursor-pointer">
                        Hapus Semua
                    </button>
                </div>
                <div class="overflow-y-auto space-y-1 pr-0.5 max-h-[280px]">
                    <template x-if="history.length === 0">
                        <div class="py-10 text-center text-xs text-zinc-400">Belum ada riwayat perhitungan.</div>
                    </template>
                    <template x-for="item in history" :key="item.ts + item.expr">
                        <button type="button" @click="useHistory(item)"
                            class="w-full text-right px-3 py-2 rounded-lg hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate" x-text="item.expr"></div>
                            <div class="text-lg font-semibold text-zinc-900 dark:text-white font-mono" x-text="item.result"></div>
                        </button>
                    </template>
                </div>
            </div>

            <div x-show="!showHistory">

            <!-- Mode -->
            <div class="px-3 py-1 flex items-center justify-between">
                <div class="flex items-center gap-2 text-xl font-semibold">
                    <flux:dropdown>
                        <button type="button" class="p-2 hover:bg-black/5 dark:hover:bg-white/10 rounded-md transition-colors">
                            <flux:icon.bars-3 class="w-4 h-5 text-zinc-700 dark:text-white" />
                        </button>
                        <flux:menu class="w-56 bg-white dark:bg-[#2b2b2b] text-zinc-900 dark:text-white border-zinc-200 dark:border-zinc-700">
                            <flux:menu.item @click="setMode('standard')" class="hover:bg-zinc-100 dark:hover:bg-white/10">
                                <x-slot:icon>
                                    <flux:icon.calculator class="w-4 h-4 text-zinc-500 dark:text-white mr-2" />
                                </x-slot:icon>
                                Standard
                            </flux:menu.item>
                            <flux:menu.separator class="bg-zinc-200 dark:bg-zinc-700" />
                            <flux:menu.item @click="setMode('volume')" class="hover:bg-zinc-100 dark:hover:bg-white/10">
                                <x-slot:icon>
                                    <flux:icon.beaker class="w-4 h-4 text-zinc-500 dark:text-white mr-2" />
                                </x-slot:icon>
                                Volume
                            </flux:menu.item>
                            <flux:menu.item @click="setMode('length')" class="hover:bg-zinc-100 dark:hover:bg-white/10">
                                <x-slot:icon>
                                    <flux:icon.arrows-right-left class="w-4 h-4 text-zinc-500 dark:text-white mr-2" />
                                </x-slot:icon>
                                Length
                            </flux:menu.item>
                            <flux:menu.item @click="setMode('mass')" class="hover:bg-zinc-100 dark:hover:bg-white/10">
                                <x-slot:icon>
                                    <flux:icon.scale class="w-4 h-4 text-zinc-500 dark:text-white mr-2" />
                                </x-slot:icon>
                                Weight and mass
                            </flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                    <span x-text="modeTitle"></span>
                </div>
            </div>

            <!-- Standard Mode -->
            <template x-if="mode === 'standard'">
                <div>
                    <div class="px-4 pt-2 pb-4 flex flex-col items-end justify-end h-24">
                        <div class="text-zinc-500 dark:text-zinc-400 text-sm h-5 overflow-hidden font-medium" x-text="equation"></div>
                        <div class="text-5xl font-semibold tracking-tight truncate w-full text-right"
                            style="font-family: 'Segoe UI', system-ui, sans-serif;" x-text="display"></div>
                    </div>

                    <div class="p-1 pb-1">
                        <div class="grid grid-cols-4 gap-[2px]">
                            <button type="button" @click="percent()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-sm rounded-md transition-colors shadow-sm dark:shadow-none">%</button>
                            <button type="button" @click="clearEntry()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-sm rounded-md transition-colors shadow-sm dark:shadow-none">CE</button>
                            <button type="button" @click="clear()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-sm rounded-md transition-colors shadow-sm dark:shadow-none">C</button>
                            <button type="button" @click="backspace()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 rounded-md transition-colors flex items-center justify-center shadow-sm dark:shadow-none">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M12 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 12l6.414 6.414a2 2 0 001.414.586H19a2 2 0 002-2V7a2 2 0 00-2-2h-8.172a2 2 0 00-1.414.586L3 12z" />
                                </svg>
                            </button>

                            <button type="button" @click="inverse()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-sm rounded-md transition-colors flex items-center justify-center shadow-sm dark:shadow-none">
                                <span class="italic font-serif">1/x</span>
                            </button>
                            <button type="button" @click="square()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-sm rounded-md transition-colors flex items-center justify-center shadow-sm dark:shadow-none">
                                <span class="italic font-serif">x²</span>
                            </button>
                            <button type="button" @click="sqrt()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-sm rounded-md transition-colors flex items-center justify-center shadow-sm dark:shadow-none">
                                <span class="italic font-serif">²√x</span>
                            </button>
                            <button type="button" @click="operate('/')"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-xl rounded-md transition-colors font-light shadow-sm dark:shadow-none">÷</button>

                            <button type="button" @click="input('7')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">7</button>
                            <button type="button" @click="input('8')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">8</button>
                            <button type="button" @click="input('9')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">9</button>
                            <button type="button" @click="operate('*')"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-xl rounded-md transition-colors font-light shadow-sm dark:shadow-none">×</button>

                            <button type="button" @click="input('4')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">4</button>
                            <button type="button" @click="input('5')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">5</button>
                            <button type="button" @click="input('6')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">6</button>
                            <button type="button" @click="operate('-')"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-2xl rounded-md transition-colors font-light shadow-sm dark:shadow-none">−</button>

                            <button type="button" @click="input('1')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">1</button>
                            <button type="button" @click="input('2')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">2</button>
                            <button type="button" @click="input('3')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">3</button>
                            <button type="button" @click="operate('+')"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-3 text-xl rounded-md transition-colors font-light shadow-sm dark:shadow-none">+</button>

                            <button type="button" @click="negate()"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">+/-</button>
                            <button type="button" @click="input('0')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">0</button>
                            <button type="button" @click="input('.')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-3 text-lg rounded-md transition-colors shadow-sm dark:shadow-none">,</button>
                            <button type="button" @click="calculate()"
                                class="bg-accent hover:brightness-110 text-accent-foreground font-semibold py-3 text-2xl rounded-md transition-colors shadow-sm dark:shadow-none">=</button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Converter Mode (Volume / Length / Mass) -->
            <template x-if="mode !== 'standard'">
                <div>
                    <div class="px-4 pt-4 pb-2 flex flex-col h-[220px] justify-center gap-6">
                        <div class="flex flex-col gap-1">
                            <div class="text-4xl font-semibold tracking-tight truncate w-full"
                                style="font-family: 'Segoe UI', system-ui, sans-serif;" x-text="display"></div>
                            <select x-model="fromUnit"
                                class="bg-transparent text-sm font-medium text-zinc-900 dark:text-white border-none focus:ring-0 p-0 cursor-pointer outline-none">
                                <template x-for="(info, val) in availableUnits" :key="val">
                                    <option :value="val" class="bg-white dark:bg-zinc-800 text-zinc-900 dark:text-white" x-text="info.label"></option>
                                </template>
                            </select>
                        </div>
                        <div class="flex flex-col gap-1">
                            <div class="text-4xl font-semibold tracking-tight truncate w-full text-zinc-500 dark:text-zinc-400"
                                style="font-family: 'Segoe UI', system-ui, sans-serif;" x-text="convertedValue"></div>
                            <select x-model="toUnit"
                                class="bg-transparent text-sm font-medium text-zinc-900 dark:text-white border-none focus:ring-0 p-0 cursor-pointer outline-none">
                                <template x-for="(info, val) in availableUnits" :key="val">
                                    <option :value="val" class="bg-white dark:bg-zinc-800 text-zinc-900 dark:text-white" x-text="info.label"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div class="p-1 pb-1 mt-1">
                        <div class="grid grid-cols-3 gap-[2px]">
                            <button type="button" @click="clearEntry()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-4 text-sm rounded-md transition-colors col-span-1 shadow-sm dark:shadow-none">CE</button>
                            <button type="button" @click="backspace()"
                                class="bg-black/5 dark:bg-[#323232] hover:bg-black/10 dark:hover:bg-[#3b3b3b] py-4 rounded-md transition-colors flex items-center justify-center col-span-2 shadow-sm dark:shadow-none">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M12 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 12l6.414 6.414a2 2 0 001.414.586H19a2 2 0 002-2V7a2 2 0 00-2-2h-8.172a2 2 0 00-1.414.586L3 12z" />
                                </svg>
                            </button>

                            <button type="button" @click="input('7')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">7</button>
                            <button type="button" @click="input('8')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">8</button>
                            <button type="button" @click="input('9')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">9</button>

                            <button type="button" @click="input('4')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">4</button>
                            <button type="button" @click="input('5')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">5</button>
                            <button type="button" @click="input('6')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">6</button>

                            <button type="button" @click="input('1')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">1</button>
                            <button type="button" @click="input('2')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">2</button>
                            <button type="button" @click="input('3')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">3</button>

                            <button type="button"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors col-span-1 cursor-default shadow-sm dark:shadow-none"></button>
                            <button type="button" @click="input('0')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">0</button>
                            <button type="button" @click="input('.')"
                                class="bg-white dark:bg-[#3b3b3b] hover:bg-black/5 dark:hover:bg-[#323232] font-semibold py-4 text-xl rounded-md transition-colors shadow-sm dark:shadow-none">,</button>
                        </div>
                    </div>
                </div>
            </template>
            </div>
        </div>
    </div>
</div>
