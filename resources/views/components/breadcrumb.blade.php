@props(['items' => []])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => '']) }}>
    <ol class="flex flex-wrap items-center gap-1.5 text-sm text-stone-500">
        @foreach($items as $index => $item)
            <li class="inline-flex items-center gap-1.5">
                @if($index > 0)
                    <svg class="h-3.5 w-3.5 text-stone-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                @endif
                @if(!empty($item['url']) && $index < count($items) - 1)
                    <a href="{{ $item['url'] }}" class="transition-colors hover:text-[var(--color-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-primary)] focus-visible:ring-offset-2 rounded">{{ $item['label'] }}</a>
                @else
                    <span class="font-medium text-stone-900" @if($index === count($items) - 1) aria-current="page" @endif>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
