@props(['current' => 1])

@php
    $steps = [
        1 => ['label' => 'Address', 'route' => 'checkout.address'],
        2 => ['label' => 'Review', 'route' => 'checkout.review'],
        3 => ['label' => 'Confirm', 'route' => null],
    ];
@endphp

<nav class="checkout-steps" aria-label="Checkout progress">
    @foreach($steps as $num => $step)
        <div class="checkout-step {{ $current === $num ? 'checkout-step--active' : '' }} {{ $current > $num ? 'checkout-step--done' : '' }}">
            <span class="checkout-step-num">{{ $num }}</span>
            @if($step['route'] && $current >= $num)
                <a href="{{ route($step['route']) }}" class="checkout-step-label">{{ $step['label'] }}</a>
            @else
                <span class="checkout-step-label">{{ $step['label'] }}</span>
            @endif
        </div>
        @if(!$loop->last)
            <span class="checkout-step-sep" aria-hidden="true"></span>
        @endif
    @endforeach
</nav>
