@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'error' => null,
])

@php
    $inputId = $id ?? $name;
@endphp

<div>
    @if($label)
        <label @if($inputId) for="{{ $inputId }}" @endif class="field-label">{{ $label }}</label>
    @endif
    <input
        @if($inputId) id="{{ $inputId }}" @endif
        @if($name) name="{{ $name }}" @endif
        type="{{ $type }}"
        {{ $attributes->merge(['class' => 'field-input'.($error ? ' border-red-300 focus:border-red-500 focus:ring-red-500/20' : '')]) }}
    >
    @if($error)
        <p class="mt-1.5 text-sm text-red-600" role="alert">{{ $error }}</p>
    @endif
    @isset($hint)
        <p class="mt-1.5 text-sm text-stone-500">{{ $hint }}</p>
    @endisset
</div>
