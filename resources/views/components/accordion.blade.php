@props([
    'open' => false,
    'title' => null,
])

<div
    x-data="{ open: @js((bool) $open) }"
    {{ $attributes->class(['rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 overflow-hidden']) }}
>
    <button
        type="button"
        x-on:click="open = !open"
        :aria-expanded="open"
        class="w-full text-left flex items-center justify-between gap-3 hover:bg-zinc-100/70 dark:hover:bg-white/5 transition-colors cursor-pointer"
    >
        @if(isset($header))
            <div class="min-w-0 flex-1">
                {{ $header }}
            </div>
        @else
            <span class="px-4 py-3 text-sm font-semibold text-zinc-900 dark:text-white truncate">
                {{ $title }}
            </span>
            <flux:icon.chevron-down
                class="w-4 h-4 mr-4 text-zinc-400 shrink-0 transition-transform duration-[450ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]"
                x-bind:class="open ? 'rotate-180' : ''"
            />
        @endif
    </button>

    <div
        class="grid transition-[grid-template-rows,opacity] duration-[450ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]"
        :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
    >
        <div class="overflow-hidden">
            {{ $slot }}
        </div>
    </div>
</div>
