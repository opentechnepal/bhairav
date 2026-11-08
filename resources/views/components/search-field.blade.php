@props([
    'name' => 'q',
    'value' => '',
    'placeholder' => 'Search products…',
    'id' => null,
    'suggestUrl' => null,
    'suggestTarget' => null,
    'size' => 'default',
])

@php
    $inputClass = $size === 'large' ? 'search-field-input-lg' : 'search-field-input';
@endphp

<div {{ $attributes->merge(['class' => 'search-field'.($suggestUrl ? ' search-field-with-suggest' : '')]) }}>
    <input
        @if($id) id="{{ $id }}" @endif
        type="search"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        class="{{ $inputClass }}"
        autocomplete="off"
        @if($suggestUrl && $suggestTarget)
            hx-get="{{ $suggestUrl }}"
            hx-trigger="keyup changed delay:350ms"
            hx-target="#{{ $suggestTarget }}"
            hx-swap="innerHTML"
            hx-include="this"
            minlength="2"
        @endif
    >
    <button type="submit" class="search-field-btn" aria-label="Search">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/>
        </svg>
    </button>
    @if($suggestUrl && $suggestTarget)
        <div id="{{ $suggestTarget }}" class="search-suggest-panel"></div>
    @endif
</div>
