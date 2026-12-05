@props(['label', 'name', 'type' => 'text', 'options' => null, 'placeholder' => '', 'value' => null])

@php
    $control = 'h-11 w-full rounded-lg border border-border bg-card px-3.5 text-[15px] text-white placeholder:text-muted focus:border-accent focus:outline-none';
@endphp

<label {{ $attributes->class(['flex min-w-0 flex-col gap-2']) }}>
    <span class="text-sm font-semibold">{{ $label }}</span>
    @if (is_array($options) || $options instanceof \Illuminate\Support\Collection)
        <span class="relative">
            <select name="{{ $name }}" data-field="{{ $name }}" class="{{ $control }} cursor-pointer appearance-none pr-10">
                @if ($placeholder)
                    <option value="">{{ $placeholder }}</option>
                @endif
                @foreach ($options as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            </select>
            <x-lucide-chevron-down class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-text-secondary" />
        </span>
    @elseif ($type === 'textarea')
        <textarea name="{{ $name }}" data-field="{{ $name }}" rows="3" placeholder="{{ $placeholder }}" class="{{ $control }} h-auto py-2.5">{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" data-field="{{ $name }}" value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}" class="{{ $control }}">
    @endif
</label>
