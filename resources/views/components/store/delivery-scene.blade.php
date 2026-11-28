@php($street = 'M66 319H140Q153 319 153 306V214Q153 201 166 201H274Q287 201 287 188V114Q287 101 300 101H460Q469 101 469 92V91Q469 84 478 84H496')

<figure class="delivery-scene" data-delivery-scene data-delivered>
    <svg class="delivery-map-art" viewBox="0 0 600 360" aria-hidden="true">
        <defs>
            <path id="delivery-street" d="{{ $street }}" />
            <g id="delivery-house">
                <path d="M4 51 72 54 86 39 20 36Z" fill="#dacced"/>
                <path d="M60 24 77 12V40L60 52Z" class="delivery-house-side" />
                <path d="M0 24 30 0 60 24V52H0Z" class="delivery-house-face" />
                <path d="M-4 23 30-4 47-16 13 10Z" class="delivery-house-roof" />
                <path d="M30-4 47-16 81 11 64 23Z" class="delivery-house-side" />
                <path d="M-2 24 30-2 62 24" class="delivery-house-trim" />
                <path d="M24 52V33H36V52Z" class="delivery-house-door" />
                <path d="M9 33h10v9H9z M41 33h10v9H41z" fill="#b1dedb"/>
                <path d="M13 33h2v9h-2z M45 33h2v9h-2z" fill="#fffaf2"/>
            </g>
            <g id="delivery-tree">
                <path d="M0 1v10" stroke="#ab88a7" stroke-width="3"/>
                <circle r="10" fill="#b4ddd1"/>
                <circle cx="-2" cy="-2" r="7" fill="#cdeee4"/>
            </g>
        </defs>
        <path d="M305 120H435V185H305Z M25 186H125V225H25Z" fill="#e3eee8"/>
        <path class="delivery-road-edge" d="M0 201H153 M287 101V0 M287 201H600 M469 101H600"/>
        <path class="delivery-road" d="M0 201H153 M287 101V0 M287 201H600 M469 101H600"/>
        <use href="#delivery-street" class="delivery-road-edge"/>
        <use href="#delivery-street" class="delivery-road"/>
        <path d="M496 84H523V74" fill="none" stroke="#dfcfee" stroke-width="5"/>
        <use href="#delivery-house" x="48" y="80" style="--house-roof:#7a49b7;--house-side:#bd9ddd"/>
        <use href="#delivery-house" x="184" y="109" style="--house-roof:#8b69c0;--house-face:#f6efe7"/>
        <use href="#delivery-house" x="44" y="215" style="--house-roof:#a83ffe;--house-side:#a881d2"/>
        <use href="#delivery-house" x="193" y="250" style="--house-face:#faf2df"/>
        <use href="#delivery-house" x="326" y="118" style="--house-face:#f6e9fa;--house-side:#b08bd2"/>
        <use href="#delivery-house" x="329" y="234" style="--house-roof:#a976d0;--house-face:#f6e8da"/>
        <use href="#delivery-house" x="451" y="259" style="--house-roof:#8456b5;--house-side:#b48ad0"/>
        <use href="#delivery-house" x="493" y="22" class="delivery-destination-house"/>
        <use href="#delivery-tree" x="28" y="154"/><use href="#delivery-tree" x="107" y="172"/>
        <use href="#delivery-tree" x="71" y="199"/><use href="#delivery-tree" x="110" y="205"/>
        <use href="#delivery-tree" x="246" y="158"/><use href="#delivery-tree" x="402" y="161"/>
        <use href="#delivery-tree" x="421" y="173"/><use href="#delivery-tree" x="415" y="313"/>
        <use href="#delivery-tree" x="558" y="244"/><use href="#delivery-tree" x="538" y="323"/>
        <use href="#delivery-tree" x="567" y="59"/>
        <path data-delivery-track pathLength="1" d="{{ $street }}"/>
        <g data-delivery-runner transform="translate(496 84)" stroke="var(--color-ink)" stroke-width="2">
            <rect x="-18" y="-7" width="36" height="14" rx="4" fill="var(--color-brand)"/>
            <rect x="7" y="-4" width="7" height="8" rx="2" fill="var(--color-cyan)" stroke="none"/>
        </g>
        <g data-delivery-parcel transform="translate(523 74)">
            <rect x="-5" y="-5" width="10" height="10" rx="1" fill="#ffdf9a" stroke="var(--color-ink)"/>
            <path d="M0-4V4" stroke="#ba7cf4" stroke-width="2"/>
        </g>
    </svg>
    <span class="delivery-map-label delivery-map-start" aria-hidden="true">TRAIGO</span>
    <span class="delivery-map-label delivery-map-end" aria-hidden="true">Tu puerta</span>
    <figcaption class="sr-only">Ilustración del recorrido de un pedido de TRAIGO hasta tu puerta.</figcaption>
</figure>
