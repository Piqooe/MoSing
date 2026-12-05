@props(['icon', 'label', 'danger' => false])

<button type="button" aria-label="{{ $label }}" title="{{ $label }}"
    {{ $attributes->class(['flex size-8 items-center justify-center rounded-full transition', 'bg-danger/12 text-danger hover:bg-danger/25' => $danger, 'bg-white/6 text-text-secondary hover:bg-white/12 hover:text-white' => ! $danger]) }}>
    <x-dynamic-component :component="'lucide-'.$icon" class="size-4" />
</button>
