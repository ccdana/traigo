/*
 * Cajas para subir fotos. El archivo siempre viaja en el formulario normal:
 * aquí solo se muestra, se revisa antes de gastar la conexión y se recibe
 * arrastrado. El servidor vuelve a revisarlo todo.
 */
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const size = (bytes) => bytes >= 1048576
    ? `${(bytes / 1048576).toLocaleString('es-BO', { maximumFractionDigits: 1 })} MB`
    : `${Math.max(1, Math.round(bytes / 1024))} KB`;

const measure = (url) => new Promise((resolve, reject) => {
    const image = new Image();
    image.onload = () => resolve([image.naturalWidth, image.naturalHeight]);
    image.onerror = reject;
    image.src = url;
});

/** Devuelve [título, explicación] si la foto no sirve. */
async function problem(file, url, { maxKb, minSide, maxSide }) {
    if (!TYPES.includes(file.type)) return ['Ese archivo no sirve', 'Usa una foto JPG, PNG o WEBP.'];
    if (file.size > maxKb * 1024) {
        return [`Esa foto pesa ${size(file.size)}`, `El máximo es ${maxKb / 1024} MB. Prueba con una captura de pantalla.`];
    }
    let sides;
    try {
        sides = await measure(url);
    } catch {
        return ['No pudimos abrir esa foto', 'Puede estar dañada. Elige otra.'];
    }
    if ((minSide && Math.min(...sides) < minSide) || (maxSide && Math.max(...sides) > maxSide)) {
        return [`Esa foto mide ${sides[0]} × ${sides[1]}`, `Cada lado debe medir entre ${minSide} y ${maxSide} píxeles.`];
    }
    return null;
}

export function upload(root) {
    const input = root.querySelector('[data-upload-input]');
    const form = input.form;
    const auto = root.hasAttribute('data-auto');
    const limits = {
        maxKb: Number(root.dataset.maxKb),
        minSide: Number(root.dataset.minSide || 0),
        maxSide: Number(root.dataset.maxSide || 0),
    };
    let url;
    let latest = 0;
    let before = 'empty';

    const show = (state) => (root.dataset.state = state);
    const fill = (selector, text) => root.querySelectorAll(selector).forEach((element) => (element.textContent = text));

    const forget = () => {
        if (url) URL.revokeObjectURL(url);
        url = undefined;
        root.querySelectorAll('[data-upload-preview]').forEach((image) => image.removeAttribute('src'));
    };

    const reset = () => {
        latest += 1;
        input.value = '';
        forget();
        show('empty');
    };

    async function take() {
        const turn = ++latest;
        const file = input.files[0];
        forget();
        if (!file) return show('empty');

        url = URL.createObjectURL(file);
        show('empty');
        const found = await problem(file, url, limits);
        if (turn !== latest) return;

        if (found) {
            input.value = '';
            forget();
            fill('[data-upload-error-title]', found[0]);
            fill('[data-upload-error-text]', found[1]);
            return show('error');
        }

        root.querySelectorAll('[data-upload-preview]').forEach((image) => (image.src = url));
        fill('[data-upload-name]', file.name);
        fill('[data-upload-meta]', `${size(file.size)} · ${file.type.split('/')[1].replace('jpeg', 'jpg').toUpperCase()}`);
        show('chosen');
        // Las fotos de producto se suben al elegirlas: es un paso menos.
        if (auto) form.requestSubmit();
    }

    input.addEventListener('change', take);
    root.querySelectorAll('[data-upload-change]').forEach((button) => button.addEventListener('click', () => input.click()));
    root.querySelectorAll('[data-upload-remove]').forEach((button) => button.addEventListener('click', () => {
        reset();
        input.focus();
    }));

    const carriesFiles = (event) => event.dataTransfer?.types.includes('Files');

    for (const type of ['dragenter', 'dragover']) {
        root.addEventListener(type, (event) => {
            if (!carriesFiles(event) || root.dataset.state === 'busy') return;
            event.preventDefault();
            if (root.dataset.state !== 'over') before = root.dataset.state;
            show('over');
        });
    }
    root.addEventListener('dragleave', (event) => {
        if (root.dataset.state === 'over' && !root.contains(event.relatedTarget)) show(before);
    });
    root.addEventListener('drop', (event) => {
        if (!carriesFiles(event) || root.dataset.state === 'busy') return;
        event.preventDefault();
        const file = event.dataTransfer.files[0];
        if (!file) return show(before);
        // Una foto a la vez.
        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;
        take();
    });

    form.addEventListener('submit', (event) => {
        // Después de recoger los datos del formulario.
        if (!event.defaultPrevented && input.files.length) setTimeout(() => show('busy'));
    });
    // Al volver con «Atrás» la página puede venir tal como quedó al enviar.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted || root.dataset.state !== 'busy') return;
        if (auto) reset();
        else show('chosen');
    });

    root.setAttribute('data-enhanced', '');
}

export function uploads(elements) {
    elements.forEach(upload);
    // Soltar fuera de la caja no debe reemplazar la página por la foto.
    for (const type of ['dragover', 'drop']) {
        window.addEventListener(type, (event) => {
            if (!event.defaultPrevented && event.dataTransfer?.types.includes('Files')) event.preventDefault();
        });
    }
}
