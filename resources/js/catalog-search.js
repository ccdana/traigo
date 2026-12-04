/*
 * Buscador de «¿Qué regalo?»: los resultados cambian debajo mientras se
 * escribe. Sin JavaScript el formulario y los filtros recargan la página.
 * Nada se anima: escribir tiene que sentirse inmediato.
 */
const WAIT = 180;

export function catalogSearch(root) {
    const form = root.querySelector('[data-catalog-form]');
    const input = form.elements.q;
    const clear = form.querySelector('[data-catalog-clear]');
    const results = root.querySelector('[data-catalog-results]');
    const status = root.querySelector('[data-catalog-status]');
    const error = root.querySelector('[data-catalog-error]');
    let timer;
    let request;

    // Los filtros elegidos, sin el texto: ese siempre se lee del buscador.
    let filters = new URLSearchParams(location.search);

    const params = () => {
        const next = new URLSearchParams();
        const search = input.value.trim();
        if (search) next.set('q', search);
        for (const name of ['presupuesto', 'para', 'mostrar']) {
            if (filters.get(name)) next.set(name, filters.get(name));
        }
        return next;
    };

    // Sin esto, un Enter antes de cargar enviaría los filtros viejos.
    const syncForm = () => {
        form.querySelectorAll('input[type="hidden"]').forEach((field) => field.remove());
        for (const name of ['presupuesto', 'para']) {
            if (!filters.get(name)) continue;
            form.append(Object.assign(document.createElement('input'), { type: 'hidden', name, value: filters.get(name) }));
        }
    };

    async function load() {
        clearTimeout(timer);
        request?.abort();
        request = new AbortController();
        const current = request;
        const query = params().toString();
        results.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(`${form.dataset.catalogForm}?${query}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: current.signal,
            });
            if (!response.ok) throw new Error(String(response.status));
            const html = await response.text();
            if (current !== request) return false;

            results.innerHTML = html;
            error.hidden = true;
            status.textContent = results.querySelector('[data-catalog-count]')?.textContent.replace(/\s+/g, ' ').trim() ?? '';
            history.replaceState(history.state, '', `${location.pathname}${query ? `?${query}` : ''}#regalos`);
            return true;
        } catch (reason) {
            if (reason.name !== 'AbortError') error.hidden = false;
            return false;
        } finally {
            if (current === request) results.removeAttribute('aria-busy');
        }
    }

    input.addEventListener('input', () => {
        clear.hidden = input.value === '';
        filters.delete('mostrar');
        clearTimeout(timer);
        timer = setTimeout(load, WAIT);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        load();
        // En el celular el teclado se guarda para ver los resultados.
        if (window.matchMedia('(pointer: coarse)').matches) input.blur();
    });

    clear.addEventListener('click', (event) => {
        event.preventDefault();
        input.value = '';
        clear.hidden = true;
        filters.delete('mostrar');
        input.focus();
        load();
    });

    results.addEventListener('click', async (event) => {
        const link = event.target.closest('a[data-catalog-link]');
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();

        const byKeyboard = event.detail === 0;
        const shown = results.querySelectorAll('.product-card').length;
        const { chip } = link.dataset;
        const more = link.hasAttribute('data-catalog-more');
        const reset = link.hasAttribute('data-catalog-reset');

        if (reset) {
            input.value = '';
            clear.hidden = true;
        }
        filters = new URL(link.href).searchParams;
        syncForm();

        if (!(await load())) {
            if (!error.hidden) location.assign(link.href);
            return;
        }
        // El bloque se reemplazó: el foco vuelve a donde la persona estaba.
        if (chip) results.querySelector(`[data-chip="${CSS.escape(chip)}"]`)?.focus({ preventScroll: true });
        else if (byKeyboard && more) results.querySelectorAll('.product-card h3 a')[shown]?.focus();
        else if (byKeyboard && reset) input.focus();
    });

    const narrow = window.matchMedia('(max-width: 639px)');
    const placeholder = input.placeholder;
    const fit = () => (input.placeholder = narrow.matches ? input.dataset.shortPlaceholder : placeholder);
    narrow.addEventListener('change', fit);
    fit();
}
