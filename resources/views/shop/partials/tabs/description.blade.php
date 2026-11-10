<div class="mt-10 store-prose max-w-none">
    <h2>Description</h2>
    @if($product->description)
        {!! nl2br(e($product->description)) !!}
    @else
        <p class="store-text-muted">No detailed description available.</p>
    @endif
</div>
