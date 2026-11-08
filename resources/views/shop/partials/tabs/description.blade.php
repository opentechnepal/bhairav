<div class="mt-10 store-prose max-w-none">
    <h2>Description</h2>
    @if($product->description)
        {!! nl2br(e($product->description)) !!}
    @else
        <p class="text-gray-500">No detailed description available.</p>
    @endif
</div>
