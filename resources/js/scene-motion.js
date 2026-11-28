const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

export function playOnEntry(element, { threshold, duration, render }) {
    let visibleRatio = 0;
    let played = false;
    let frame = 0;

    function reset() {
        cancelAnimationFrame(frame);
        frame = 0;
        played = false;
        element.removeAttribute('data-playing');
        render?.(reducedMotion.matches ? 1 : 0, reducedMotion.matches);
    }

    function start() {
        if (visibleRatio < threshold || played || reducedMotion.matches || document.hidden) return;

        played = true;
        element.setAttribute('data-playing', '');
        if (!render) return;

        let startedAt;
        function tick(now) {
            startedAt ??= now;
            const progress = Math.min(1, (now - startedAt) / duration);
            render(progress, false);
            frame = progress < 1 ? requestAnimationFrame(tick) : 0;
        }
        frame = requestAnimationFrame(tick);
    }

    const observer = new IntersectionObserver(([entry]) => {
        visibleRatio = entry.isIntersecting ? entry.intersectionRatio : 0;
        if (visibleRatio === 0 && played) reset();
        else start();
    }, { threshold: [0, threshold] });

    function syncMotion() {
        reset();
        start();
    }

    reset();
    observer.observe(element);
    reducedMotion.addEventListener('change', syncMotion);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && frame) reset();
        else start();
    });
}
