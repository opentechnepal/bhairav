@extends('store.layout')

@section('title', $confirmed ? 'Unsubscribed' : 'Unsubscribe')

@section('content')
<div class="max-w-lg mx-auto bg-[var(--shop-surface)] rounded-xl shadow-sm ring-1 ring-[var(--shop-border)] p-8 text-center">
    @if($confirmed)
        <h1 class="text-2xl font-semibold store-text">You are unsubscribed</h1>
        <p class="mt-3 store-text-secondary">
            {{ $contact->email }} will no longer receive marketing emails from {{ $shop->name }}.
        </p>
        <a href="{{ route('home') }}" class="btn-primary inline-block mt-6 px-6 py-2.5 rounded-lg">Back to store</a>
    @else
        <h1 class="text-2xl font-semibold store-text">Unsubscribe from emails?</h1>
        <p class="mt-3 store-text-secondary">
            Stop marketing messages to <strong>{{ $contact->email }}</strong> from {{ $shop->name }}.
            Order updates are not affected.
        </p>
        <form action="{{ route('marketing.unsubscribe.confirm', $contact->unsubscribe_token) }}" method="POST" class="mt-6">
            @csrf
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-lg">Confirm unsubscribe</button>
        </form>
    @endif
</div>
@endsection
