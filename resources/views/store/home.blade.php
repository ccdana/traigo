@use('App\Support\Money')

<x-layouts.store>
    {{-- Portada --}}
    <section class="import-hero" data-import-hero aria-labelledby="hero-title">
        <div class="wrap import-hero-layout">
            <div class="import-hero-copy">
                <h1 id="hero-title">Del mundo<br class="hidden sm:block"> a tus manos.</h1>
                <p>Tomatodos, macetas y juguetes importados. Compra al detalle o por mayor en Cochabamba.</p>
                <div class="import-hero-actions">
                    <a href="{{ $categories->isNotEmpty() ? '#catalogo' : '#por-mayor' }}" class="btn import-primary">{{ $categories->isNotEmpty() ? 'Explorar catálogo' : 'Compra por mayor' }}</a>
                    <a href="#regalos" class="import-text-link">Ver regalos</a>
                </div>
            </div>
            <figure class="import-globe" data-globe-scene>
                <canvas width="600" height="430" data-import-globe aria-hidden="true"></canvas>
                @foreach ([
                    'tomatodos' => ['Tomatodos', 385, 643],
                    'macetas' => ['Macetas', 461, 780],
                    'juguetes' => ['Juguetes', 562, 380],
                ] as $slug => [$label, $width, $height])
                    <div class="orbit-category orbit-{{ $slug }}" data-orbit-category>
                        <img src="{{ asset('brand/escenas/'.$slug.'-objeto.webp') }}" alt="" width="{{ $width }}" height="{{ $height }}" decoding="async">
                        @if ($categories->contains('slug', $slug))
                            <a href="{{ route('store.category', $slug) }}">{{ $label }}</a>
                        @else
                            <span class="orbit-label">{{ $label }}</span>
                        @endif
                    </div>
                @endforeach
                <figcaption class="import-location"><span aria-hidden="true"></span>Cochabamba, Bolivia</figcaption>
            </figure>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <x-store.catalog-tunnel :categories="$categories" />
    @endif

    <x-store.holiday-feature :offer="collect($doors)->first(fn ($door) => $door['card']?->isAvailable())" />

    {{-- Guía de regalos: buscador y filtros sobre todo el catálogo. --}}
    <section id="regalos" class="wrap scroll-mt-4 py-8" aria-labelledby="titulo-regalos" data-catalog>
        <div class="flex flex-wrap items-center justify-between gap-x-5 gap-y-2">
            <h2 id="titulo-regalos" class="section-arrival text-2xl sm:text-3xl" data-scroll-reveal>¿Qué regalo?</h2>
            <a class="text-sm font-semibold text-accent underline underline-offset-4" href="#como-comprar">Cómo comprar</a>
        </div>

        <form action="{{ route('store.home') }}#regalos" method="get" role="search" class="catalog-search" data-catalog-form="{{ route('store.catalog') }}">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            <label for="catalog-q" class="sr-only">Buscar en el catálogo</label>
            <input id="catalog-q" type="search" name="q" value="{{ $filters->search }}" maxlength="60" autocomplete="off" enterkeyhint="search" placeholder="Busca en el catálogo: maceta, tomatodo, muñeca…" data-short-placeholder="Busca en el catálogo">
            @foreach (array_filter(['presupuesto' => $budget, 'para' => $audience]) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <a href="{{ $filters->url(['q' => null]) }}" class="catalog-clear" data-catalog-clear @if ($filters->search === '') hidden @endif>Limpiar <span aria-hidden="true">✕</span></a>
            <button type="submit" class="sr-only">Buscar</button>
        </form>

        <p class="sr-only" role="status" data-catalog-status></p>
        <p class="catalog-error" role="alert" data-catalog-error hidden>No pudimos buscar. Revisa tu conexión y presiona Enter para intentar otra vez.</p>
        <div data-catalog-results>
            @include('store.partials.catalog-results')
        </div>
    </section>

    <x-store.shopping-journey />

    {{-- Calendario de ofertas --}}
    <section id="calendario" class="wrap scroll-mt-4 py-10" aria-labelledby="calendar-title">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="calendar-title" class="section-arrival text-2xl sm:text-3xl" data-scroll-reveal>Una oferta por día</h2>
                <p class="mt-2 text-sm text-muted">Del 1 al 24 de diciembre. Abre las ofertas disponibles.</p>
            </div>
            <div class="calendar-countdown" data-countdown="{{ $countdown['at']->toIso8601String() }}">
                <p>{{ $countdown['label'] }}</p>
                <dl>
                    @foreach (['days' => 'días', 'hours' => 'horas', 'minutes' => 'min', 'seconds' => 'seg'] as $unit => $label)
                        <div><dt>{{ $label }}</dt><dd data-unit="{{ $unit }}">--</dd></div>
                    @endforeach
                </dl>
            </div>
        </header>

        <ol class="offer-calendar mt-5 grid grid-cols-3 gap-px border border-line bg-line sm:grid-cols-6 lg:grid-cols-8">
            @foreach ($doors as $door)
                <li class="relative flex min-h-24 flex-col justify-between gap-1" @if ($door['state'] === 'open' && $door['card']) data-open-door @endif>
                    <span class="font-display text-xl font-bold">{{ $door['day'] }}</span>
                    @if ($door['state'] === 'open' && $door['card'])
                        <a href="{{ route('store.product', $door['card']->slug) }}" class="text-sm leading-snug after:absolute after:inset-0">
                            {{ $door['title'] }}
                            <strong class="block">{{ Money::display($door['card']->priceCents) }}</strong>
                        </a>
                    @else
                        <span class="text-xs text-muted">
                            {{ match ($door['state']) { 'ended' => 'Terminó', 'upcoming' => 'Se abre pronto', default => 'Por anunciar' } }}
                        </span>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Por mayor --}}
    <section id="por-mayor" class="wholesale-band scroll-mt-4" aria-labelledby="wholesale-title">
        <div class="wrap">
            <header>
                <h2 id="wholesale-title">Más llevas, <span>menos pagas</span></h2>
                <a href="{{ route('store.wholesale.show') }}" class="btn cut wholesale-action">Ver precios por mayor <span aria-hidden="true">→</span></a>
            </header>
            @if ($wholesale->isNotEmpty())
                <ul class="wholesale-grid">
                    @foreach ($wholesale as $category)
                        <li>
                            <a class="wholesale-card" href="{{ route('store.category', $category->slug) }}">
                                <div class="wholesale-photo">
                                    @if (in_array($category->slug, ['tomatodos', 'macetas', 'juguetes'], true))
                                        <img src="{{ asset('brand/escenas/'.$category->slug.'.webp') }}" alt="" width="768" height="512" loading="lazy" decoding="async">
                                    @else
                                        <x-store.product-art :category="$category->slug" />
                                    @endif
                                    @if ($category->discount > 0)
                                        <p class="wholesale-sticker">Hasta <strong>−{{ $category->discount }}%</strong></p>
                                    @endif
                                </div>
                                <div class="wholesale-info">
                                    <h3>{{ $category->name }}</h3>
                                    <p class="wholesale-price"><span>por mayor<br> desde</span> <strong>{{ Money::display(Money::toCents($category->price_bs)) }}</strong></p>
                                    <p class="wholesale-minimum">mínimos de {{ $category->min_qty === $category->max_qty ? $category->min_qty : $category->min_qty.' a '.$category->max_qty }} u.</p>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
</x-layouts.store>
