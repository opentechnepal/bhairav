@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'error' => null,
    'rows' => 4,
])

@php
    $inputId = $id ?? $name;
@endphp

<div>
    @if($label)
        <label @if($inputId) for="{{ $inputId }}" @endif class="field-label">{{ $label }}</label>
    @endif
    <textarea
        @if($inputId) id="{{ $inputId }}" @endif
        @if($name) name="{{ $name }}" @endif
        rows="{{ $rows }}"
        {{ $attributes->merge(['class' => 'field-input resize-y min-h-[6rem]'.($error ? ' border-red-300 focus:border-red-500 focus:ring-red-500/20' : '')]) }}
    >{{ $slot }}</textarea>
    @if($error)
        <p class="mt-1.5 text-sm text-red-600" role="alert">{{ $error }}</p>
    @endif
</div>
