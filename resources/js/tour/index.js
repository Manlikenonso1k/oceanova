import { createScene } from './scene.js';

const clock = (hour) => {
    const minutes = Math.round((((hour % 24) + 24) % 24) * 12) * 5;
    const h = Math.floor(minutes / 60) % 24;
    return `${h % 12 || 12}:${String(minutes % 60).padStart(2, '0')}${h < 12 ? 'am' : 'pm'}`;
};

/** Runs the flight. Scrolling is the throttle: down flies on, up flies back. */
export function startTour(section) {
    const canvas = section.querySelector('canvas');
    const stage = section.querySelector('.tour-stage');
    const chapters = [...section.querySelectorAll('.chapter')].map((el) => ({ el, from: +el.dataset.from, to: +el.dataset.to }));
    const dial = section.querySelector('[data-hour]');
    const label = section.querySelector('[data-clock]');
    const play = section.querySelector('[data-play]');
    const small = Math.min(innerWidth, innerHeight) < 600;
    const view = createScene(canvas, { small });

    let ratio = Math.min(devicePixelRatio, small ? 1.4 : 1.6);
    let position = null;
    let hour = null; // Set while the visitor holds the time of day.
    let onScreen = true;
    let playing = false;
    let last = 0;
    let slow = 0;
    const began = performance.now();

    section.classList.add('is-live');
    const wanted = () => Math.min(1, Math.max(0, -section.getBoundingClientRect().top / (section.offsetHeight - innerHeight)));
    const resize = () => view.resize(stage.clientWidth, stage.clientHeight, ratio);
    const stop = () => {
        playing = false;
        play.setAttribute('aria-pressed', 'false');
        play.textContent = 'Take the tour';
    };

    function frame(now) {
        if (!onScreen || document.hidden) { last = 0; return; }
        requestAnimationFrame(frame);
        const dt = Math.min(0.1, (now - last) / 1000 || 0.016);
        last = now;

        if (playing) {
            scrollBy({ top: ((section.offsetHeight - innerHeight) / 62) * dt + 0.01, behavior: 'instant' });
            if (wanted() >= 0.999) stop();
        }

        const target = wanted();
        const before = position;
        position = position === null ? target : position + (target - position) * (1 - Math.exp(-dt * 4.5));
        // Moving on hands the clock back to the flight.
        if (hour !== null && before !== null && Math.abs(target - hour.at) > 0.02) hour = null;

        const shown = view.render(position, (now - began) / 1000, hour?.value ?? null);
        if (document.activeElement !== dial || hour === null) dial.value = shown;
        const text = clock(shown);
        if (label.textContent !== text) { label.textContent = text; dial.setAttribute('aria-valuetext', text); }
        for (const { el, from, to } of chapters) {
            const active = position >= from && position <= to;
            if (el.classList.contains('is-active') !== active) { el.classList.toggle('is-active', active); el.inert = !active; }
        }

        // Older phones: lower the sharpness before the flight gets jerky.
        slow = dt > 0.036 ? slow + 1 : Math.max(0, slow - 2);
        if (slow > 45 && ratio > 0.8) { ratio = Math.max(0.75, ratio * 0.8); slow = 0; resize(); }
    }

    const wake = () => requestAnimationFrame(frame);
    new IntersectionObserver(([entry]) => {
        const was = onScreen;
        onScreen = entry.isIntersecting;
        if (onScreen && !was) wake();
    }).observe(section);
    document.addEventListener('visibilitychange', () => !document.hidden && wake());
    addEventListener('resize', resize);
    canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); onScreen = false; section.classList.remove('is-live'); });

    dial.addEventListener('input', () => { hour = { value: +dial.value, at: wanted() }; });
    play.addEventListener('click', () => {
        if (playing) return stop();
        playing = true;
        play.setAttribute('aria-pressed', 'true');
        play.textContent = 'Stop the tour';
        if (wanted() > 0.98) scrollTo({ top: section.offsetTop, behavior: 'instant' });
    });
    for (const type of ['wheel', 'touchstart', 'keydown']) addEventListener(type, (e) => playing && !section.querySelector('.tour-controls').contains(e.target) && stop(), { passive: true });

    chapters.forEach(({ el }) => { el.inert = true; });
    resize();
    wake();
}
