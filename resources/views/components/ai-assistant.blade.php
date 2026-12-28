<div x-data="{
        open: localStorage.getItem('ai_open') === 'true',
        _savedScrollTop: 0,
        scrollToBottom() {
            this.$nextTick(() => {
                const el = this.$refs.messages;
                if (el) el.scrollTop = el.scrollHeight;
            });
        }
    }"
    x-init="
        $watch('open', v => { localStorage.setItem('ai_open', v); if (v) scrollToBottom(); });
        if (open) scrollToBottom();
        document.addEventListener('livewire:navigating', () => {
            if ($refs.messages) _savedScrollTop = $refs.messages.scrollTop;
        });
        document.addEventListener('livewire:navigated', () => {
            requestAnimationFrame(() => {
                if ($refs.messages && _savedScrollTop > 0) {
                    $refs.messages.scrollTop = _savedScrollTop;
                }
            });
        });
    "
    x-on:ai-replied.window="scrollToBottom()">

    <!-- Mobile Toggle Button (Clear Optical Liquid Glass, Top Right) -->
    <svg width="0" height="0" style="position: absolute" aria-hidden="true">
        <filter id="lg-ai-filter" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
            <feImage x="0" y="0" width="44" height="44" href="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2244%22%20height%3D%2244%22%20viewBox%3D%220%200%2044%2044%22%3E%3Cdefs%3E%3ClinearGradient%20id%3D%22Y%22%20x1%3D%220%22%20x2%3D%220%22%20y1%3D%224%25%22%20y2%3D%2296%25%22%3E%3Cstop%20offset%3D%220%25%22%20stop-color%3D%22%230F0%22%2F%3E%3Cstop%20offset%3D%22100%25%22%20stop-color%3D%22%23000%22%2F%3E%3C%2FlinearGradient%3E%3ClinearGradient%20id%3D%22X%22%20x1%3D%223%25%22%20x2%3D%2297%25%22%20y1%3D%220%22%20y2%3D%220%22%3E%3Cstop%20offset%3D%220%25%22%20stop-color%3D%22%23F00%22%2F%3E%3Cstop%20offset%3D%22100%25%22%20stop-color%3D%22%23000%22%2F%3E%3C%2FlinearGradient%3E%3C%2Fdefs%3E%3Crect%20width%3D%2244%22%20height%3D%2244%22%20fill%3D%22%23808080%22%2F%3E%3Cg%20filter%3D%22blur(1.5px)%22%3E%3Crect%20width%3D%2244%22%20height%3D%2244%22%20fill%3D%22%23000080%22%2F%3E%3Crect%20width%3D%2244%22%20height%3D%2244%22%20fill%3D%22url(%23Y)%22%20style%3D%22mix-blend-mode%3Ascreen%22%2F%3E%3Crect%20width%3D%2244%22%20height%3D%2244%22%20fill%3D%22url(%23X)%22%20style%3D%22mix-blend-mode%3Ascreen%22%2F%3E%3Crect%20x%3D%224%22%20y%3D%224%22%20width%3D%2236%22%20height%3D%2236%22%20rx%3D%2218%22%20ry%3D%2218%22%20fill%3D%22%23808080%22%20filter%3D%22blur(3px)%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E" result="displacementMap" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="24" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedR" values="1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="22" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedG" values="0 0 0 0 0  0 1 0 0 0  0 0 0 0 0  0 0 0 1 0" />
            <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="20" xChannelSelector="R" yChannelSelector="G" />
            <feColorMatrix type="matrix" result="displacedB" values="0 0 0 0 0  0 0 0 0 0  0 0 1 0 0  0 0 0 1 0" />
            <feBlend in="displacedR" in2="displacedG" mode="screen" result="rg" />
            <feBlend in="rg" in2="displacedB" mode="screen" />
        </filter>
    </svg>
    <div wire:ignore class="fixed top-4 right-4 z-[90] lg:hidden" style="padding-top: env(safe-area-inset-top);">
        <button type="button" @click="open = !open" title="Asisten AI"
            style="background: rgba(255, 255, 255, 0); backdrop-filter: url(#lg-ai-filter) saturate(1.5) brightness(1.1); -webkit-backdrop-filter: saturate(1.8) brightness(1.15) contrast(1.05); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.2), inset 1.5px 1.5px 0 rgba(255, 255, 255, 0.55), inset 0 0 10px rgba(255, 255, 255, 0.2), 0 8px 28px rgba(0, 0, 0, 0.16); will-change: transform;"
            class="w-11 h-11 rounded-full text-emerald-600 dark:text-emerald-400 flex items-center justify-center active:scale-110 transition-transform cursor-pointer">
            <flux:icon.sparkles class="w-5 h-5" x-show="!open" />
            <flux:icon.x-mark class="w-5 h-5" x-show="open" x-cloak />
        </button>
    </div>

    <!-- Desktop Toggle Button (Emerald, Bottom Right) -->
    <button type="button" @click="open = !open" title="Asisten AI"
        class="fixed bottom-6 right-6 z-[90] hidden lg:flex w-12 h-12 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg items-center justify-center active:scale-105 transition-transform cursor-pointer">
        <flux:icon.sparkles class="w-5 h-5" x-show="!open" />
        <flux:icon.x-mark class="w-5 h-5" x-show="open" x-cloak />
    </button>

    <!-- Chat Drawer (Scale-First Anti-Fade, Original Surface Colors) -->
    <div x-show="open" x-cloak
        x-transition:enter="animate-ai-in"
        x-transition:leave="animate-ai-out"
        class="fixed z-[90] top-[4.5rem] right-4 left-4 sm:left-auto sm:w-96 lg:top-auto lg:bottom-[5.25rem] lg:right-6 max-h-[70vh] rounded-3xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-white/10 shadow-2xl flex flex-col overflow-hidden"
        style="max-width: calc(100vw - 2rem); contain: layout paint;">

        <!-- Header -->
        <div class="px-4 py-3 bg-zinc-50 dark:bg-zinc-800/80 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <flux:icon.sparkles class="w-4 h-4" />
                </div>
                <div class="min-w-0">
                    <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">Asisten AI</div>
                    <div class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">{{ config('services.gemini.model') }}</div>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                @if(count($messages) > 0)
                    <button type="button" wire:click="clearChat" wire:loading.attr="disabled" title="Bersihkan chat"
                        class="p-1.5 rounded-lg text-zinc-400 hover:text-rose-500 hover:bg-zinc-200/60 dark:hover:bg-white/10 cursor-pointer disabled:opacity-50">
                        <flux:icon.trash class="w-4 h-4" />
                    </button>
                @endif
                <button type="button" @click="open = false"
                    class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-200/60 dark:hover:bg-white/10 cursor-pointer">
                    <flux:icon.x-mark class="w-4 h-4" />
                </button>
            </div>
        </div>

        <!-- Messages -->
        <div x-ref="messages" class="flex-1 overflow-y-auto p-3 space-y-2.5 text-sm overscroll-contain">
            @if(empty($messages))
                <div class="py-4 text-center space-y-3">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Tanyakan ringkasan data operasional bulan ini:</p>
                    <div class="flex flex-col gap-1.5 text-left">
                        <button type="button" wire:click="send('Ringkas kondisi operasional bulan ini')" wire:loading.attr="disabled"
                            class="px-3 py-2 rounded-xl text-xs font-medium bg-zinc-100 dark:bg-zinc-800 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 active:scale-[0.98] transition-transform cursor-pointer disabled:opacity-50">
                            Ringkas kondisi operasional bulan ini
                        </button>
                        <button type="button" wire:click="send('Pasar mana yang paling ramai dan tersepi?')" wire:loading.attr="disabled"
                            class="px-3 py-2 rounded-xl text-xs font-medium bg-zinc-100 dark:bg-zinc-800 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 active:scale-[0.98] transition-transform cursor-pointer disabled:opacity-50">
                            Pasar mana yang paling ramai dan tersepi?
                        </button>
                        <button type="button" wire:click="send('Bagaimana selisih BJ vs BB produksi bulan ini?')" wire:loading.attr="disabled"
                            class="px-3 py-2 rounded-xl text-xs font-medium bg-zinc-100 dark:bg-zinc-800 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 active:scale-[0.98] transition-transform cursor-pointer disabled:opacity-50">
                            Bagaimana selisih BJ vs BB produksi bulan ini?
                        </button>
                    </div>
                </div>
            @else
                @foreach($messages as $m)
                    <div class="flex {{ $m['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                        @if($m['role'] === 'user')
                            <div class="max-w-[85%] px-3 py-2 rounded-2xl text-xs leading-relaxed whitespace-pre-wrap bg-emerald-600 text-white rounded-br-sm">{{ $m['text'] }}</div>
                        @else
                            <div @click="const a = $event.target.closest('a[href^=&quot;/&quot;]'); if (a) { $event.preventDefault(); Livewire.navigate(a.getAttribute('href')); }"
                                class="max-w-[90%] px-3.5 py-2.5 rounded-2xl rounded-bl-sm text-xs leading-relaxed bg-zinc-100 dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100 [&_p]:mb-1.5 [&_p:last-child]:mb-0 [&_ul]:list-disc [&_ul]:pl-4 [&_ul]:space-y-1 [&_ul]:my-1.5 [&_ol]:list-decimal [&_ol]:pl-4 [&_ol]:space-y-1 [&_ol]:my-1.5 [&_strong]:font-bold [&_strong]:text-zinc-950 dark:[&_strong]:text-white [&_a]:text-emerald-600 dark:[&_a]:text-emerald-400 [&_a]:underline [&_a]:font-medium [&_code]:px-1 [&_code]:py-0.5 [&_code]:rounded [&_code]:bg-black/10 dark:[&_code]:bg-white/10 [&_code]:font-mono [&_code]:text-[11px]">
                                {!! \Illuminate\Support\Str::markdown($m['text'], ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
            <div wire:loading wire:target="send" class="flex justify-start">
                <div class="px-3 py-2 rounded-2xl bg-zinc-100 dark:bg-zinc-800 text-xs text-zinc-500 flex items-center gap-1.5">
                    <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                    Menganalisis...
                </div>
            </div>
        </div>

        <!-- Input -->
        <form wire:submit="send" class="p-2.5 border-t border-zinc-200 dark:border-white/10 flex items-center gap-2 bg-zinc-50/70 dark:bg-zinc-900 shrink-0">
            <input type="text" wire:model="prompt" wire:loading.attr="disabled" wire:target="send" placeholder="Tanya data gudang..."
                class="flex-1 min-w-0 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-full px-3.5 py-2 text-xs text-zinc-900 dark:text-white focus:outline-none focus:border-emerald-500 disabled:opacity-60" />
            <flux:button type="submit" variant="primary" size="sm" icon="paper-airplane" wire:loading.attr="disabled" wire:target="send" class="!rounded-full shrink-0" />
        </form>
    </div>
</div>
