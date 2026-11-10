{{-- Decorative scroll mascot: no information, hidden from assistive tech. --}}
<div id="scroll-mascot" class="scroll-mascot">
    <button type="button" class="scroll-mascot-button" aria-label="{{ __('Say hi to our dog') }}">
        <svg viewBox="0 0 120 90" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false" aria-hidden="true">
        <g class="mascot-bob">
            {{-- Sitting --}}
            <g class="pose pose-sit">
                <path d="M34 64 Q12 64 18 78" stroke="#8B5E3C" stroke-width="8" stroke-linecap="round"/>
                <ellipse cx="50" cy="62" rx="21" ry="15" fill="#8B5E3C"/>
                <ellipse cx="57" cy="48" rx="20" ry="21" fill="#8B5E3C"/>
                <path d="M69 58 L69 80" stroke="#6B4423" stroke-width="8" stroke-linecap="round"/>
                <path d="M80 58 L80 80" stroke="#6B4423" stroke-width="8" stroke-linecap="round"/>
                <circle cx="88" cy="33" r="15" fill="#8B5E3C"/>
                <path d="M79 21 Q74 10 85 13 Q90 18 88 27" fill="#6B4423"/>
                <ellipse cx="98" cy="38" rx="9" ry="6.5" fill="#EFE0D2"/>
                <circle cx="105" cy="36" r="2.2" fill="#1D1D1D"/>
                <circle cx="91" cy="30" r="1.8" fill="#1D1D1D"/>
                <path d="M80 39 Q86 45 80 51" stroke="#C8102E" stroke-width="4" stroke-linecap="round"/>
            </g>

            {{-- Running frame A --}}
            <g class="pose pose-run-a">
                <path d="M32 47 Q16 34 24 22" stroke="#8B5E3C" stroke-width="8" stroke-linecap="round"/>
                <path d="M50 60 L43 78" stroke="#6B4423" stroke-width="8" stroke-linecap="round"/>
                <path d="M74 60 L81 78" stroke="#6B4423" stroke-width="8" stroke-linecap="round"/>
                <ellipse cx="60" cy="50" rx="30" ry="17" fill="#8B5E3C"/>
                <circle cx="91" cy="37" r="14" fill="#8B5E3C"/>
                <path d="M82 25 Q77 14 88 17 Q93 22 91 31" fill="#6B4423"/>
                <ellipse cx="101" cy="42" rx="8" ry="6" fill="#EFE0D2"/>
                <circle cx="108" cy="40" r="2" fill="#1D1D1D"/>
                <circle cx="94" cy="34" r="1.6" fill="#1D1D1D"/>
                <path d="M83 43 Q89 49 83 55" stroke="#C8102E" stroke-width="4" stroke-linecap="round"/>
            </g>

            {{-- Running frame B --}}
            <g class="pose pose-run-b">
                <path d="M32 52 Q14 48 20 34" stroke="#8B5E3C" stroke-width="8" stroke-linecap="round"/>
                <path d="M48 60 L55 78" stroke="#6B4423" stroke-width="8" stroke-linecap="round"/>
                <path d="M76 60 L69 78" stroke="#6B4423" stroke-width="8" stroke-linecap="round"/>
                <ellipse cx="60" cy="50" rx="30" ry="17" fill="#8B5E3C"/>
                <circle cx="91" cy="37" r="14" fill="#8B5E3C"/>
                <path d="M82 25 Q77 14 88 17 Q93 22 91 31" fill="#6B4423"/>
                <ellipse cx="101" cy="42" rx="8" ry="6" fill="#EFE0D2"/>
                <circle cx="108" cy="40" r="2" fill="#1D1D1D"/>
                <circle cx="94" cy="34" r="1.6" fill="#1D1D1D"/>
                <path d="M83 43 Q89 49 83 55" stroke="#C8102E" stroke-width="4" stroke-linecap="round"/>
            </g>

            {{-- Sleeping --}}
            <g class="pose pose-sleep">
                <path d="M26 64 Q18 76 32 78" stroke="#8B5E3C" stroke-width="8" stroke-linecap="round"/>
                <ellipse cx="58" cy="65" rx="34" ry="17" fill="#8B5E3C"/>
                <circle cx="88" cy="58" r="13" fill="#8B5E3C"/>
                <path d="M79 47 Q74 38 85 41 Q90 46 88 54" fill="#6B4423"/>
                <ellipse cx="97" cy="62" rx="8" ry="5.5" fill="#EFE0D2"/>
                <circle cx="103" cy="61" r="2" fill="#1D1D1D"/>
                <path d="M84 56 Q87 58 90 56" stroke="#1D1D1D" stroke-width="1.6" stroke-linecap="round"/>
                <path d="M80 62 Q86 67 80 71" stroke="#C8102E" stroke-width="3.5" stroke-linecap="round"/>
                <path d="M98 32 h7 l-7 7 h7" stroke="#6F625B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M108 22 h5 l-5 5 h5" stroke="#6F625B" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
        </g>
        </svg>
    </button>
    <span class="mascot-speech" aria-hidden="true">{{ __('Woof! Welcome to Bhairav.') }}</span>
</div>
