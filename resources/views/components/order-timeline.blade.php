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
    <div class="rounded-xl border border-[var(--shop-border)] bg-[var(--shop-surface-muted)] px-4 py-3">
        <p class="text-xs font-semibold uppercase tracking-wide text-[var(--shop-text-muted)]">Current status</p>
        <p class="mt-1 text-base font-semibold text-red-600 dark:text-red-400">{{ $order->status->customerLabel() }}</p>
    </div>
@else
    <div class="rounded-xl border border-[var(--shop-border)] bg-[var(--shop-surface-muted)] px-4 py-3">
        <p class="text-xs font-semibold uppercase tracking-wide text-[var(--shop-text-muted)]">Current status</p>
        <p class="mt-1 text-base font-semibold text-[var(--shop-text)]">{{ $order->status->customerLabel() }}</p>
    </div>

    <p class="mt-4 mb-3 text-xs font-semibold uppercase tracking-wide text-[var(--shop-text-muted)]">Order progress</p>

    <ol class="relative m-0 list-none p-0" aria-label="Order progress">
        @foreach($steps as $index => $step)
            @php
                $isComplete = $currentIndex !== false && $index < $currentIndex;
                $isCurrent = $currentIndex !== false && $index === $currentIndex;
                $isUpcoming = $currentIndex !== false && $index > $currentIndex;
                $dotClasses = match (true) {
                    $isComplete => 'border-[var(--shop-primary)] bg-[var(--shop-primary)]',
                    $isCurrent => 'border-[var(--shop-primary)] bg-[var(--shop-surface)] shadow-[0_0_0_3px_color-mix(in_srgb,var(--shop-primary)_18%,var(--shop-surface))]',
                    default => 'border-[var(--shop-border)] bg-[var(--shop-surface-muted)]',
                };
                $labelClasses = match (true) {
                    $isCurrent => 'text-[var(--shop-primary)]',
                    $isComplete => 'text-[var(--shop-text-secondary)]',
                    default => 'text-[var(--shop-text-muted)]',
                };
            @endphp
            <li
                class="relative flex gap-3 pb-5 last:pb-0"
                @if($isCurrent) aria-current="step" @endif
            >
                @if(! $loop->last)
                    <span
                        class="absolute left-[7px] top-5 bottom-0 w-0.5 {{ $isComplete ? 'bg-[var(--shop-primary)]' : 'bg-[var(--shop-border)]' }}"
                        aria-hidden="true"
                    ></span>
                @endif
                <span class="relative z-10 mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 {{ $dotClasses }}" aria-hidden="true">
                    @if($isComplete)
                        <svg class="h-2.5 w-2.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                        </svg>
                    @endif
                </span>
                <div class="min-w-0 pt-0.5">
                    <p class="text-sm font-medium {{ $labelClasses }}">{{ $step->getLabel() }}</p>
                    @if($isCurrent)
                        <p class="mt-0.5 text-sm text-[var(--shop-text-secondary)]">{{ $step->customerLabel() }}</p>
                    @elseif($isUpcoming)
                        <p class="mt-0.5 text-xs text-[var(--shop-text-muted)]">Upcoming</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
