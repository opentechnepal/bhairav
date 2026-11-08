@props(['order'])

@php
    $steps = [
        \App\Enums\OrderStatus::Pending,
        \App\Enums\OrderStatus::Confirmed,
        \App\Enums\OrderStatus::Processing,
        \App\Enums\OrderStatus::Shipped,
        \App\Enums\OrderStatus::Delivered,
    ];
    $currentIndex = collect($steps)->search(fn ($s) => $s === $order->status);
    $isTerminal = in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Refunded], true);

    if ($isTerminal) {
        $currentIndex = false;
    }
@endphp

@if($isTerminal)
    <div class="order-status-current order-status-current--{{ $order->status->value }}">
        <p class="order-status-current-label">Current status</p>
        <p class="order-status-current-value">{{ $order->status->customerLabel() }}</p>
    </div>
@else
    <div class="order-status-current">
        <p class="order-status-current-label">Current status</p>
        <p class="order-status-current-value">{{ $order->status->customerLabel() }}</p>
    </div>

    <p class="mt-4 mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">Order progress</p>

    <ol class="order-timeline" aria-label="Order progress">
        @foreach($steps as $index => $step)
            @php
                $isComplete = $currentIndex !== false && $index < $currentIndex;
                $isCurrent = $currentIndex !== false && $index === $currentIndex;
                $isUpcoming = $currentIndex !== false && $index > $currentIndex;
                $stepClass = $isComplete
                    ? 'order-timeline-step--complete'
                    : ($isCurrent ? 'order-timeline-step--current' : 'order-timeline-step--upcoming');
            @endphp
            <li
                class="order-timeline-step {{ $stepClass }}"
                @if($isCurrent) aria-current="step" @endif
            >
                <span class="order-timeline-dot" aria-hidden="true">
                    @if($isComplete)
                        <svg class="h-2.5 w-2.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                        </svg>
                    @endif
                </span>
                <div class="min-w-0 pt-0.5">
                    <p class="order-timeline-label">{{ $step->getLabel() }}</p>
                    @if($isCurrent)
                        <p class="order-timeline-sub">{{ $step->customerLabel() }}</p>
                    @elseif($isUpcoming)
                        <p class="order-timeline-sub order-timeline-sub--muted">Upcoming</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
