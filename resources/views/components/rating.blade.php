@props([
    'value' => 0,
    'count' => null,
])

@php
    $clamped = min(5, max(0, (float) $value));
    $fillPercent = ($clamped / 5) * 100;
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5']) }} aria-label="Rated {{ number_format($clamped, 1) }} out of 5">
    <div class="relative inline-flex h-4 w-[5.5rem]" aria-hidden="true">
        <div class="flex gap-0.5 text-stone-300">
            @for($i = 0; $i < 5; $i++)
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
            @endfor
        </div>
        <div class="absolute inset-0 overflow-hidden text-[var(--color-accent)]" style="clip-path: inset(0 {{ 100 - $fillPercent }}% 0 0);">
            <div class="flex gap-0.5">
                @for($i = 0; $i < 5; $i++)
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                @endfor
            </div>
        </div>
    </div>
    @if($count !== null)
        <span class="text-xs text-stone-500">({{ number_format($count) }})</span>
    @endif
</div>
