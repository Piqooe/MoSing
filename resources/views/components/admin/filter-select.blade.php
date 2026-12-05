@props(['name', 'options' => [], 'placeholder' => null, 'value' => null, 'prefix' => null])

<label {{ $attributes->class(['relative flex h-10 shrink-0 items-center rounded-lg border border-border bg-card transition focus-within:border-accent hover:border-outline']) }}>
    <span class="sr-only">{{ $placeholder ?? $name }}</span>
    <select name="{{ $name }}" data-autosubmit
        class="h-full cursor-pointer appearance-none bg-transparent pr-10 pl-3.5 text-sm text-white focus:outline-none">
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue) class="bg-card">{{ $prefix }}{{ $optionLabel }}</option>
        @endforeach
    </select>
    <x-lucide-chevron-down class="pointer-events-none absolute right-3.5 size-4 text-text-secondary" />
</label>
