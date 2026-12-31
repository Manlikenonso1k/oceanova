import * as THREE from 'three';
import { daylight } from './daylight.js';
import { makeMaterials, makeSky, makeWater } from './materials.js';
import { buildResort, makeBoat, makeDiver } from './resort.js';

// The flight. Each row: share of the scroll, camera, point it looks at, hour of the day.
const FLIGHT = [
    [0.0, [6, 2.3, 104], [2, 5.2, 0], 5.85],
    [0.07, [4, 2.4, 76], [1, 4.6, 0], 6.25],
    [0.14, [1, 2.9, 44], [0, 3.4, 0], 6.9],
    [0.21, [0, 2.4, 21], [0, 2.3, -6], 8.4],
    [0.28, [0, 1.75, 7], [0, 1.9, -10], 9.6],
    [0.34, [0.5, 1.75, -5.4], [-0.5, 1.6, -16], 10.4],
    [0.4, [0.4, 1.8, -14.5], [2.5, 1.9, -25], 11.6],
    [0.46, [5, 2.1, -23.3], [16, 2.3, -27.5], 13.2],
    [0.52, [16.5, 2.3, -27], [32, 2.9, -26.3], 15],
    [0.58, [28.5, 2.2, -26], [41, 2.5, -24.5], 16.4],
    [0.63, [40.5, 2.2, -24], [40.5, 2.3, -10], 17],
    [0.68, [40, 2.2, -11.5], [37, 2.1, 4], 17.4],
    [0.73, [38.6, 2, -1.5], [36, 1.9, 14], 17.8],
    [0.78, [37, 2.1, 12], [18, 1.6, 27], 18.1],
    [0.83, [24, 1.5, 30], [2, 1.9, 37.9], 18.3],
    [0.9, [21.5, 1.6, 31], [0, 1.9, 38.8], 18.5],
    [0.95, [30, 16, 50], [12, 2, 0], 19.2],
    [1.0, [17, 25, 50], [18, 0, -8], 20.2],
];
const DIVE = [0.835, 0.895];

const smooth = (t) => t * t * (3 - 2 * t);
const lerp = THREE.MathUtils.lerp;
const clamp01 = (t) => Math.min(1, Math.max(0, t));

// Curves through every stop, so the camera never cuts or jerks.
const curves = [1, 2].map((column) => new THREE.CatmullRomCurve3(FLIGHT.map((row) => new THREE.Vector3(...row[column])), false, 'centripetal'));

function along(progress) {
    const p = clamp01(progress);
    const i = Math.max(1, FLIGHT.findIndex((row) => row[0] >= p));
    const [a, b] = [FLIGHT[i - 1], FLIGHT[i]];
    const t = (p - a[0]) / (b[0] - a[0]);
    return { u: (i - 1 + t) / (FLIGHT.length - 1), hour: lerp(a[3], b[3], t) };
}

export function createScene(canvas, { small = false } = {}) {
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;
    renderer.shadowMap.autoUpdate = false;

    const scene = new THREE.Scene();
    scene.fog = new THREE.Fog('#ffffff', 60, 520);
    const camera = new THREE.PerspectiveCamera(58, 1, 0.1, 2000);

    const sky = { uZenith: { value: new THREE.Color() }, uHorizon: { value: new THREE.Color() }, uSun: { value: new THREE.Color() }, uSunDir: { value: new THREE.Vector3() }, uStars: { value: 0 }, uTime: { value: 0 }, uSunPower: { value: 1 }, uGlow: { value: 0 } };
    const dome = makeSky(sky);
    scene.add(dome);

    const materials = makeMaterials();
    const lamps = buildResort(scene, materials);

    const sea = new THREE.Mesh(new THREE.PlaneGeometry(1800, 900, 150, 90).rotateX(-Math.PI / 2).translate(0, -1.15, 479), makeWater(sky, { deep: '#0a3a55', shallow: '#3fa9a5', sea: true }));
    sea.renderOrder = 1;
    const pool = new THREE.Mesh(new THREE.PlaneGeometry(12.8, 14.2).rotateX(-Math.PI / 2).translate(0, 0.1, 7.1), makeWater(sky, { deep: '#0c7f9c', shallow: '#53cfd2', sea: false }));
    scene.add(sea, pool);

    const sun = new THREE.DirectionalLight('#fff', 1);
    sun.castShadow = true;
    sun.shadow.mapSize.setScalar(small ? 1024 : 2048);
    Object.assign(sun.shadow.camera, { left: -62, right: 62, top: 62, bottom: -62, near: 10, far: 240 });
    sun.shadow.bias = -0.0006;
    sun.shadow.normalBias = 0.06;
    sun.target.position.set(18, 0, -4);
    const hemi = new THREE.HemisphereLight('#fff', '#8a7a5c', 1);
    scene.add(sun, sun.target, hemi);
    const warm = [[0, 2.8, -10, 16], [38, 3.6, -26, 60], [40, 3.2, -0.5, 45], [0, 3, -3, 22]].map(([x, y, z, power]) => {
        const light = new THREE.PointLight('#ffb871', 0, 30, 1.7);
        light.position.set(x, y, z);
        light.userData.power = power;
        scene.add(light);
        return light;
    });

    const glowGeometry = new THREE.BufferGeometry();
    glowGeometry.setAttribute('position', new THREE.Float32BufferAttribute(lamps.flatMap((l) => l.slice(0, 3)), 3));
    glowGeometry.setAttribute('size', new THREE.Float32BufferAttribute(lamps.map((l) => l[3]), 1));
    const glow = new THREE.ShaderMaterial({
        uniforms: { map: { value: materials.glow }, power: { value: 0 }, height: { value: 700 } }, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending,
        vertexShader: 'attribute float size; uniform float height; void main() { vec4 p = modelViewMatrix * vec4(position, 1.); gl_PointSize = clamp(size * height / max(-p.z, .5), 0., 150.); gl_Position = projectionMatrix * p; }',
        fragmentShader: 'uniform sampler2D map; uniform float power; void main() { gl_FragColor = texture2D(map, gl_PointCoord) * power; }',
    });
    const glows = new THREE.Points(glowGeometry, glow);
    glows.frustumCulled = false;
    glows.renderOrder = 3;
    scene.add(glows);

    const boats = [[16, 62, 0.35], [-22, 74, -0.2], [-8, 118, 2.8], [-46, 58, 0.1], [40, 96, 0.5]].map(([x, z, turn]) => {
        const boat = makeBoat(materials);
        boat.position.set(x, 0, z);
        boat.rotation.y = turn;
        const light = new THREE.Sprite(new THREE.SpriteMaterial({ map: materials.glow, blending: THREE.AdditiveBlending, depthWrite: false, transparent: true }));
        light.position.set(1.6, 1.5, 0);
        light.scale.setScalar(2.2);
        boat.add(light);
        boat.userData = { x, z, light };
        scene.add(boat);
        return boat;
    });

    const diver = makeDiver(materials);
    scene.add(diver);
    const splash = new THREE.Points(new THREE.BufferGeometry(), new THREE.PointsMaterial({ color: '#ffe9d2', size: 0.09, transparent: true, depthWrite: false }));
    const drops = Array.from({ length: 160 }, (_, i) => [Math.cos(i * 2.4) * (0.2 + ((i * 7) % 11) / 9), 1.6 + ((i * 13) % 17) / 7, Math.sin(i * 2.4) * (0.2 + ((i * 5) % 7) / 6)]);
    splash.geometry.setAttribute('position', new THREE.Float32BufferAttribute(new Float32Array(drops.length * 3), 3));
    splash.frustumCulled = false;
    scene.add(splash);

    function dive(progress) {
        const t = clamp01((progress - DIVE[0]) / (DIVE[1] - DIVE[0]));
        const air = clamp01((t - 0.16) / 0.5);
        const bend = Math.sin(Math.PI * clamp01(t / 0.16)) * 0.5;
        diver.visible = progress > 0.7 && air < 1;
        // Off the end of the jetty, over the sea.
        diver.position.set(9, 1.62 - bend * 0.25 + 4.4 * air - 7.3 * air * air, 41.8 + air * 3.6);
        diver.rotation.set(air > 0 ? lerp(0.35, Math.PI * 0.93, smooth(air)) : bend * 0.6, 0, 0);
        diver.userData.arms.rotation.x = air > 0 ? -Math.PI * lerp(0.6, 1, smooth(clamp01(air * 2))) : -bend * 2;
        diver.userData.legs.rotation.x = -Math.sin(Math.PI * clamp01(air * 1.4)) * 0.9 - bend;
        const s = clamp01((t - 0.65) / 0.35);
        splash.visible = s > 0 && s < 1;
        if (splash.visible) {
            const p = splash.geometry.attributes.position;
            drops.forEach(([x, up, z], i) => p.setXYZ(i, 9 + x * s * 1.6, -1.1 + up * s * 2.2 - 5 * s * s, 45.4 + z * s * 1.6));
            p.needsUpdate = true;
            splash.material.opacity = 1 - s;
        }
    }

    let litHour = null;
    function light(hour) {
        if (litHour !== null && Math.abs(hour - litHour) < 0.004) return;
        const day = daylight(hour);
        sky.uZenith.value.copy(day.zenith);
        sky.uHorizon.value.copy(day.horizon);
        sky.uSun.value.copy(day.sun);
        sky.uSunDir.value.copy(day.sunDir);
        sky.uStars.value = day.stars;
        sky.uSunPower.value = day.sunPower;
        sky.uGlow.value = day.lamps;
        scene.fog.color.copy(day.horizon).lerp(day.zenith, 0.15);
        sun.color.copy(day.sun);
        sun.intensity = day.sunPower;
        sun.position.copy(sun.target.position).addScaledVector(day.lightDir, 120);
        hemi.color.copy(day.zenith).lerp(day.horizon, 0.55).lerp(new THREE.Color('#ffffff'), 0.25);
        hemi.intensity = day.sky * 1.5;
        warm.forEach((l) => { l.intensity = l.userData.power * (0.06 + day.lamps); });
        materials.canvas.emissiveIntensity = day.lamps * 0.52;
        materials.window.emissiveIntensity = day.lamps * 0.95;
        glow.uniforms.power.value = 0.16 + day.lamps * 0.84;
        boats.forEach((b) => { b.userData.light.material.opacity = day.lamps; });
        if (litHour === null || Math.abs(hour - litHour) > 0.03) renderer.shadowMap.needsUpdate = true;
        litHour = hour;
    }

    const look = new THREE.Vector3();
    function resize(width, height, ratio) {
        renderer.setPixelRatio(ratio);
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        // Tall phone screens need a wider view to keep the building in the picture.
        camera.fov = camera.aspect < 1 ? 72 : 56;
        camera.updateProjectionMatrix();
        glow.uniforms.height.value = height * ratio * 0.62;
    }

    // `view` replaces the flight path with a camera of its own, for the map.
    function render(progress, seconds, hourOverride = null, view = null) {
        const { u, hour } = along(progress);
        const still = Math.max(0, 1 - Math.abs(progress - 0.34) * 9);
        curves[0].getPoint(u, camera.position);
        camera.position.x += Math.sin(seconds * 0.5) * 0.06 * (1 - still);
        camera.position.y += Math.sin(seconds * 0.7) * 0.05 * (1 - still);
        curves[1].getPoint(u, look);
        if (view) { camera.position.copy(view.position); look.copy(view.look); }
        camera.lookAt(look);
        dome.position.copy(camera.position);
        sky.uTime.value = seconds;
        boats.forEach((b, i) => {
            b.position.y = -0.95 + Math.sin(seconds * 0.9 + i) * 0.12;
            b.rotation.x = Math.sin(seconds * 0.7 + i * 2) * 0.04;
            b.position.x = b.userData.x + Math.sin(seconds * 0.05 + i) * 3;
        });
        dive(progress);
        light(hourOverride ?? hour);
        renderer.render(scene, camera);
        return hourOverride ?? hour;
    }

    return { render, resize, scene, camera, renderer, dispose: () => renderer.dispose() };
}
