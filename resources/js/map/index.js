import { Vector3 } from 'three';
import { createScene } from '../tour/scene.js';

const MIDDLE = new Vector3(19, 1, 4);
const DAY = 9.5;
const NIGHT = 20.2;
const clamp = (n, low, high) => Math.min(high, Math.max(low, n));

/** The resort as a model you can turn. Markers are normal links laid over it. */
export function startMap(root) {
    const canvas = root.querySelector('canvas');
    const stage = root.querySelector('.map-stage');
    const small = Math.min(innerWidth, innerHeight) < 600;
    const scene = createScene(canvas, { small });
    const markers = [...root.querySelectorAll('[data-at]')].map((el) => ({ el, at: new Vector3(...el.dataset.at.split(',').map(Number)) }));
    const night = root.querySelector('[data-night]');

    // The land behind the resort has no detail, so the view stays on the sea side.
    const goal = { yaw: 0.35, pitch: 0.5, far: innerWidth < 700 ? 88 : 66 };
    const now = { yaw: 0.9, pitch: 0.72, far: goal.far + 26, hour: DAY };
    const view = { position: new Vector3(), look: MIDDLE };
    const spot = new Vector3();
    let isNight = false;
    let onScreen = true;
    let last = 0;
    let ratio = Math.min(devicePixelRatio, small ? 1.4 : 1.6);
    let slow = 0;

    root.classList.add('is-live');
    const resize = () => scene.resize(stage.clientWidth, stage.clientHeight, ratio);
    const turn = (by) => { goal.yaw = clamp(goal.yaw + by, -1.15, 1.15); };
    const zoom = (by) => { goal.far = clamp(goal.far + by, 38, 105); };

    function frame(time) {
        if (!onScreen || document.hidden) { last = 0; return; }
        requestAnimationFrame(frame);
        const dt = Math.min(0.1, (time - last) / 1000 || 0.016);
        last = time;
        const ease = 1 - Math.exp(-dt * 5);
        for (const key of ['yaw', 'pitch', 'far']) now[key] += (goal[key] - now[key]) * ease;
        now.hour += ((isNight ? NIGHT : DAY) - now.hour) * (1 - Math.exp(-dt * 1.8));

        const flat = Math.cos(now.pitch) * now.far;
        view.position.set(MIDDLE.x + Math.sin(now.yaw) * flat, Math.sin(now.pitch) * now.far, MIDDLE.z + Math.cos(now.yaw) * flat);
        scene.render(0.5, time / 1000, now.hour, view);

        for (const { el, at } of markers) {
            spot.copy(at).project(scene.camera);
            const seen = Math.abs(spot.x) < 0.96 && Math.abs(spot.y) < 0.94;
            el.style.transform = `translate(${((spot.x + 1) / 2) * stage.clientWidth}px, ${((1 - spot.y) / 2) * stage.clientHeight}px)`;
            el.style.visibility = seen ? 'visible' : 'hidden';
        }
        slow = dt > 0.036 ? slow + 1 : Math.max(0, slow - 2);
        if (slow > 45 && ratio > 0.8) { ratio = Math.max(0.75, ratio * 0.8); slow = 0; resize(); }
    }
    const wake = () => requestAnimationFrame(frame);

    // Sideways drags turn the model. Up and down on a phone still scrolls the page.
    let from = null;
    canvas.addEventListener('pointerdown', (e) => { from = { x: e.clientX, y: e.clientY }; canvas.setPointerCapture(e.pointerId); });
    canvas.addEventListener('pointermove', (e) => {
        if (!from) return;
        turn((from.x - e.clientX) * 0.005);
        if (e.pointerType === 'mouse') goal.pitch = clamp(goal.pitch + (e.clientY - from.y) * 0.003, 0.2, 1.05);
        from = { x: e.clientX, y: e.clientY };
    });
    for (const type of ['pointerup', 'pointercancel']) canvas.addEventListener(type, () => { from = null; });

    const actions = { left: () => turn(-0.35), right: () => turn(0.35), in: () => zoom(-14), out: () => zoom(14) };
    root.querySelectorAll('[data-do]').forEach((button) => button.addEventListener('click', actions[button.dataset.do]));
    night.addEventListener('click', () => {
        isNight = !isNight;
        night.setAttribute('aria-pressed', isNight);
        night.textContent = isNight ? 'See it by day' : 'See it at night';
    });

    new IntersectionObserver(([entry]) => {
        const was = onScreen;
        onScreen = entry.isIntersecting;
        if (onScreen && !was) wake();
    }).observe(stage);
    document.addEventListener('visibilitychange', () => !document.hidden && wake());
    addEventListener('resize', resize);
    canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); onScreen = false; root.classList.remove('is-live'); });
    resize();
    wake();
}
