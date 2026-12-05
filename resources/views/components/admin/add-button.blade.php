@props(['modal'])

<button type="button" data-open-modal="{{ $modal }}" data-mode="create"
    {{ $attributes->class(['flex h-10 shrink-0 items-center gap-2 rounded-lg bg-accent px-5 text-[15px] font-semibold text-black transition hover:brightness-110']) }}>
    <x-lucide-plus class="size-[18px]" /> {{ $slot }}
</button>
