<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="!px-3 !lg:px-6">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
