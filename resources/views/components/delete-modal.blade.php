@props([
    'action',
    'title' => 'Hapus item?',
    'description' => 'Anda akan menghapus item ini. Tindakan ini tidak dapat dibatalkan.',
    'buttonText' => 'Hapus',
    'id',
    'requireSlide' => false,
])

<flux:modal.trigger name="{{ $id }}">
    @if ($slot->isEmpty())
        <flux:menu.item icon="trash" variant="danger">Delete</flux:menu.item>
    @else
        {{ $slot }}
    @endif
</flux:modal.trigger>

@teleport('body')
    <flux:modal :closable="false" scroll="body" name="{{ $id }}" class="md:w-96 !rounded-3xl">
        <div class="space-y-6" x-data="{
            startX: 0,
            currentX: 0,
            maxSlide: 0,
            sliding: false,
            success: false,
            needsSlide: {{ $requireSlide ? 'true' : 'false' }},
            get progress() {
                return this.maxSlide > 0 ? Math.min(1, this.currentX / this.maxSlide) : 0;
            },
            reset() {
                this.sliding = false;
                this.success = false;
                this.currentX = 0;
            },
            startSlide(e) {
                if (!this.needsSlide || this.success) return;
                this.sliding = true;
                this.startX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
                this.maxSlide = Math.max(0, this.$refs.track.clientWidth - this.$refs.handle.clientWidth - 8);
            },
            moveSlide(e) {
                if (!this.sliding) return;
                const clientX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
                const delta = clientX - this.startX;
                this.currentX = Math.max(0, Math.min(delta, this.maxSlide));

                if (this.maxSlide > 0 && this.currentX >= this.maxSlide - 2) {
                    this.success = true;
                    this.sliding = false;
                    this.currentX = this.maxSlide;
                    this.execute();
                }
            },
            stopSlide() {
                if (!this.sliding) return;
                this.sliding = false;
                if (!this.success) {
                    this.currentX = 0;
                }
            },
            execute() {
                this.$refs.actionBtn.click();
            }
        }"
        @modal-show.window="if ($event.detail?.name === '{{ $id }}') reset()"
        @modal-close.window="if ($event.detail?.name === '{{ $id }}') reset()">
            <!-- Header with static box & interactive trash lid tied to slide progress -->
            <div class="text-center pt-1">
                <div class="w-12 h-12 rounded-2xl bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6 overflow-visible" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <!-- Trash lid (hinged on left corner, opens as progress goes 0 -> 1) -->
                        <g :class="sliding ? 'transition-none' : 'transition-transform duration-[450ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]'"
                           :style="`transform: rotate(${-progress * 48}deg) translateY(${-progress * 2}px); transform-origin: 4px 6.5px;`">
                            <path d="M3 6.5h18" />
                            <path d="M9 6.5V4.5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
                        </g>
                        <!-- Trash body -->
                        <path d="M5.5 6.5l1 12.5a1.8 1.8 0 0 0 1.8 1.7h7.4a1.8 1.8 0 0 0 1.8-1.7l1-12.5" />
                        <path d="M10 11v5.5" />
                        <path d="M14 11v5.5" />
                    </svg>
                </div>
                <flux:heading size="lg">{{ $title }}</flux:heading>
                <flux:text class="mt-2 text-sm">
                    {{ $description }}
                </flux:text>
            </div>

            <div class="flex flex-col gap-2.5">
                <!-- Hidden button to trigger livewire action -->
                <button x-ref="actionBtn" wire:click="{{ $action }}" type="button" class="hidden"></button>

                @if ($requireSlide)
                    <div class="relative w-full h-12 bg-red-50 dark:bg-red-950/30 rounded-full overflow-hidden flex items-center justify-center border border-red-200/80 dark:border-red-500/25 select-none touch-none shadow-inner"
                        x-ref="track">
                        <!-- Label fades out smoothly while dragging -->
                        <span x-show="!success"
                            class="text-sm font-semibold text-red-600 dark:text-red-400 relative z-10 pointer-events-none tracking-tight pl-6 transition-opacity"
                            :style="`opacity: ${Math.max(0, 1 - progress * 1.6)}`">
                            Geser untuk menghapus
                        </span>

                        <!-- Success label -->
                        <span x-show="success" x-cloak
                            class="text-sm font-semibold text-white relative z-20 pointer-events-none flex items-center gap-1.5">
                            <flux:icon.arrow-path class="w-4 h-4 animate-spin" />
                            Menghapus...
                        </span>

                        <!-- Red fill bar behind handle -->
                        <div class="absolute inset-y-0 left-0 bg-gradient-to-r from-red-500 to-red-600 z-0 rounded-full"
                            :class="sliding ? 'transition-none' : 'transition-[width,opacity] duration-[450ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]'"
                            :style="`width: ${success ? '100%' : (currentX + 44) + 'px'}; opacity: ${success ? 1 : Math.min(0.95, progress * 1.15 + 0.08)}`"></div>

                        <!-- Draggable Thumb Handle -->
                        <div class="absolute left-1 top-1 bottom-1 w-10 rounded-full bg-red-600 hover:bg-red-500 shadow-md ring-1 ring-white/20 flex items-center justify-center cursor-grab z-10"
                            :class="sliding ? 'cursor-grabbing scale-105 transition-none' : 'transition-[transform,background-color] duration-[450ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]'"
                            :style="`transform: translateX(${currentX}px); opacity: ${success ? 0 : 1}`"
                            @mousedown="startSlide"
                            @touchstart.prevent="startSlide"
                            @mousemove.window="moveSlide"
                            @touchmove.window.prevent="moveSlide"
                            @mouseup.window="stopSlide"
                            @touchend.window="stopSlide"
                            x-ref="handle">
                            <flux:icon.chevron-double-right class="w-4 h-4 text-white" />
                        </div>
                    </div>
                @else
                    <flux:button wire:click="{{ $action }}" variant="danger" class="!rounded-full w-full h-11 font-semibold">
                        {{ $buttonText }}
                    </flux:button>
                @endif

                <flux:modal.close class="w-full">
                    <flux:button variant="filled" class="!rounded-full w-full h-11" x-bind:disabled="success">
                        Batal
                    </flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
@endteleport
