/*
 * Botón de modo oscuro. Mientras la persona no elija, manda el sistema; lo
 * elegido se recuerda en este navegador.
 */
const KEY = 'traigo-theme';
const root = document.documentElement;
const buttons = document.querySelectorAll('[data-theme-toggle]');
const system = window.matchMedia('(prefers-color-scheme: dark)');

const stored = () => {
    try {
        const theme = localStorage.getItem(KEY);
        return theme === 'dark' || theme === 'light' ? theme : null;
    } catch {
        return null;
    }
};

function sync() {
    const dark = root.dataset.theme === 'dark';
    buttons.forEach((button) => {
        button.setAttribute('aria-pressed', String(dark));
        button.title = dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro';
    });
}

function apply(theme) {
    root.setAttribute('data-theme-switching', '');
    root.dataset.theme = theme;
    sync();
    // El globo se dibuja en un lienzo: hay que avisarle.
    document.dispatchEvent(new CustomEvent('traigo:theme'));
    requestAnimationFrame(() => requestAnimationFrame(() => root.removeAttribute('data-theme-switching')));
}

buttons.forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', () => {
        const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem(KEY, theme); } catch { /* Sin almacenamiento dura hasta salir de la página. */ }
        apply(theme);
    });
});

const follow = () => apply(stored() ?? (system.matches ? 'dark' : 'light'));
system.addEventListener('change', () => { if (!stored()) follow(); });
window.addEventListener('storage', (event) => { if (event.key === KEY) follow(); });
// Al volver con «Atrás», la página guardada puede traer el tema anterior.
window.addEventListener('pageshow', (event) => { if (event.persisted) follow(); });
sync();
