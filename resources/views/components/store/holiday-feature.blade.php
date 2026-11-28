@props(['offer' => null])

@use('App\Support\Money')

<section id="navidad" class="holiday-section" aria-labelledby="holiday-heading">
    <div class="wrap holiday-feature">
        <div class="holiday-feature-copy">
            <h2 id="holiday-heading">Regalos de Navidad</h2>
            <p>Consulta las ofertas de diciembre y encuentra ideas para regalar según tu presupuesto.</p>
            <a href="#calendario" class="btn holiday-action">Ver calendario de ofertas</a>
            @if ($offer)
                <a class="holiday-deal" href="{{ route('store.product', $offer['card']->slug) }}">
                    <span class="holiday-day">{{ $offer['day'] }} dic</span>
                    <span class="holiday-deal-copy">
                        <strong>{{ $offer['title'] }}</strong>
                        <span>{{ Money::display($offer['card']->priceCents) }}</span>
                    </span>
                </a>
            @endif
        </div>

        <figure class="holiday-visual" data-holiday-visual>
            <div class="holiday-photo">
                <img src="{{ asset('brand/escenas/regalo.webp') }}" alt="Paquete de regalo con cinta violeta" width="768" height="512" loading="lazy" decoding="async">
                <div class="holiday-snow" aria-hidden="true">
                    <span style="--left:10%;--delay:100ms;--size:4px;--drift:22px"></span>
                    <span style="--left:19%;--delay:250ms;--size:13px;--drift:14px"></span>
                    <span style="--left:29%;--delay:20ms;--size:3px;--drift:-17px"></span>
                    <span style="--left:41%;--delay:340ms;--size:5px;--drift:26px"></span>
                    <span style="--left:49%;--delay:190ms;--size:3px;--drift:12px"></span>
                    <span style="--left:59%;--delay:80ms;--size:4px;--drift:-20px"></span>
                    <span style="--left:67%;--delay:400ms;--size:10px;--drift:16px"></span>
                    <span style="--left:75%;--delay:160ms;--size:3px;--drift:-16px"></span>
                    <span style="--left:87%;--delay:310ms;--size:5px;--drift:14px"></span>
                    <span style="--left:94%;--delay:120ms;--size:4px;--drift:-25px"></span>
                </div>
            </div>
            <figcaption class="holiday-label">1–24 de diciembre</figcaption>
        </figure>
    </div>
</section>
