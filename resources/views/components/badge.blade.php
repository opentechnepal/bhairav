@props(['color' => 'gray'])

@php
    $colorClass = match ($color) {
        'green' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'yellow' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'red' => 'bg-red-50 text-red-700 ring-red-600/20',
        'blue' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        default => 'bg-stone-100 text-stone-700 ring-stone-500/10',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset $colorClass"]) }}>
    {{ $slot }}
</span>
