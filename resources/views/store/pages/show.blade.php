@extends('store.layout')

@section('title', $page->title)

@section('content')
<article class="max-w-3xl mx-auto">
    <h1 class="text-3xl font-semibold store-text">{{ $page->title }}</h1>
    @if(filled($page->body))
        <div class="prose prose-stone max-w-none mt-8">
            {!! $page->body !!}
        </div>
    @endif
</article>
@endsection
