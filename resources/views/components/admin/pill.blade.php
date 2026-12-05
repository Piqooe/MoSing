@props(['tone' => 'gray', 'color' => null, 'dot' => false])

@php
    $tones = [
        'green' => 'bg-success/12 text-success',
        'gray' => 'bg-white/8 text-text-secondary',
        'amber' => 'bg-warning/12 text-warning',
        'red' => 'bg-danger/12 text-danger',
        'accent' => 'bg-accent/12 text-accent',
        'violet' => 'bg-violet-400/14 text-violet-300',
    ];
    $style = $color ? "background: color-mix(in srgb, {$color} 18%, transparent); color: color-mix(in srgb, {$color} 65%, white);" : null;
@endphp

<span {{ $attributes->class(['inline-flex h-6 items-center gap-1.5 rounded-full px-2.5 text-xs font-semibold whitespace-nowrap', $tones[$tone] ?? $tones['gray'] => ! $color]) }} @if ($style) style="{{ $style }}" @endif>
    @if ($dot)
        <span class="size-1.5 rounded-full bg-current"></span>
    @endif
    {{ $slot }}
</span>
