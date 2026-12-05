@props(['name', 'label', 'hint' => null, 'checked' => true])

<label class="flex cursor-pointer items-start gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" data-field="{{ $name }}" @checked(old($name, $checked)) class="peer sr-only">
    <span class="relative mt-0.5 h-6 w-9 shrink-0 rounded-full bg-track transition peer-checked:bg-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent/60 after:absolute after:top-1 after:left-1 after:size-4 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-3"></span>
    <span>
        <span class="block text-sm font-semibold">{{ $label }}</span>
        @if ($hint)
            <span class="block text-xs text-text-secondary">{{ $hint }}</span>
        @endif
    </span>
</label>
