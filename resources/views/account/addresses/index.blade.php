@extends('account.layout')

@section('title', 'Addresses')

@section('account')
<div class="flex items-center justify-between mb-6">
    <h1 class="section-title">Addresses</h1>
    <button
        type="button"
        class="btn-primary px-4 py-2 rounded-[10px] text-sm"
        hx-get="{{ route('account.addresses.index', ['mode' => 'form']) }}"
        hx-target="#address-manager"
        hx-swap="innerHTML"
    >+ Add address</button>
</div>

<div id="address-manager">
    @include('account.addresses.partials.list', compact('addresses'))
</div>
@endsection
