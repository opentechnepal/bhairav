@extends('account.layout')

@section('title', 'My orders')

@section('account')
<h1 class="section-title mb-6">My orders</h1>

<form
    hx-get="{{ route('account.orders.index') }}"
    hx-target="#orders-list"
    hx-swap="innerHTML"
    hx-trigger="keyup changed delay:400ms from:#order-search, submit"
    class="mb-6"
>
    <x-search-field
        id="order-search"
        name="q"
        :value="$query"
        placeholder="Search by product, order number, or name…"
        size="default"
    />
</form>

<div id="orders-list">
    @include('account.orders.partials.list', compact('orders'))
</div>
@endsection
