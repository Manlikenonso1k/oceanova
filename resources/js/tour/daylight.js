import { Color, Vector3 } from 'three';

// The look of the sky and light through one day in Lagos. Colours blend between rows.
const ROWS = [
    // hour, zenith, horizon, sun colour, sun strength, sky light, lamps, stars
    [0, '#070b1e', '#1a2145', '#8fa3d8', 0.35, 0.42, 1, 1],
    [5.3, '#141437', '#4b3a68', '#a99ad0', 0.35, 0.5, 1, 0.8],
    [6.2, '#3a4682', '#f0a27c', '#ffb37a', 0.9, 0.85, 0.7, 0.15],
    [7.2, '#4a86c4', '#f3d3b0', '#ffd9a6', 2.4, 1.15, 0.05, 0],
    [9, '#2f7cc9', '#c4e0ee', '#fff1d8', 3.2, 1.35, 0, 0],
    [15, '#2f78c4', '#cbe2ea', '#fff0d2', 3.1, 1.3, 0, 0],
    [17, '#4379b4', '#f0d2a4', '#ffd18a', 2.7, 1.1, 0.15, 0],
    [18.1, '#4a5f9d', '#ffb163', '#ff9d4a', 2.0, 0.85, 0.6, 0],
    [18.7, '#3c3f7d', '#f4765a', '#ff7a45', 0.9, 0.65, 0.9, 0.1],
    [19.4, '#161a42', '#6b4270', '#a184c8', 0.35, 0.5, 1, 0.6],
    [20.5, '#0b1130', '#2a3568', '#9fb2e6', 0.6, 0.62, 1, 1],
    [24, '#070b1e', '#1a2145', '#8fa3d8', 0.35, 0.42, 1, 1],
].map(([hour, zenith, horizon, sun, sunPower, sky, lamps, stars]) => ({
    hour, zenith: new Color(zenith), horizon: new Color(horizon), sun: new Color(sun), sunPower, sky, lamps, stars,
}));

const mix = (a, b, t) => a + (b - a) * t;

export function daylight(hour) {
    const h = ((hour % 24) + 24) % 24;
    const next = Math.max(1, ROWS.findIndex((r) => r.hour > h));
    const [a, b] = [ROWS[next - 1], ROWS[next]];
    const t = (h - a.hour) / (b.hour - a.hour);

    // The sun rises in the east (+x), stands over the sea and sets in the west.
    const angle = ((h - 6.3) / 12.3) * Math.PI;
    const sunDir = new Vector3(Math.cos(angle), Math.sin(angle), 0.36).normalize();
    // After dark a high, cool moon takes over so that shapes stay readable.
    const lightDir = h > 6.4 && h < 18.75 ? sunDir.clone() : new Vector3(-0.35, 0.8, 0.5).normalize();
    lightDir.y = Math.max(lightDir.y, 0.1);

    return {
        zenith: a.zenith.clone().lerp(b.zenith, t),
        horizon: a.horizon.clone().lerp(b.horizon, t),
        sun: a.sun.clone().lerp(b.sun, t),
        sunPower: mix(a.sunPower, b.sunPower, t),
        sky: mix(a.sky, b.sky, t),
        lamps: mix(a.lamps, b.lamps, t),
        stars: mix(a.stars, b.stars, t),
        sunDir, lightDir,
    };
}
