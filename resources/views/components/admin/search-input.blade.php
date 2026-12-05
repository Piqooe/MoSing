@props(['placeholder' => 'Search', 'name' => 'q'])

<label {{ $attributes->class(['relative block w-full max-w-80']) }}>
    <span class="sr-only">{{ $placeholder }}</span>
    <x-lucide-search class="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-text-secondary" />
    <input type="search" name="{{ $name }}" value="{{ request($name) }}" placeholder="{{ $placeholder }}"
        class="h-10 w-full rounded-lg border border-border bg-card pr-3.5 pl-10 text-sm placeholder:text-text-secondary focus:border-accent focus:outline-none">
</label>
