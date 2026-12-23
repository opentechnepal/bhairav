@extends('store.layout')

@section('title', $page->title)

@section('content')
<article class="max-w-3xl mx-auto">
    <div class="card p-6 sm:p-10">
        <h1 class="text-3xl font-semibold store-text">{{ $page->title }}</h1>
        @if(filled($page->body))
            <div class="store-prose max-w-none mt-6 space-y-4">
                {!! $page->body !!}
            </div>
        @endif
    </div>
</article>
@endsection
