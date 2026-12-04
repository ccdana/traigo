{{-- Filtros, cuenta y productos de «¿Qué regalo?». El buscador reemplaza este bloque entero. --}}
@use('App\Services\Store\GiftFilters')
@use('App\Services\Store\StoreCatalog')

@php
    $words = $filters->words();
    $count = $gifts->count();
    $within = match ($budget) {
        null => '',
        250 => ' desde Bs 250',
        default => ' hasta Bs '.$budget,
    };
@endphp

<div class="catalog-filters">
    <div class="catalog-filter-group">
        <p id="gift-budget">Presupuesto</p>
        <ul class="shop-filters" aria-labelledby="gift-budget">
            <li><a @class([$budget === null ? 'chip-active' : 'chip']) @if ($budget === null) aria-current="true" @endif href="{{ $filters->url(['presupuesto' => null]) }}" data-catalog-link data-chip="presupuesto-todos">Todos</a></li>
            @foreach (StoreCatalog::GIFT_BUDGETS as $option)
                <li><a @class([$budget === $option ? 'chip-active' : 'chip']) @if ($budget === $option) aria-current="true" @endif href="{{ $filters->url(['presupuesto' => $option]) }}" data-catalog-link data-chip="presupuesto-{{ $option }}">{{ GiftFilters::budgetLabel($option) }}</a></li>
            @endforeach
        </ul>
    </div>
    @if ($audiences)
        <div class="catalog-filter-group">
            <p id="gift-for">Para quién</p>
            <ul class="shop-filters" aria-labelledby="gift-for">
                <li><a @class([$audience === null ? 'chip-active' : 'chip']) @if ($audience === null) aria-current="true" @endif href="{{ $filters->url(['para' => null]) }}" data-catalog-link data-chip="para-todos">Todos</a></li>
                @foreach ($audiences as $value => $label)
                    <li><a @class([$audience === $value ? 'chip-active' : 'chip']) @if ($audience === $value) aria-current="true" @endif href="{{ $filters->url(['para' => $value]) }}" data-catalog-link data-chip="para-{{ $value }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    <p class="catalog-count" data-catalog-count>
        @if ($filters->search !== '')
            <b>{{ $total }}</b> {{ $total === 1 ? 'producto' : 'productos' }} para «{{ $filters->search }}»{{ $within }}
        @else
            Mostrando <b>{{ $count }}</b> de <b>{{ $total }}</b> {{ $total === 1 ? 'producto' : 'productos' }}{{ $within }}
        @endif
    </p>
</div>

@if ($gifts->isEmpty())
    <div class="catalog-empty">
        <svg viewBox="0 0 24 24" width="46" height="46" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
        @if ($filters->search !== '')
            <h3>No encontramos «{{ $filters->search }}»</h3>
            <p>{{ $budget === null ? 'Revisa la escritura o prueba con otra palabra.' : 'Revisa la escritura o prueba con otro presupuesto.' }}</p>
        @else
            <h3>No hay productos con ese filtro</h3>
            <p>Prueba con otro presupuesto.</p>
        @endif
        <div>
            <a class="btn-primary" href="{{ route('store.home') }}#regalos" data-catalog-link data-catalog-reset>Ver todo el catálogo</a>
            <a class="catalog-empty-link" href="{{ route('store.wholesale.show') }}#cotizacion">Pedir una cotización</a>
        </div>
    </div>
    @if ($suggestions->isNotEmpty())
        <h3 class="catalog-suggestions">Mientras tanto, mira esto</h3>
        <ul class="catalog-grid">
            @foreach ($suggestions as $product)
                <li class="flex min-w-0"><x-store.product-card :product="$product" class="w-full" /></li>
            @endforeach
        </ul>
    @endif
@else
    <ul class="catalog-grid">
        @foreach ($gifts as $product)
            <li class="flex min-w-0"><x-store.product-card :product="$product" :highlight="$words" class="w-full" /></li>
        @endforeach
    </ul>
    @if ($total > $count)
        <p class="catalog-more">
            @if ($filters->shown < GiftFilters::MAX_SHOWN)
                <a class="btn-primary" href="{{ $filters->url(['mostrar' => $filters->shown + GiftFilters::STEP]) }}" data-catalog-link data-catalog-more>Ver más productos</a>
            @else
                <span class="text-sm text-muted">Escribe en el buscador para encontrar el resto.</span>
            @endif
        </p>
    @endif
@endif
