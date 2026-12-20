// Writes static SVG posters of the stage forms (same math as resources/js/stage.js).
// node storage/lab/posters.mjs
import {mkdirSync, writeFileSync} from 'node:fs';

const TAU = Math.PI * 2;
const out = new URL('../../public/img/threads/', import.meta.url);
mkdirSync(out, {recursive: true});

const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
const add = (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]];
const mul = (a, s) => [a[0] * s, a[1] * s, a[2] * s];
const norm = (a) => mul(a, 1 / Math.hypot(...a));
const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];

function rotate([x, y, z], yaw, pitch, roll) {
    const cy = Math.cos(yaw), sy = Math.sin(yaw), cp = Math.cos(pitch), sp = Math.sin(pitch), cr = Math.cos(roll), sr = Math.sin(roll);
    return [
        (cr * cy - sr * sp * sy) * x + (-sr * cp) * y + (-cr * sy - sr * sp * cy) * z,
        (sr * cy + cr * sp * sy) * x + (cr * cp) * y + (-sr * sy + cr * sp * cy) * z,
        (cp * sy) * x + (-sp) * y + (cp * cy) * z,
    ];
}
function project(P, turn, scale) {
    const q = rotate(P, ...turn);
    const persp = 4.2 / (4.2 - q[2]);
    return [q[0] * persp * scale, q[1] * persp * scale, q[2]];
}
function knotPoint(t, p, q) {
    const c = 1 + 0.45 * Math.cos(q * t);
    return [c * Math.cos(p * t), c * Math.sin(p * t), 0.45 * Math.sin(q * t)];
}
function knot(s, k, {p = 3, q = 5, twists = 3, width = 0.34}) {
    const t = s * TAU;
    const C = knotPoint(t, p, q);
    const T = norm(sub(knotPoint(t + 0.002, p, q), knotPoint(t - 0.002, p, q)));
    const N = norm(sub(C, [Math.cos(p * t), Math.sin(p * t), 0]));
    const W = norm(cross(T, N));
    const tw = twists * t;
    const across = add(mul(W, Math.cos(tw)), mul(N, Math.sin(tw)));
    const w = width * (0.62 + 0.38 * Math.sin(q * t + 0.6));
    return add(C, mul(across, (k - 0.5) * w));
}
function ruled(s, k, threads, {sections = 3, twist = 1.9, taper = 0.42, height = 1.42}) {
    const i = Math.round(k * (threads - 1));
    const fam = i % 2 ? 1 : -1;
    const theta = (Math.floor(i / 2) / (threads / 2)) * TAU;
    const seg = Math.min(Math.floor(s * sections), sections - 1);
    const u = s * sections - seg;
    const ring = (j) => {
        const r = 1 + (taper - 1) * (j / sections);
        const a = theta + j * twist * fam;
        return [Math.cos(a) * r, -height + 2 * height * (j / sections), Math.sin(a) * r];
    };
    const A = ring(seg), B = ring(seg + 1);
    return add(A, mul(sub(B, A), u));
}
function lerpColor(a, b, t) {
    return '#' + a.map((v, i) => Math.round(v + (b[i] - v) * t).toString(16).padStart(2, '0')).join('');
}

function poster(name, {threads, samples, size, center, scale, sample, palette, opacity}) {
    const [w, h] = size;
    const lines = [];
    for (let i = 0; i < threads; i++) {
        const k = i / (threads - 1);
        const pts = [];
        for (let j = 0; j < samples; j++) {
            const [x, y] = sample(j / (samples - 1), k);
            pts.push(`${Math.round(center[0] + x * scale)},${Math.round(center[1] - y * scale)}`);
        }
        lines.push(`<polyline points="${pts.join(' ')}" stroke="${lerpColor(palette[0], palette[1], k)}"/>`);
    }
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${w} ${h}" fill="none" stroke-width="1" stroke-opacity="${opacity}" stroke-linejoin="round" vector-effect="non-scaling-stroke">${lines.join('')}</svg>\n`;
    writeFileSync(new URL(name, out), svg);
    console.log(name, (svg.length / 1024).toFixed(1) + ' KB');
}

const lilac = [0x99, 0x7a, 0xf5];
const cream = [0xf7, 0xf0, 0xe3];
const ink = [0x17, 0x13, 0x1f];
const violet = [0x5e, 0x36, 0xa3];
const knotTurn = [0.35, -0.55, 0.2];

for (const [suffix, palette] of [['ink', [lilac, cream]], ['paper', [ink, violet]]]) {
    poster(`knot-${suffix}.svg`, {
        threads: 26, samples: 220, size: [1200, 1200], center: [600, 600], scale: 360, opacity: 0.5, palette,
        sample: (s, k) => project(knot(s, k, {}), knotTurn, 1),
    });
    poster(`ruled-${suffix}.svg`, {
        threads: 64, samples: 4, size: [900, 1200], center: [450, 600], scale: 360, opacity: 0.55, palette,
        sample: (s, k) => project(ruled(s, k, 64, {}), [0.25, 0.2, 0.05], 1),
    });
}
