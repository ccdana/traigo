import { playOnEntry } from './scene-motion.js';

const radius = 176;
const center = [302, 212];
const destination = [302, 278];
const trips = [
    { origin: [119, 148], bend: [176, 166], start: .30, angle: -14 },
    { origin: [492, 151], bend: [394, 89], start: .40, angle: 11 },
    { origin: [135, 324], bend: [236, 359], start: .49, angle: -5 },
];
const pointCount = 1220;
const points = Array.from({ length: pointCount }, (_, index) => {
    const latitude = 1 - 2 * (index + .5) / pointCount;
    const ring = Math.sqrt(1 - latitude ** 2);
    const angle = Math.PI * (3 - Math.sqrt(5)) * index;
    const spread = .94 + .06 * Math.sin(49.31 * index);
    return [ring * Math.cos(angle) * spread, latitude * spread, ring * Math.sin(angle) * spread, Math.sin(angle * 2 + latitude * 9)];
});

const clamp = value => Math.min(1, Math.max(0, value));

export function mountImportGlobe(globe) {
    const canvas = globe.querySelector('[data-import-globe]');
    const context = canvas.getContext('2d');
    if (!context) return;

    const products = [...globe.querySelectorAll('[data-orbit-category] img')];
    let violet;
    let cyan;
    let deep;
    let surface;
    let last;
    // El lienzo no sigue solo a las hojas de estilo: se leen los colores del tema.
    const paint = () => {
        const palette = getComputedStyle(globe);
        const color = (name) => palette.getPropertyValue(name).trim();
        violet = color('--globe-dot') || color('--color-brand');
        deep = color('--globe-trail') || color('--color-brand-dark');
        cyan = color('--color-cyan');
        surface = color('--color-art-lilac');
    };
    paint();
    globe.setAttribute('data-canvas-ready', '');
    document.addEventListener('traigo:theme', () => {
        paint();
        if (last) render(...last);
    });

    function dot(x, y, size, color) {
        context.beginPath();
        context.arc(x, y, size, 0, Math.PI * 2);
        context.fillStyle = color;
        context.fill();
    }

    function line(path, color, width) {
        context.beginPath();
        context.moveTo(...path[0]);
        for (const point of path.slice(1)) context.lineTo(...point);
        context.strokeStyle = color;
        context.lineWidth = width;
        context.lineCap = 'round';
        context.stroke();
    }

    function render(progress, still) {
        last = [progress, still];
        context.clearRect(0, 0, canvas.width, canvas.height);
        dot(...center, radius, surface);
        const yaw = .13 + progress * 4.4;
        const sin = Math.sin(yaw);
        const cos = Math.cos(yaw);

        for (const [x, y, z, stripe] of points) {
            const depth = z * cos - x * sin;
            const horizontal = (x * cos + z * sin) * radius;
            const vertical = (-y * .963 + depth * .269) * radius;
            const rim = Math.hypot(horizontal, vertical) / radius;
            if (rim >= 1 || depth < -.55) continue;
            context.globalAlpha = depth < 0 ? .15 + rim * .22 : .27 + rim * .28 + Math.max(0, stripe) * .27;
            dot(center[0] + horizontal, center[1] + vertical, depth < 0 ? 1.1 : 1.1 + rim * .7, stripe > .96 && rim > .75 ? cyan : violet);
        }
        context.globalAlpha = 1;

        for (const [index, trip] of trips.entries()) {
            const phase = still ? 1 : clamp((progress - trip.start) / .40);
            const eased = phase ** 2 * (3 - 2 * phase);
            const float = Math.min(progress, trip.start) * 7 + index * 1.8;
            const origin = [trip.origin[0] + Math.cos(float) * 16, trip.origin[1] + Math.sin(float) * 14];
            const sample = time => origin.map((coordinate, axis) =>
                (1 - time) ** 2 * coordinate + 2 * (1 - time) * time * trip.bend[axis] + time ** 2 * destination[axis]
            );

            if (phase > 0) {
                const trail = Array.from({ length: 23 }, (_, index) => sample(eased * index / 22));
                context.globalAlpha = .55 + (1 - phase) * .35;
                line(trail, deep, 3.3);
                line(trail, cyan, 1.75);
                context.globalAlpha = 1;
                dot(...origin, 3.2, deep);
            }

            const [x, y] = still ? origin : sample(eased);
            const product = products[index];
            product.style.setProperty('--orbit-x', `${100 * x / canvas.width}%`);
            product.style.setProperty('--orbit-y', `${100 * y / canvas.height}%`);
            product.style.setProperty('--orbit-scale', still ? 1 : 1 - .87 * eased);
            product.style.setProperty('--orbit-angle', `${trip.angle + eased * (-22 + index * 16 - trip.angle)}deg`);
            product.style.opacity = still ? 1 : clamp((1 - phase) / .16);
        }

        const arrived = still || progress >= .70;
        dot(...destination, arrived ? 8 : 4, cyan);
        dot(...destination, arrived ? 3.8 : 1.9, deep);

        if (!still && progress >= .89 && progress < 1) {
            const pulse = clamp((progress - .89) / .11);
            context.beginPath();
            context.arc(...destination, 10 + 22 * pulse, 0, Math.PI * 2);
            context.lineWidth = 2.3;
            context.globalAlpha = .85 * (1 - pulse);
            context.strokeStyle = deep;
            context.stroke();
            context.globalAlpha = 1;
        }
    }

    playOnEntry(globe, { threshold: .35, duration: 4600, render });
}
