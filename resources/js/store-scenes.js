import { mountImportGlobe } from './import-globe.js';
import { playOnEntry } from './scene-motion.js';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const clamp = value => Math.min(1, Math.max(0, value));
const hero = document.querySelector('[data-globe-scene]');
const tunnel = document.querySelector('[data-catalog-tunnel]');
const delivery = document.querySelector('[data-delivery-scene]');

// Each scene measures and renders at most once per paint and only near the viewport.
function scrollScene(element, render, margin = '100px 0px') {
    let frame = 0;
    let visible = false;
    function schedule() {
        if (!visible || frame) return;
        frame = requestAnimationFrame(() => {
            frame = 0;
            if (visible) render();
        });
    }
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        schedule();
    }, { rootMargin: margin }).observe(element);
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    reducedMotion.addEventListener('change', schedule);
    return schedule;
}

function mountTunnel(section) {
    const runway = section.querySelector('[data-tunnel-runway]');
    const stage = section.querySelector('[data-tunnel-stage]');
    const frames = [...section.querySelectorAll('[data-tunnel-frame]')];
    const controls = section.querySelector('[data-tunnel-controls]');
    const buttons = [...controls.querySelectorAll('button')];
    const position = controls.querySelector('[data-tunnel-position]');
    const announcement = stage.querySelector('[data-tunnel-announcement]');
    const limitedViewport = window.matchMedia('(max-width: 699px), (max-height: 570px)');
    const last = frames.length - 1;
    let current = 0;
    let mobileStop = 0;
    if (last < 1) return;

    function render() {
        if (reducedMotion.matches) return;
        const fixed = limitedViewport.matches;
        const bounds = runway.getBoundingClientRect();
        const travel = Math.max(1, bounds.height - stage.offsetHeight);
        const stickyTop = fixed ? 0 : Number.parseFloat(getComputedStyle(stage).top);
        const progress = fixed ? mobileStop : clamp((stickyTop - bounds.top) / travel) * last;
        for (const [index, panel] of frames.entries()) {
            const relative = index - progress;
            const distance = Math.abs(relative);
            panel.style.setProperty('--frame-x', `${Math.tanh(relative * 1.2) * 120}%`);
            panel.style.setProperty('--frame-y', `${Math.min(44, distance * 17)}px`);
            panel.style.setProperty('--frame-z', `${-distance * 205}px`);
            panel.style.setProperty('--frame-turn', `${Math.tanh(relative) * -42}deg`);
            panel.style.setProperty('--frame-opacity', Math.max(.14, 1 - distance * .4));
            panel.style.setProperty('--object-lift', clamp(1 - distance * 1.35).toFixed(3));
            panel.style.zIndex = 1000 - Math.min(1000, Math.round(distance * 100));
        }
        current = Math.round(progress);
        position.textContent = `${current + 1} / ${frames.length}`;
        buttons[0].setAttribute('aria-disabled', String(current === 0));
        buttons[1].setAttribute('aria-disabled', String(current === last));
    }

    function syncMotion() {
        section.toggleAttribute('data-cinematic', !reducedMotion.matches);
        controls.hidden = reducedMotion.matches;
        if (!reducedMotion.matches) render();
    }

    buttons.forEach(button => button.addEventListener('click', () => {
        const next = current + Number(button.dataset.tunnelStep);
        if (next < 0 || next > last) return;
        announcement.textContent = `${frames[next].dataset.tunnelFrame}, ${next + 1} de ${frames.length}`;
        if (limitedViewport.matches) {
            mobileStop = next;
            render();
            return;
        }
        const travel = runway.offsetHeight - stage.offsetHeight;
        const stickyTop = Number.parseFloat(getComputedStyle(stage).top);
        window.scrollTo({ top: Math.round(window.scrollY + runway.getBoundingClientRect().top - stickyTop + next / last * travel), behavior: 'smooth' });
    }));
    scrollScene(runway, render);
    limitedViewport.addEventListener('change', render);
    reducedMotion.addEventListener('change', syncMotion);
    syncMotion();
}

function mountDelivery(scene) {
    const track = scene.querySelector('[data-delivery-track]');
    const runner = scene.querySelector('[data-delivery-runner]');
    const parcel = scene.querySelector('[data-delivery-parcel]');
    const length = track.getTotalLength();

    function render(progress) {
        const travel = clamp(progress / .79);
        const offset = length * travel;
        const { x, y } = track.getPointAtLength(offset);
        const ahead = track.getPointAtLength(Math.min(length, offset + 2));
        const behind = track.getPointAtLength(Math.max(0, offset - 2));
        const angle = Math.atan2(ahead.y - behind.y, ahead.x - behind.x) * 180 / Math.PI;
        track.style.strokeDashoffset = 1 - travel;
        runner.setAttribute('transform', `translate(${x} ${y}) rotate(${angle})`);

        const handoff = clamp((progress - .79) / .19);
        parcel.style.opacity = progress >= .79 ? 1 : 0;
        parcel.setAttribute('transform', `translate(${505 + 18 * handoff} ${84 - 10 * handoff})`);
        scene.toggleAttribute('data-delivered', progress >= .98);
    }

    playOnEntry(scene, { threshold: .4, duration: 3550, render });
}

if ('IntersectionObserver' in window) {
    const holiday = document.querySelector('[data-holiday-visual]');
    if (hero) mountImportGlobe(hero);
    if (tunnel) mountTunnel(tunnel);
    if (holiday) playOnEntry(holiday, { threshold: .4 });
    if (delivery) mountDelivery(delivery);
}
