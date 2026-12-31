import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { random } from './materials.js';

const { PI, sin, cos, abs, max, min } = Math;

// Metres. The sea is south (+z), the waterline is near z = 32.
export const groundHeight = (x, z) => {
    const t = min(1, max(0, (z - 19) / 40));
    return -5.2 * t * t * (3 - 2 * t) + (z > 19 && z < 34 ? sin(x * 0.4 + z) * 0.05 : 0);
};

/** Collects simple shapes and joins them, so the whole resort is a few draw calls. */
class Parts {
    constructor() { this.byMaterial = new Map(); }

    add(material, geometry) {
        const g = geometry.index ? geometry.toNonIndexed() : geometry;
        for (const name of Object.keys(g.attributes)) if (!['position', 'normal', 'uv', ...(material === 'frond' ? ['color'] : [])].includes(name)) g.deleteAttribute(name);
        if (!this.byMaterial.has(material)) this.byMaterial.set(material, []);
        this.byMaterial.get(material).push(g);
        return this;
    }

    /** A box from its middle bottom. The texture keeps its real size on every side. */
    box(material, w, h, d, x, y, z, turn = 0, tile = 2) {
        const g = new THREE.BoxGeometry(w, h, d);
        const uv = g.attributes.uv;
        const sides = [[d, h], [d, h], [w, d], [w, d], [w, h], [w, h]];
        for (let i = 0; i < uv.count; i++) {
            const [a, b] = sides[Math.floor(i / 4)];
            uv.setXY(i, (uv.getX(i) * a) / tile, (uv.getY(i) * b) / tile);
        }
        g.translate(0, h / 2, 0).rotateY(turn).translate(x, y, z);
        return this.add(material, g);
    }

    pole(material, r1, r2, h, x, y, z, sides = 10) {
        return this.add(material, new THREE.CylinderGeometry(r1, r2, h, sides).translate(x, y + h / 2, z));
    }

    into(scene, materials) {
        for (const [name, list] of this.byMaterial) {
            const mesh = new THREE.Mesh(mergeGeometries(list), materials[name]);
            mesh.castShadow = !['glass', 'sand', 'ground', 'paving'].includes(name);
            mesh.receiveShadow = name !== 'glass';
            if (name === 'glass') mesh.renderOrder = 2;
            scene.add(mesh);
        }
    }
}

function terrain(material, width, z0, z1, tile, cut) {
    const nz = 40;
    const g = new THREE.PlaneGeometry(width, z1 - z0, 80, nz).rotateX(-PI / 2).translate(0, 0, (z0 + z1) / 2);
    const p = g.attributes.position;
    for (let i = 0; i < p.count; i++) {
        p.setY(i, groundHeight(p.getX(i), p.getZ(i)) - cut);
        g.attributes.uv.setXY(i, p.getX(i) / tile, p.getZ(i) / tile);
    }
    g.computeVertexNormals();
    const mesh = new THREE.Mesh(g, material);
    mesh.receiveShadow = true;
    return mesh;
}

/** One palm crown and trunk, repeated with instancing. */
function palmGeometry(seed) {
    const r = random(seed);
    const lean = 0.7 + r() * 0.9;
    const height = 7.5;
    const trunk = new THREE.CylinderGeometry(0.13, 0.24, height, 7, 8).translate(0, height / 2, 0);
    const p = trunk.attributes.position;
    for (let i = 0; i < p.count; i++) p.setX(i, p.getX(i) + lean * (p.getY(i) / height) ** 2);
    trunk.computeVertexNormals();

    const pos = [];
    const col = [];
    const tint = (v) => col.push(...v, ...v, ...v);
    const fronds = 15;
    for (let f = 0; f < fronds; f++) {
        const a = (f / fronds) * PI * 2 + r() * 0.3;
        const rise = 0.95 - (f % 3) * 0.55 + r() * 0.15;
        const len = 3.4 + r() * 0.8;
        const at = (t) => {
            const out = len * (t - 0.13 * t * t);
            return new THREE.Vector3(lean + cos(a) * out, height + sin(rise) * len * t * 0.75 - 2.9 * t * t * (1.1 - rise * 0.3), sin(a) * out);
        };
        const side = new THREE.Vector3(-sin(a), 0, cos(a));
        const steps = 17;
        for (let s = 1; s <= steps; s++) {
            const t = s / steps;
            const base = at(t - 0.02);
            const base2 = at(min(1, t + 0.035));
            const span = 0.82 * sin(PI * (0.12 + t * 0.83)) + 0.08;
            const shade = 0.72 + r() * 0.5;
            for (const dir of [-1, 1]) {
                const tip = at(min(1, t + 0.13)).addScaledVector(side, dir * span);
                tip.y -= span * (0.35 + r() * 0.25);
                pos.push(...base.toArray(), ...base2.toArray(), ...tip.toArray());
                tint([shade, shade * (0.95 + r() * 0.1), shade * 0.8]);
            }
        }
    }
    const crown = new THREE.BufferGeometry();
    crown.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
    crown.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
    crown.computeVertexNormals();
    // Fronds lit like one soft shape, not like broken glass.
    const n = crown.attributes.normal;
    for (let i = 0; i < n.count; i++) {
        const v = new THREE.Vector3(pos[i * 3] - lean, 2.2, pos[i * 3 + 2]).normalize();
        n.setXYZ(i, v.x, v.y, v.z);
    }
    return [trunk, crown];
}

function shrubGeometry(seed) {
    const r = random(seed);
    const cards = [];
    for (let i = 0; i < 13; i++) {
        const s = 1.1 + r() * 0.8;
        const g = new THREE.PlaneGeometry(s, s);
        g.rotateZ(r() * 6).rotateX((r() - 0.5) * 1.6).rotateY(r() * 6);
        const a = r() * 6.3;
        const d = 0.25 + r() * 0.65;
        g.translate(cos(a) * d, 0.35 + r() * 0.95, sin(a) * d);
        cards.push(g);
    }
    const g = mergeGeometries(cards);
    const p = g.attributes.position;
    for (let i = 0; i < p.count; i++) {
        const v = new THREE.Vector3(p.getX(i), p.getY(i) + 0.25, p.getZ(i)).normalize();
        g.attributes.normal.setXYZ(i, v.x, v.y, v.z);
    }
    return g;
}

function scatter(scene, geometries, materials, spots, shadow = true) {
    const dummy = new THREE.Object3D();
    const tone = new THREE.Color();
    const r = random(spots.length);
    geometries.forEach((geometry, part) => {
        const mesh = new THREE.InstancedMesh(geometry, materials[part], spots.length);
        spots.forEach(([x, z, s, squash = 1], i) => {
            dummy.position.set(x, groundHeight(x, z) - 0.05, z);
            dummy.rotation.set(0, (x * 7.3 + z * 3.1) % 6.28, 0);
            dummy.scale.set(s, s * squash, s);
            dummy.updateMatrix();
            mesh.setMatrixAt(i, dummy.matrix);
            mesh.setColorAt(i, tone.setHSL(0.25, 0.1 * r(), 0.72 + r() * 0.28));
        });
        mesh.castShadow = shadow;
        mesh.receiveShadow = true;
        mesh.computeBoundingSphere();
        scene.add(mesh);
    });
}

/** A marquee with peaks: the cloth hangs in a soft curve from every pole. */
function tentRoof(w, d, eave, peak, peaks, x, z) {
    const g = new THREE.PlaneGeometry(w, d, 64, 28).rotateX(-PI / 2);
    const p = g.attributes.position;
    const gap = w / peaks;
    for (let i = 0; i < p.count; i++) {
        const px = p.getX(i);
        const pz = p.getZ(i);
        const along = abs((((px + w / 2) % gap) + gap) % gap - gap / 2) / (gap / 2);
        const across = abs(pz) / (d / 2);
        const far = min(1, Math.hypot(along * 0.8, across));
        const edge = max(across, along * 0.35);
        p.setY(i, eave + (peak - eave) * (1 - far) ** 1.7 * (1 - edge * 0.2) + (1 - across) * 0.7);
    }
    g.computeVertexNormals();
    return g.translate(x, 0, z);
}

function valance(w, d, eave, x, z) {
    const pos = [];
    const edge = [[-w / 2, -d / 2], [w / 2, -d / 2], [w / 2, d / 2], [-w / 2, d / 2], [-w / 2, -d / 2]];
    for (let s = 0; s < 4; s++) {
        const [x0, z0] = edge[s];
        const [x1, z1] = edge[s + 1];
        const n = Math.round(Math.hypot(x1 - x0, z1 - z0) / 0.8);
        for (let i = 0; i < n; i++) {
            const a = i / n;
            const b = (i + 1) / n;
            const m = (a + b) / 2;
            const at = (t) => [x + x0 + (x1 - x0) * t, z + z0 + (z1 - z0) * t];
            const [ax, az] = at(a);
            const [bx, bz] = at(b);
            const [mx, mz] = at(m);
            pos.push(ax, eave + 0.05, az, bx, eave + 0.05, bz, ax, eave - 0.32, az, bx, eave + 0.05, bz, bx, eave - 0.32, bz, ax, eave - 0.32, az, ax, eave - 0.32, az, bx, eave - 0.32, bz, mx, eave - 0.52, mz);
        }
    }
    const g = new THREE.BufferGeometry();
    g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
    g.setAttribute('uv', new THREE.Float32BufferAttribute(new Float32Array((pos.length / 3) * 2), 2));
    g.computeVertexNormals();
    return g;
}

function curtain(w, h, x, y, z, turn = 0) {
    const g = new THREE.PlaneGeometry(w, h, 24, 6);
    const p = g.attributes.position;
    for (let i = 0; i < p.count; i++) p.setZ(i, sin((p.getX(i) / w) * 34) * 0.07 * (1.2 - p.getY(i) / h));
    g.computeVertexNormals();
    return g.rotateY(turn).translate(x, y + h / 2, z);
}

export function buildResort(scene, materials) {
    const parts = new Parts();
    const lamps = [];
    const r = random(11);
    const lamp = (x, y, z, size = 1) => lamps.push([x, y, z, size]);
    const string = (a, b, n, sag) => {
        for (let i = 0; i <= n; i++) {
            const t = i / n;
            lamp(a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t - sin(PI * t) * sag, a[2] + (b[2] - a[2]) * t, 0.42);
        }
    };

    scene.add(terrain(materials.sand, 420, 17, 80, 5, 0), terrain(materials.ground, 420, -150, 18.5, 6, 0.02));

    // Pool terrace and pool
    parts.box('paleWood', 34, 0.12, 4.4, 0, 0, 16.6).box('paleWood', 10.5, 0.12, 14.6, -11.75, 0, 7.1).box('paleWood', 10.5, 0.12, 14.6, 11.75, 0, 7.1).box('paleWood', 34, 0.12, 4.2, 0, 0, -2.2);
    parts.box('plaster', 13.4, 0.2, 0.35, 0, 0, 14.3).box('plaster', 13.4, 0.2, 0.35, 0, 0, -0.05).box('plaster', 0.35, 0.2, 14.4, -6.55, 0, 7.1).box('plaster', 0.35, 0.2, 14.4, 6.55, 0, 7.1);
    for (const sx of [-1, 1]) for (const z of [2.5, 5.6, 8.7, 11.8]) {
        parts.box('wood', 0.75, 0.28, 2, sx * 9.4, 0.12, z).box('linen', 0.68, 0.12, 1.35, sx * 9.4, 0.4, z + 0.3).box('linen', 0.68, 0.5, 0.12, sx * 9.4, 0.45, z - 0.45);
        if (z === 5.6 || z === 11.8) {
            parts.pole('wood', 0.04, 0.04, 2.6, sx * 10.6, 0.12, z);
            parts.add('linen', new THREE.ConeGeometry(1.7, 0.6, 8).translate(sx * 10.6, 2.85, z));
        }
    }

    // Two floors of rooms. The middle room is open from front to back.
    const bay = 6.6;
    for (let i = -2; i <= 2; i++) {
        const x = i * bay;
        for (const floor of [0, 1]) {
            const y = 0.12 + floor * 3.5;
            parts.box('plaster', 0.3, 3.3, 11, x - bay / 2, y, -10);
            if (i === 2) parts.box('plaster', 0.3, 3.3, 11, x + bay / 2, y, -10);
            if (i !== 0 || floor) {
                parts.box('plaster', bay, 3.3, 0.3, x, y, -15.4);
                parts.box('window', bay - 1, 2.6, 0.08, x, y + 0.05, -6.6).box('dark', 0.1, 2.7, 0.14, x, y, -6.55).box('dark', bay - 0.9, 0.1, 0.16, x, y + 2.65, -6.55);
                parts.box('plaster', bay, 0.62, 0.3, x, y + 2.7, -6.6);
                lamp(x, y + 2.35, -5.6, 1.1);
            }
            parts.box('plaster', bay, 0.22, 12.6, x, y + 3.3, -9.4);
        }
        parts.box('glass', bay - 0.4, 1, 0.05, x, 3.65, -3.25).box('dark', bay - 0.3, 0.06, 0.09, x, 4.65, -3.25);
        parts.pole('wood', 0.12, 0.12, 3.4, x - bay / 2, 0.1, -3.4);
    }
    parts.pole('wood', 0.12, 0.12, 3.4, 2.5 * bay, 0.1, -3.4);
    parts.box('wood', 5 * bay + 1.2, 0.25, 13.6, 0, 7.15, -9.3);
    parts.box('navy', 7.4, 1.5, 0.15, 0, 5.2, -3.2).box('gold', 7.6, 0.08, 0.18, 0, 6.7, -3.2).box('gold', 7.6, 0.08, 0.18, 0, 5.15, -3.2);

    // The open bedroom
    parts.box('paleWood', bay - 0.3, 0.06, 11, 0, 0.12, -10).box('wood', bay - 0.3, 0.06, 11, 0, 3.32, -10);
    parts.box('wood', 2.1, 0.35, 2.3, -2.05, 0.18, -10.6).box('linen', 2, 0.32, 2.2, -2.05, 0.5, -10.6).box('wood', 0.16, 1.5, 2.9, -3.08, 0.18, -10.6);
    parts.box('linen', 0.45, 0.2, 0.8, -2.7, 0.82, -11.1).box('linen', 0.45, 0.2, 0.8, -2.7, 0.82, -10.1).box('navy', 0.6, 0.05, 2.24, -1.35, 0.8, -10.6);
    for (const z of [-12.3, -8.9]) { parts.box('wood', 0.5, 0.5, 0.5, -2.85, 0.18, z).pole('gold', 0.03, 0.08, 0.35, -2.85, 0.68, z); lamp(-2.85, 1.2, z, 1.6); }
    parts.box('cushion', 1, 0.42, 2.2, 2.45, 0.18, -9.4).box('cushion', 0.25, 0.9, 2.2, 2.95, 0.18, -9.4).pole('wood', 0.38, 0.38, 0.42, 1.5, 0.18, -9.4, 16);
    parts.box('navy', 1.7, 1.1, 0.05, 0, -20, 0).box('gold', 0.05, 1.1, 1.7, 3.12, 1.5, -12.6);
    for (const [x, z] of [[-2.75, -4.7], [2.75, -4.7], [-2.75, -15.2], [2.75, -15.2]]) parts.add('linen', curtain(0.95, 3, x, 0.2, z));
    lamp(0, 3.05, -9, 1.6);

    // Paths
    const path = [[0, -17.5], [2.5, -21], [7, -24.5], [13, -26.5], [19, -27], [25, -26.6]];
    path.forEach(([x, z], i) => {
        const [nx, nz] = path[i + 1] ?? [x + 3, z];
        for (let k = 0; k < 5; k++) {
            const px = x + ((nx - x) * k) / 5;
            const pz = z + ((nz - z) * k) / 5;
            parts.box('paving', 2.6, 0.08, 1.15, px, 0, pz, Math.atan2(nx - x, nz - z), 1.6);
        }
        for (const s of [-1, 1]) { parts.pole('dark', 0.05, 0.05, 0.7, x + s * 0.8, 0, z + s * 1.9); lamp(x + s * 0.8, 0.85, z + s * 1.9, 1.1); }
    });
    for (let z = -16; z < 18.6; z += 1.2) if (z < -9.4 || z > 8.4) parts.box('paving', 2.8, 0.08, 1.1, 38, 0, z, 0, 1.6);

    // Restaurant tent
    const [rx, rz, rw, rd] = [38, -26, 27, 17];
    parts.box('paleWood', rw, 0.14, rd, rx, 0, rz);
    parts.add('canvas', tentRoof(rw + 0.6, rd + 0.6, 3.6, 7.6, 3, rx, rz)).add('canvas', valance(rw + 0.6, rd + 0.6, 3.7, rx, rz));
    for (let i = 0; i <= 3; i++) for (const s of [-1, 1]) {
        const x = rx - rw / 2 + (i * rw) / 3;
        parts.pole('wood', 0.09, 0.09, 3.7, x, 0.1, rz + (s * rd) / 2);
        if (!(i === 2 && s === 1)) parts.add('linen', curtain(0.8, 3.4, x, 0.2, rz + (s * rd) / 2));
    }
    for (let i = 0; i < 3; i++) { const x = rx - rw / 2 + ((i + 0.5) * rw) / 3; parts.pole('wood', 0.1, 0.1, 8, x, 0.1, rz - 3.1).pole('gold', 0.55, 0.55, 0.06, x, 4.1, rz + 0.3, 24); lamp(x, 4, rz + 0.3, 2.4); }
    for (const dx of [-10.2, -5.6, -1, 3.8, 9.8]) for (const dz of [-5.4, 4.8]) {
        const [x, z] = [rx + dx, rz + dz];
        if (dx === 3.8 && dz > 0) continue;
        parts.pole('linen', 0.95, 1.02, 0.76, x, 0.14, z, 22).pole('gold', 0.05, 0.12, 0.3, x, 0.9, z);
        lamp(x, 1.35, z, 1.3);
        for (let c = 0; c < 6; c++) {
            const a = (c / 6) * PI * 2 + dx;
            const [cx, cz] = [x + cos(a) * 1.45, z + sin(a) * 1.45];
            parts.box('wood', 0.46, 0.46, 0.46, cx, 0.14, cz, -a).box('navy', 0.48, 0.06, 0.48, cx, 0.6, cz, -a).box('wood', 0.06, 0.55, 0.46, cx + cos(a) * 0.23, 0.6, cz + sin(a) * 0.23, -a);
            if (c % 2) parts.pole('linen', 0.14, 0.14, 0.02, x + cos(a) * 0.68, 0.9, z + sin(a) * 0.68, 14);
        }
    }
    for (const dz of [-7.6, -2.5, 2.5, 7.6]) string([rx - rw / 2, 3.7, rz + dz], [rx + rw / 2, 3.7, rz + dz], 26, 0.55);

    // Lounge tent
    const [lx, lz, lw, ld] = [38, -0.5, 20, 17];
    parts.box('paleWood', lw, 0.14, ld, lx, 0, lz);
    parts.add('canvas', tentRoof(lw + 0.6, ld + 0.6, 3.4, 6.8, 2, lx, lz)).add('canvas', valance(lw + 0.6, ld + 0.6, 3.5, lx, lz));
    for (let i = 0; i <= 2; i++) for (const s of [-1, 1]) { const x = lx - lw / 2 + (i * lw) / 2; if (i !== 1) parts.pole('wood', 0.09, 0.09, 3.5, x, 0.1, lz + (s * ld) / 2).add('linen', curtain(0.8, 3.2, x, 0.2, lz + (s * ld) / 2)); }
    parts.box('wood', 1, 1.1, 8, lx + 7.6, 0.14, lz).box('dark', 1.25, 0.08, 8.3, lx + 7.6, 1.24, lz).box('wood', 0.35, 2.3, 8, lx + 9.5, 0.14, lz);
    for (let i = 0; i < 26; i++) parts.pole(i % 3 ? 'gold' : 'glass', 0.045, 0.06, 0.32, lx + 9.25, 1.1 + (i % 2) * 0.62, lz - 3.7 + i * 0.29, 6);
    for (let i = 0; i < 6; i++) { parts.pole('gold', 0.04, 0.16, 0.7, lx + 6.5, 0.14, lz - 3.4 + i * 1.35).pole('navy', 0.2, 0.2, 0.1, lx + 6.5, 0.84, lz - 3.4 + i * 1.35, 14); if (i % 2) lamp(lx + 7.4, 2.7, lz - 3.4 + i * 1.35, 1.7); }
    for (const [dx, dz, turn] of [[-6.6, -4.6, 0], [-6.6, 0.4, 0], [-6.6, 5.2, 0], [3.2, 5, PI], [3.2, -5, PI]]) {
        const [x, z, f] = [lx + dx, lz + dz, turn ? -1 : 1];
        parts.box('navy', 1, 0.42, 2.6, x - f * 0.9, 0.2, z).box('navy', 0.28, 0.9, 2.6, x - f * 1.4, 0.2, z).box('cushion', 0.16, 0.42, 0.5, x - f * 1.15, 0.62, z - 0.8).box('gold', 0.16, 0.42, 0.5, x - f * 1.15, 0.62, z + 0.8);
        parts.pole('wood', 0.5, 0.42, 0.42, x + f * 0.45, 0.14, z, 18);
        lamp(x + f * 0.45, 0.8, z, 1.5);
    }
    for (const dz of [-7.6, -2.6, 2.6, 7.6]) string([lx - lw / 2, 3.5, lz + dz], [lx + lw / 2, 3.5, lz + dz], 20, 0.5);

    // Beachfront: an aisle, chairs and a jetty
    for (const s of [-1, 1]) for (let row = 0; row < 4; row++) for (let c = 0; c < 4; c++) {
        const [x, z] = [38 + s * (1.5 + c * 0.75), 21 + row * 1.25];
        const y = groundHeight(x, z);
        parts.box('linen', 0.45, 0.45, 0.45, x, y, z).box('linen', 0.45, 0.5, 0.05, x, y + 0.45, z - 0.2);
    }
    for (const x of [36, 40]) parts.pole('wood', 0.08, 0.1, 3.3, x, -1.2, 28.5);
    parts.box('wood', 4.4, 0.14, 0.14, 38, 2.1, 28.5).add('linen', curtain(1.1, 2.7, 36.3, -0.6, 28.55)).add('linen', curtain(1.1, 2.7, 39.7, -0.6, 28.55));
    string([31, 2.6, 19.5], [31, 2, 30], 12, 0.4); string([45, 2.6, 19.5], [45, 2, 30], 12, 0.4);
    for (const x of [31, 45]) for (const z of [19.5, 30]) parts.pole('wood', 0.05, 0.06, 4.4, x, z > 25 ? -2.2 : -1.6, z);
    parts.box('wood', 2.2, 0.16, 20, 9, 0.15, 32.5);
    for (let z = 23; z < 43; z += 3) for (const s of [-1, 1]) parts.pole('wood', 0.1, 0.12, 5, 9 + s, -4, z);
    for (const z of [26, 31, 36, 41]) { parts.pole('dark', 0.04, 0.04, 0.9, 10, 0.3, z); lamp(10, 1.35, z, 1.2); }

    parts.into(scene, materials);
    const name = new THREE.Mesh(new THREE.PlaneGeometry(6.2, 1.24), materials.sign);
    name.position.set(0, 5.95, -3.11);
    scene.add(name);

    // Planting
    const nearPath = (x, z) => min(...path.slice(1).map(([bx, bz], i) => {
        const [ax, az] = path[i];
        const t = min(1, max(0, ((x - ax) * (bx - ax) + (z - az) * (bz - az)) / ((bx - ax) ** 2 + (bz - az) ** 2)));
        return Math.hypot(ax + (bx - ax) * t - x, az + (bz - az) * t - z);
    }));
    const clear = (x, z) => (abs(x) < 19 && z > -19 && z < 20) || (abs(x - rx) < rw / 2 + 1.2 && abs(z - rz) < rd / 2 + 1.2) || (abs(x - lx) < lw / 2 + 1.2 && z > lz - ld / 2 - 1.2 && z < 34)
        || (x > 33 && x < 43 && z < 34 && z > -19) || nearPath(x, z) < 3.1;
    const palms = [[-15.2, 13.5, 1.05], [15.2, 13.5, 1.1], [-14.6, 3, 0.95], [21, 5, 1], [22.5, 14, 1.15], [-22, 17, 1.1], [51, 13, 1.1], [54, 1, 1], [25, -14, 1.05], [51, -14, 1], [5, -29, 1.05], [-5, -23, 1], [13, -20.5, 1], [15, -31.5, 1.1], [21, -38, 1.15], [-4, -30, 1.15], [26, 12, 0.95], [-30, 21, 1.1], [57, 21, 1.15], [-9, 21, 1]];
    while (palms.length < 105) { const x = (r() - 0.5) * 230; const z = -75 + r() * 97; if (!clear(x, z) && Math.hypot(x - 14, z + 24) > 9) palms.push([x, z, 0.85 + r() * 0.5]); }
    const kinds = [palmGeometry(3), palmGeometry(8)];
    kinds.forEach((kind, k) => scatter(scene, kind, [materials.trunk, materials.frond], palms.filter((_, i) => i % 2 === k)));

    const shrubs = [];
    for (let i = 0; i < 1500 && shrubs.length < 760; i++) { const x = (r() - 0.5) * 220; const z = -85 + r() * 102; if (!clear(x, z)) shrubs.push([x, z, 0.9 + r() * 1.5]); }
    for (let x = -18; x < 19; x += 1.3) if (abs(x) > 3) shrubs.push([x, -18 + r(), 0.8 + r() * 0.5]);
    path.forEach(([x, z]) => { for (let k = 0; k < 9; k++) { const a = r() * 6.3; const d = 2.9 + r() * 1.6; const [sx, sz] = [x + cos(a) * d, z + sin(a) * d]; if (nearPath(sx, sz) > 2.6 && sz < -17.8 && sx < 23) shrubs.push([sx, sz, 0.6 + r() * 0.6]); } });
    for (let i = 0; i < 330; i++) shrubs.push([(r() - 0.5) * 380, -88 - r() * 42, 4 + r() * 4, 1.1]);
    scatter(scene, [shrubGeometry(5)], [materials.leaf], shrubs);

    return lamps;
}

export function makeBoat(materials) {
    const boat = new THREE.Group();
    const hull = new THREE.BoxGeometry(7, 0.75, 1.35, 16, 2, 4);
    const p = hull.attributes.position;
    for (let i = 0; i < p.count; i++) {
        const t = p.getX(i) / 3.5;
        const low = p.getY(i) < 0 ? 0.55 : 1;
        p.setZ(i, p.getZ(i) * (1 - abs(t) ** 2.6 * 0.93) * low);
        p.setY(i, p.getY(i) + abs(t) ** 3 * 0.75);
    }
    hull.computeVertexNormals();
    boat.add(new THREE.Mesh(hull, materials.wood));
    const band = new THREE.Mesh(new THREE.BoxGeometry(4.6, 0.12, 1.42), materials.gold);
    band.position.y = 0.2;
    boat.add(band);
    const person = new THREE.Mesh(new THREE.CapsuleGeometry(0.2, 0.6, 4, 8), materials.navy);
    person.position.set(-1.9, 0.85, 0);
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.15, 10, 8), materials.skin);
    head.position.set(-1.9, 1.5, 0);
    boat.add(person, head);
    return boat;
}

/** A person with arms and legs that can fold and stretch for the dive. */
export function makeDiver(materials) {
    const diver = new THREE.Group();
    const limb = (r1, len) => new THREE.Mesh(new THREE.CapsuleGeometry(r1, len, 4, 8).translate(0, -len / 2, 0), materials.skin);
    const torso = new THREE.Mesh(new THREE.CapsuleGeometry(0.17, 0.42, 4, 10), materials.skin);
    const shorts = new THREE.Mesh(new THREE.CapsuleGeometry(0.18, 0.12, 4, 10).translate(0, -0.3, 0), materials.navy);
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.13, 12, 10).translate(0, 0.52, 0), materials.skin);
    const arms = new THREE.Group();
    const legs = new THREE.Group();
    for (const s of [-1, 1]) {
        const arm = limb(0.05, 0.62);
        arm.position.x = s * 0.2;
        arms.add(arm);
        const leg = limb(0.075, 0.8);
        leg.position.x = s * 0.1;
        legs.add(leg);
    }
    arms.position.y = 0.26;
    legs.position.y = -0.38;
    diver.add(torso, shorts, head, arms, legs);
    diver.userData = { arms, legs };
    return diver;
}
