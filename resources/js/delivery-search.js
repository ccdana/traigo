const DEBOUNCE = 650;
const REQUEST_INTERVAL = 2050;

export function mountDeliverySearch(root, { onSelect, onEdit }) {
    const input = root.querySelector('[data-map-query]');
    const controls = input.closest('.delivery-search');
    const button = root.querySelector('[data-map-search]');
    const results = root.querySelector('[data-map-results]');
    const status = root.querySelector('[data-map-search-status]');
    let options = [];
    let highlighted = -1;
    let timer;
    let inFlight;
    let lastRequestAt = 0;

    function announce(message, state = '') {
        status.textContent = message;
        status.dataset.state = state;
    }

    function cancel() {
        clearTimeout(timer);
        inFlight?.abort();
        inFlight = null;
        options = [];
        highlighted = -1;
        results.hidden = true;
        results.replaceChildren();
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        button.removeAttribute('aria-busy');
        announce('');
    }

    function select(point) {
        input.value = point.label.slice(0, input.maxLength);
        cancel();
        onSelect(point);
    }

    function showResults(points) {
        options = points;
        const nodes = points.map((point, index) => {
            const item = document.createElement('li');
            item.id = `${results.id}-${index}`;
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', 'false');
            const title = document.createElement('strong');
            title.textContent = point.title || point.label;
            item.append(title);
            if (point.detail) {
                const detail = document.createElement('span');
                detail.textContent = point.detail;
                item.append(detail);
            }
            item.addEventListener('mousedown', event => event.preventDefault());
            item.addEventListener('click', () => select(point));
            return item;
        });
        results.replaceChildren(...nodes);
        results.hidden = nodes.length === 0;
        input.setAttribute('aria-expanded', String(nodes.length > 0));
        announce(nodes.length
            ? (nodes.length === 1 ? '1 lugar encontrado.' : `${nodes.length} lugares encontrados.`)
            : 'No encontramos ese lugar. Prueba con una calle, zona o referencia cercana.');
    }

    async function request(query, retried = false) {
        const controller = new AbortController();
        inFlight = controller;
        lastRequestAt = Date.now();
        let timedOut = false;
        const timeout = setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, 12000);
        button.setAttribute('aria-busy', 'true');
        announce('Buscando lugares…');
        try {
            const url = new URL(root.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            });
            if (inFlight !== controller || input.value.trim() !== query) return;
            const retryAfter = Number(response.headers.get('Retry-After'));
            if (response.status === 429 && !retried && retryAfter > 0 && retryAfter <= 3) {
                timer = setTimeout(() => request(query, true), retryAfter * 1000 + 150);
                return;
            }
            if (!response.ok) {
                announce(response.status === 429
                    ? 'Espera un momento para volver a buscar. También puedes marcar el punto en el mapa.'
                    : 'La búsqueda no está disponible. Puedes marcar el punto en el mapa.', 'error');
                return;
            }
            const body = await response.json();
            if (inFlight === controller && input.value.trim() === query) showResults(body.data);
        } catch {
            if (inFlight !== controller) return;
            announce(timedOut
                ? 'La búsqueda tardó demasiado. Puedes marcar el punto en el mapa.'
                : 'No pudimos buscar. Comprueba tu conexión o marca el punto en el mapa.', 'error');
        } finally {
            clearTimeout(timeout);
            if (inFlight === controller) {
                inFlight = null;
                button.removeAttribute('aria-busy');
            }
        }
    }

    function search(immediate = false) {
        cancel();
        const query = input.value.trim();
        if (query.length < 3) {
            if (immediate) announce('Escribe al menos tres caracteres para buscar.', 'error');
            return;
        }
        const delay = Math.max(immediate ? 0 : DEBOUNCE, lastRequestAt + REQUEST_INTERVAL - Date.now());
        timer = setTimeout(() => request(query), delay);
    }

    input.addEventListener('input', () => {
        onEdit();
        search();
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            if (highlighted >= 0) select(options[highlighted]);
            else search(true);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            cancel();
        } else if (options.length && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            results.children[highlighted]?.setAttribute('aria-selected', 'false');
            const step = event.key === 'ArrowDown' ? 1 : -1;
            highlighted = highlighted === -1 && step === -1
                ? options.length - 1
                : (highlighted + step + options.length) % options.length;
            const option = results.children[highlighted];
            option.setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', option.id);
            if (option.offsetTop < results.scrollTop) results.scrollTop = option.offsetTop;
            const bottom = option.offsetTop + option.offsetHeight;
            if (bottom > results.scrollTop + results.clientHeight) results.scrollTop = bottom - results.clientHeight;
        }
    });
    button.addEventListener('click', () => {
        input.focus({ preventScroll: true });
        search(true);
    });
    document.addEventListener('pointerdown', event => {
        if (!controls.contains(event.target)) cancel();
    });
    controls.addEventListener('focusout', event => {
        if (event.relatedTarget && !controls.contains(event.relatedTarget)) cancel();
    });

    return cancel;
}
