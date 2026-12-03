@props(['lastLocation' => null])

<div class="mt-4 space-y-3" data-delivery-map
     data-tiles="{{ config('delivery-map.tiles_url') }}"
     data-attribution="{{ config('delivery-map.attribution') }}"
     data-attribution-url="{{ config('delivery-map.attribution_url') }}"
     data-lat="{{ config('delivery-map.latitude') }}" data-lng="{{ config('delivery-map.longitude') }}"
     data-zoom="{{ config('delivery-map.zoom') }}" data-search-url="{{ route('store.delivery.search') }}">
    <div class="delivery-map-panel">
        <h3 class="text-lg">Punto de entrega</h3>
        <p class="text-sm text-muted" id="delivery-map-instructions">Busca un lugar o toca el mapa. Después, arrastra el marcador hasta tu puerta.</p>
        <div class="delivery-search">
            <label for="delivery-map-query" class="block text-sm font-semibold">Buscar en el mapa</label>
            <div class="delivery-search-row">
                <input id="delivery-map-query" type="search" role="combobox" aria-autocomplete="list" aria-expanded="false"
                    aria-controls="delivery-map-results" aria-describedby="delivery-map-instructions"
                    autocomplete="off" maxlength="200" placeholder="Calle, zona o lugar" class="field delivery-search-input" data-map-query>
                <button type="button" class="delivery-map-button delivery-map-search-button" data-map-search>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4" stroke-linecap="round"/>
                    </svg>
                    Buscar
                </button>
            </div>
            <ul id="delivery-map-results" data-map-results class="delivery-search-results" role="listbox" aria-label="Lugares encontrados" hidden></ul>
        </div>
        <p data-map-search-status role="status" class="delivery-map-status delivery-search-status"></p>
        <div class="delivery-map-actions">
            <button type="button" class="delivery-map-button delivery-map-locate" data-map-locate>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2.5"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/>
                </svg>
                <span data-map-locate-label>Usar mi ubicación</span>
            </button>
        </div>
        <div data-map-canvas class="delivery-map" role="region" aria-label="Mapa del punto de entrega"></div>
        <p data-map-status role="status" tabindex="-1" class="delivery-map-status">El mapa comienza en Cochabamba. Elige el punto de entrega.</p>
    </div>
    <details data-map-coordinates class="text-sm text-muted" @if ($errors->hasAny(['latitude', 'longitude'])) open @endif>
        <summary class="cursor-pointer">Ver o ingresar coordenadas</summary>
        <div class="mt-2 grid grid-cols-2 gap-3">
            <div><label for="latitude">Latitud</label><input class="field" id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $lastLocation?->latitude) }}"></div>
            <div><label for="longitude">Longitud</label><input class="field" id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $lastLocation?->longitude) }}"></div>
        </div>
    </details>
    <noscript><p class="text-sm">Activa JavaScript para elegir el punto en el mapa, o ingresa sus coordenadas en la opción anterior.</p></noscript>
    <p class="text-xs text-muted">Enviamos lo que escribes en el buscador al servicio de mapas para obtener sugerencias. Solicitamos tu ubicación solo si eliges usarla.</p>
</div>
