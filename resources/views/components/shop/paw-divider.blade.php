{{-- Playful paw-trail divider: staggered paw pops when scrolled into view. --}}
<div class="paw-divider" data-reveal aria-hidden="true">
    @for($i = 0; $i < 5; $i++)
        <span class="paw-divider-paw fun-pet fun-pet-paw" style="--paw-i: {{ $i }}"></span>
    @endfor
</div>
