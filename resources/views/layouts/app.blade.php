<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main inset class="p-3! md:p-3!">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
