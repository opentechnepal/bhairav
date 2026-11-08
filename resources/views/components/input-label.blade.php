@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm store-text-secondary']) }}>
    {{ $value ?? $slot }}
</label>
