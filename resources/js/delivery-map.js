import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { mountDeliverySearch } from './delivery-search.js';

export function deliveryMap(root) {
    const canvas = root.querySelector('[data-map-canvas]');
    const status = root.querySelector('[data-map-status]');
    const lat = root.querySelector('[name="latitude"]');
    const lng = root.querySelector('[name="longitude"]');
    const delivery = root.closest('[data-delivery-address]');
    const address = delivery.querySelector('[name="address"]');
    const locate = root.querySelector('[data-map-locate]');
    const locateLabel = root.querySelector('[data-map-locate-label]');
    let marker;
    let accuracyCircle;
    let locating = false;
    let pointRevision = 0;
    const hasPoint = () => lat.value !== '' && lng.value !== '' && lat.validity.valid && lng.validity.valid;
    const start = hasPoint() ? [Number(lat.value), Number(lng.value)] : [Number(root.dataset.lat), Number(root.dataset.lng)];
    const map = L.map(canvas, { scrollWheelZoom: false }).setView(start, hasPoint() ? 17 : Number(root.dataset.zoom));
    const attribution = document.createElement('a');
    attribution.href = root.dataset.attributionUrl;
    attribution.textContent = root.dataset.attribution;
    attribution.target = '_blank';
    attribution.rel = 'noopener noreferrer';
    L.tileLayer(root.dataset.tiles, { maxZoom: 19, attribution: attribution.outerHTML }).addTo(map)
        .once('tileerror', () => {
            if (!hasPoint() && !locating) announce('Parte del mapa no cargó. Puedes buscar una dirección o ingresar las coordenadas.', 'error');
        });
    const icon = L.divIcon({
        className: 'delivery-marker', iconSize: [32, 42], iconAnchor: [16, 42],
        html: '<svg viewBox="0 0 32 42" aria-hidden="true"><path d="M16 41C13 36 1 24 1 16a15 15 0 0 1 30 0c0 8-12 20-15 25Z" fill="#5b12f5" stroke="white" stroke-width="2"/><circle cx="16" cy="16" r="5" fill="white"/></svg>',
    });
    function announce(text, state = '') {
        status.textContent = text;
        status.dataset.state = state;
    }

    const cancelSearch = mountDeliverySearch(root, {
        onEdit: () => { pointRevision++; },
        onSelect: point => {
            address.value = point.label.slice(0, 300);
            choose(L.latLng(point.latitude, point.longitude), true);
        },
    });

    function showAccuracy(point, accuracy) {
        accuracyCircle?.remove();
        accuracyCircle = L.circle(point, {
            radius: accuracy, color: '#5f11fa', fillOpacity: .10, weight: 1.5, interactive: false,
        }).addTo(map);
        map.fitBounds(accuracyCircle.getBounds(), { padding: [24, 24], maxZoom: 17, animate: false });
    }

    function choose(point, pan = false, accuracy = 0) {
        pointRevision++;
        cancelSearch();
        accuracyCircle?.remove();
        accuracyCircle = null;
        point = point.wrap();
        lat.value = point.lat.toFixed(7);
        lng.value = point.lng.toFixed(7);
        if (!marker) {
            marker = L.marker(point, { icon, draggable: true, alt: 'Punto de entrega; arrastra para ajustar' }).addTo(map);
            marker.on('dragend', () => choose(marker.getLatLng()));
        } else marker.setLatLng(point);
        if (accuracy > 25) showAccuracy(point, accuracy);
        else if (pan) map.setView(point, 17, { animate: false });

        if (accuracy > 0) {
            announce(`Ubicación aproximada (${Math.round(accuracy)} m de precisión). Ajusta el marcador hasta tu puerta.`, 'selected');
        } else {
            announce('Punto de entrega marcado. Confirma que coincida con tu dirección.', 'selected');
        }
    }

    map.on('click', event => choose(event.latlng));
    if (hasPoint()) choose(L.latLng(start));
    for (const input of [lat, lng]) input.addEventListener('change', () => {
        if (hasPoint()) choose(L.latLng(Number(lat.value), Number(lng.value)), true);
    });

    locate.addEventListener('click', () => {
        if (locating) return;
        cancelSearch();
        if (!window.isSecureContext) {
            announce('La ubicación del dispositivo requiere HTTPS. En esta página puedes buscar o marcar el punto en el mapa.', 'error');
            return;
        }
        if (!navigator.geolocation) {
            announce('Este navegador no ofrece acceso a tu ubicación. Puedes buscar o marcar el punto en el mapa.', 'error');
            return;
        }

        const revision = pointRevision;
        locating = true;
        locate.disabled = true;
        locateLabel.textContent = 'Ubicándote…';
        announce('Buscando tu ubicación. Si el navegador te pregunta, elige Permitir.');

        function finish() {
            locating = false;
            locate.disabled = delivery.hidden;
            locateLabel.textContent = 'Usar mi ubicación';
            return !delivery.hidden && revision === pointRevision;
        }

        function usePosition({ coords }) {
            if (!finish()) return;
            const point = L.latLng(coords.latitude, coords.longitude);
            if (coords.accuracy > 1500) {
                if (!hasPoint()) showAccuracy(point, coords.accuracy);
                announce('La señal es demasiado imprecisa para marcar la entrega. Acerca el mapa o busca tu dirección.', 'error');
                return;
            }
            choose(point, true, coords.accuracy);
        }

        function unavailable(error) {
            if (!finish()) return;
            const reason = {
                1: 'El permiso de ubicación está bloqueado. Permítelo en los ajustes del sitio y vuelve a intentar.',
                2: 'Tu dispositivo no pudo calcular la ubicación. Revisa que la ubicación del sistema esté activada.',
                3: 'El navegador tardó demasiado en localizarte. Comprueba tu conexión y vuelve a intentar.',
            }[error.code] || 'Tu dispositivo no pudo compartir la ubicación.';
            announce(`${reason} También puedes buscar o marcar el punto.`, 'error');
        }

        function refine(firstPosition = null) {
            if (delivery.hidden || revision !== pointRevision) { finish(); return; }
            announce('Buscando una ubicación más precisa…');
            navigator.geolocation.getCurrentPosition(
                next => usePosition(!firstPosition || next.coords.accuracy < firstPosition.coords.accuracy ? next : firstPosition),
                error => firstPosition && error.code !== 1 ? usePosition(firstPosition) : unavailable(error),
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
            );
        }

        navigator.geolocation.getCurrentPosition(
            position => position.coords.accuracy > 200 ? refine(position) : usePosition(position),
            error => error.code === 1 ? unavailable(error) : refine(),
            { enableHighAccuracy: false, timeout: 6500, maximumAge: 60000 },
        );
    });

    return () => {
        locate.disabled = locating;
        map.invalidateSize();
    };
}
