@props(['value'])

@php
    $map = [
        'published' => ['Published', 'green'],
        'draft' => ['Draft', 'gray'],
        'processing' => ['Processing', 'amber'],
        'active' => ['Active', 'green'],
        'suspended' => ['Suspended', 'red'],
        'inactive' => ['Inactive', 'gray'],
        'verified' => ['Verified', 'accent'],
        'pending' => ['Pending', 'amber'],
    ];
    [$label, $tone] = $map[$value] ?? [ucfirst((string) $value), 'gray'];
@endphp

<x-admin.pill :tone="$tone" dot {{ $attributes }}>{{ $label }}</x-admin.pill>
