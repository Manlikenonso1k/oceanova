import * as THREE from 'three';

// Every texture is drawn here in code, so the scene downloads no images.
export function random(seed) {
    let s = seed;
    return () => {
        s = (s + 0x6d2b79f5) | 0;
        let t = Math.imul(s ^ (s >>> 15), 1 | s);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

function drawn(size, paint, { repeat = true, srgb = true } = {}) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    paint(canvas.getContext('2d'), size, random(size));
    const texture = new THREE.CanvasTexture(canvas);
    if (repeat) texture.wrapS = texture.wrapT = THREE.RepeatWrapping;
    if (srgb) texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    return texture;
}

const grain = (base, spread, dots = 9000) => (c, s, r) => {
    c.fillStyle = `hsl(${base[0]} ${base[1]}% ${base[2]}%)`;
    c.fillRect(0, 0, s, s);
    for (let i = 0; i < dots; i++) {
        c.fillStyle = `hsl(${base[0]} ${base[1]}% ${base[2] + (r() - 0.5) * spread}% / .5)`;
        const w = 1 + r() * 2.5;
        c.fillRect(r() * s, r() * s, w, w);
    }
};

const planks = (hue, sat, light) => (c, s, r) => {
    const rows = 8;
    for (let i = 0; i < rows; i++) {
        const y = (i * s) / rows;
        c.fillStyle = `hsl(${hue + r() * 6} ${sat}% ${light + r() * 8}%)`;
        c.fillRect(0, y, s, s / rows);
        for (let n = 0; n < 26; n++) {
            c.fillStyle = `hsl(${hue} ${sat}% ${light - 8 + r() * 14}% / .35)`;
            c.fillRect(0, y + (r() * s) / rows, s, 1);
        }
        c.fillStyle = 'rgb(15 8 4 / .75)';
        c.fillRect(0, y, s, 2);
    }
};

export function makeMaterials() {
    const std = (options) => new THREE.MeshStandardMaterial({ roughness: 0.85, ...options });

    const leaf = drawn(256, (c, s, r) => {
        for (let i = 0; i < 90; i++) {
            const a = r() * Math.PI * 2;
            const d = Math.sqrt(r()) * s * 0.36;
            c.save();
            c.translate(s / 2 + Math.cos(a) * d, s / 2 + Math.sin(a) * d);
            c.rotate(a + (r() - 0.5) * 1.6);
            c.fillStyle = `hsl(${88 + r() * 34} ${38 + r() * 22}% ${20 + r() * 24}%)`;
            c.beginPath();
            c.ellipse(s * 0.06, 0, s * 0.085, s * 0.024, 0, 0, 7);
            c.fill();
            c.restore();
        }
    }, { repeat: false });

    const paving = drawn(256, (c, s, r) => {
        c.fillStyle = '#5d574d';
        c.fillRect(0, 0, s, s);
        for (let y = 0; y < 4; y++) for (let x = 0; x < 4; x++) {
            c.fillStyle = `hsl(38 ${10 + r() * 8}% ${58 + r() * 12}%)`;
            c.fillRect((x * s) / 4 + 2 + (y % 2) * 32, (y * s) / 4 + 2, s / 4 - 4, s / 4 - 4);
            c.fillRect((x * s) / 4 + 2 + (y % 2) * 32 - s, (y * s) / 4 + 2, s / 4 - 4, s / 4 - 4);
        }
    });

    return {
        plaster: std({ map: drawn(256, grain([42, 18, 88], 8)), roughness: 0.95 }),
        wood: std({ map: drawn(256, planks(24, 46, 27)), roughness: 0.7 }),
        paleWood: std({ map: drawn(256, planks(31, 34, 50)), roughness: 0.75 }),
        paving: std({ map: paving }),
        ground: std({ map: drawn(256, grain([92, 30, 27], 14)), roughness: 1 }),
        sand: std({ map: drawn(256, grain([38, 44, 72], 12)), roughness: 1 }),
        navy: std({ color: '#0f1f45', roughness: 0.9 }),
        gold: std({ color: '#c79a3b', roughness: 0.35, metalness: 0.7 }),
        dark: std({ color: '#241c18', roughness: 0.6 }),
        linen: std({ color: '#f6f2ea', roughness: 0.95, side: THREE.DoubleSide }),
        cushion: std({ color: '#d8c49a', roughness: 1 }),
        glass: new THREE.MeshStandardMaterial({ color: '#9fc4d4', transparent: true, opacity: 0.18, roughness: 0.05, metalness: 0.4, depthWrite: false }),
        // Lit from inside after dark. The scene changes emissiveIntensity.
        canvas: std({ color: '#fbf6ea', emissive: '#ffb765', emissiveIntensity: 0, side: THREE.DoubleSide, roughness: 0.9 }),
        window: std({ color: '#2b3a48', emissive: '#ffc070', emissiveIntensity: 0, roughness: 0.2, metalness: 0.3 }),
        trunk: std({ color: '#7d6a52', roughness: 1 }),
        frond: std({ color: '#4e7d33', side: THREE.DoubleSide, roughness: 0.75, vertexColors: true }),
        leaf: std({ map: leaf, alphaTest: 0.45, side: THREE.DoubleSide, roughness: 0.9 }),
        skin: std({ color: '#5a3825', roughness: 0.8 }),
        sign: new THREE.MeshBasicMaterial({ transparent: true, map: drawn(512, (c, s) => {
            c.scale(1, 5);
            c.fillStyle = '#e0b457';
            c.textAlign = 'center';
            c.textBaseline = 'middle';
            c.font = `600 ${s * 0.115}px Georgia, serif`;
            c.letterSpacing = '9px';
            c.fillText('OCEANOVA', s / 2 + 4, s / 10);
        }, { repeat: false }) }),
        glow: drawn(64, (c, s) => {
            const g = c.createRadialGradient(s / 2, s / 2, 0, s / 2, s / 2, s / 2);
            g.addColorStop(0, 'rgb(255 236 200 / 1)');
            g.addColorStop(0.18, 'rgb(255 196 120 / .6)');
            g.addColorStop(1, 'rgb(255 160 70 / 0)');
            c.fillStyle = g;
            c.fillRect(0, 0, s, s);
        }, { repeat: false }),
    };
}

// The sky is one function, used by the dome and by its reflection in the water.
const SKY = /* glsl */ `
uniform vec3 uZenith, uHorizon, uSun, uSunDir;
uniform float uStars, uTime, uSunPower;
float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
float noise(vec2 p) {
    vec2 i = floor(p), f = fract(p); f = f * f * (3. - 2. * f);
    return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y);
}
float fbm(vec2 p) { float v = 0., a = .5; for (int i = 0; i < 4; i++) { v += a * noise(p); p = p * 2.03 + 7.1; a *= .5; } return v; }
vec3 skyColour(vec3 d, float clouds) {
    float up = max(d.y, 0.);
    vec3 c = mix(uHorizon, uZenith, 1. - pow(1. - min(up * 1.15, 1.), 2.6));
    float s = max(dot(d, uSunDir), 0.);
    float low = 1. - smoothstep(.0, .5, uSunDir.y);
    float shown = smoothstep(-.12, .02, uSunDir.y);
    c += uSun * (pow(s, 7.) * .26 * low + pow(s, 70.) * .5) * shown;
    if (clouds > 0. && d.y > .01) {
        vec2 p = d.xz / (d.y + .16);
        float n = smoothstep(.5, .82, fbm(p * vec2(.75, 1.5) + uTime * .004));
        c = mix(c, mix(uHorizon, uSun, .35) * 1.05, n * .55 * smoothstep(.01, .14, d.y) * (.35 + min(uSunPower, 1.) * .65));
    }
    return c;
}`;

export function makeSky(uniforms) {
    const mesh = new THREE.Mesh(new THREE.SphereGeometry(900, 40, 24), new THREE.ShaderMaterial({
        uniforms, side: THREE.BackSide, depthWrite: false,
        vertexShader: 'varying vec3 vD; void main() { vD = position; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.); }',
        fragmentShader: `${SKY} varying vec3 vD;
        void main() {
            vec3 d = normalize(vD);
            vec3 c = skyColour(d, 1.);
            c += uSun * smoothstep(.99915, .9995, dot(d, uSunDir)) * 3.2 * smoothstep(-.1, 0., uSunDir.y);
            vec2 g = d.xz / (abs(d.y) + .5) * 190.;
            c += step(.9965, hash(floor(g))) * smoothstep(.5, .05, length(fract(g) - .5)) * uStars * smoothstep(.02, .3, d.y);
            gl_FragColor = vec4(c, 1.);
            #include <tonemapping_fragment>
            #include <colorspace_fragment>
        }`,
    }));
    mesh.frustumCulled = false;
    mesh.renderOrder = -1;
    return mesh;
}

export function makeWater(uniforms, { deep, shallow, sea }) {
    return new THREE.ShaderMaterial({
        uniforms: { ...uniforms, uDeep: { value: new THREE.Color(deep) }, uShallow: { value: new THREE.Color(shallow) } },
        transparent: true,
        vertexShader: /* glsl */ `varying vec3 vP; uniform float uTime;
        void main() {
            vec4 w = modelMatrix * vec4(position, 1.);
            ${sea ? 'w.y += sin(w.x * .09 + uTime * .7) * .13 + sin(w.z * .16 - uTime * .9 + w.x * .04) * .16;' : ''}
            vP = w.xyz; gl_Position = projectionMatrix * viewMatrix * w;
        }`,
        fragmentShader: /* glsl */ `${SKY}
        varying vec3 vP; uniform vec3 uDeep, uShallow; uniform float uGlow;
        float ripple(vec2 p) { return fbm(p + uTime * vec2(.16, .22)) + .55 * fbm(p * 2.3 - uTime * vec2(.21, .1)); }
        void main() {
            vec3 toEye = cameraPosition - vP; float far = length(toEye); vec3 v = toEye / far;
            float scale = ${sea ? '.34' : '1.1'}; vec2 p = vP.xz * scale * vec2(.8, 1.4);
            float e = .12, h = ripple(p), calm = ${sea ? '.95' : '.28'} / (1. + far * ${sea ? '.012' : '.03'});
            vec3 n = normalize(vec3((h - ripple(p + vec2(e, 0.))) / e * calm * .5, 1., (h - ripple(p + vec2(0., e))) / e * calm * .5));
            vec3 r = reflect(-v, n); r.y = abs(r.y);
            float f = .03 + .97 * pow(1. - max(dot(n, v), 0.), 5.);
            float day = clamp(uSunPower * .5 - .1, .06, 1.);
            ${sea
        ? `float shore = smoothstep(62., 32., vP.z + sin(vP.x * .2) * 1.2) * step(-160., -abs(vP.x));
            vec3 body = mix(uDeep, uShallow, shore * .8) * mix(vec3(1.), uHorizon * 1.4, .5) * day;`
        : `float tiles = smoothstep(.0, .05, min(abs(fract(vP.x * 1.4) - .5), abs(fract(vP.z * 1.4) - .5)));
            vec3 body = mix(uDeep, uShallow, .62 + h * .3) * (.86 + tiles * .14) * max(day, uGlow * .85);`}
            vec3 c = mix(body, skyColour(r, 0.), clamp(f, 0., .92));
            c += uSun * pow(max(dot(r, uSunDir), 0.), 220.) * 3. * smoothstep(-.06, .06, uSunDir.y);
            ${sea ? `float edge = vP.z + sin(vP.x * .23 + uTime * .25) * .9 + sin(uTime * .45) * 1.1;
            float foam = smoothstep(37.5, 33.5, edge) + smoothstep(.55, .75, sin(edge * .95 + uTime * .8 + fbm(vP.xz * .3) * 3.)) * smoothstep(48., 37., edge) * .7;
            c = mix(c, (uHorizon * .4 + .6) * (.2 + day * .8), clamp(foam * smoothstep(.35, .75, fbm(vP.xz * 1.6 + uTime * .1) + .12), 0., .85));
            c = mix(c, uHorizon, smoothstep(180., 760., far) * .85);` : ''}
            gl_FragColor = vec4(c, ${sea ? 'smoothstep(30., 34., vP.z + sin(vP.x * .23 + uTime * .25) * .9)' : '.96'});
            #include <tonemapping_fragment>
            #include <colorspace_fragment>
        }`,
    });
}
