// Static computational graphics: gyroid cross-sections drawn once into 2D
// canvases, and the quadtree "resolve" that clears image frames.

const TAU = Math.PI * 2;

function seedOf(text) {
    let h = 2166136261;
    for (const ch of String(text)) {
        h ^= ch.codePointAt(0);
        h = Math.imul(h, 16777619);
    }
    return h >>> 0;
}

// Contours of sin x cos y + sin y cos z + sin z cos x on the plane z = seed.
export function drawContour(canvas) {
    const width = canvas.clientWidth;
    const height = canvas.clientHeight;
    if (!width || !height) return false;
    const ratio = Math.min(devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    const ctx = canvas.getContext('2d');
    if (!ctx) return false;

    const seed = seedOf(canvas.dataset.contour || 'vita-origin');
    const z = ((seed % 997) / 997) * TAU;
    const angle = (((seed >>> 10) % 180) / 180) * Math.PI;
    const freq = TAU / (Number(canvas.dataset.contourPeriod || 180) * ratio);
    const cell = Math.max(3, Math.round(4 * ratio));
    const cols = Math.ceil(canvas.width / cell) + 1;
    const rows = Math.ceil(canvas.height / cell) + 1;
    const field = new Float32Array(cols * rows);
    const ca = Math.cos(angle), sa = Math.sin(angle), sz = Math.sin(z), cz = Math.cos(z);
    for (let j = 0; j < rows; j++) {
        for (let i = 0; i < cols; i++) {
            const px = i * cell, py = j * cell;
            const x = (px * ca - py * sa) * freq;
            const y = (px * sa + py * ca) * freq;
            field[j * cols + i] = Math.sin(x) * Math.cos(y) + Math.sin(y) * cz + sz * Math.cos(x);
        }
    }

    const levels = (canvas.dataset.contourLevels || '-1 -0.5 0 0.5 1').trim().split(/\s+/).map(Number);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.lineWidth = (Number(canvas.dataset.contourWeight) || 0.75) * ratio;
    ctx.strokeStyle = getComputedStyle(canvas).color;
    ctx.lineCap = 'round';
    ctx.beginPath();
    const p = new Float32Array(8);
    for (const level of levels) {
        for (let j = 0; j < rows - 1; j++) {
            for (let i = 0; i < cols - 1; i++) {
                const v0 = field[j * cols + i] - level;
                const v1 = field[j * cols + i + 1] - level;
                const v2 = field[(j + 1) * cols + i + 1] - level;
                const v3 = field[(j + 1) * cols + i] - level;
                const x0 = i * cell, y0 = j * cell;
                let n = 0;
                if ((v0 > 0) !== (v1 > 0)) { p[n++] = x0 + (cell * v0) / (v0 - v1); p[n++] = y0; }
                if ((v1 > 0) !== (v2 > 0)) { p[n++] = x0 + cell; p[n++] = y0 + (cell * v1) / (v1 - v2); }
                if ((v2 > 0) !== (v3 > 0)) { p[n++] = x0 + cell - (cell * v2) / (v2 - v3); p[n++] = y0 + cell; }
                if ((v3 > 0) !== (v0 > 0)) { p[n++] = x0; p[n++] = y0 + cell - (cell * v3) / (v3 - v0); }
                for (let k = 0; k + 3 < n; k += 4) {
                    ctx.moveTo(p[k], p[k + 1]);
                    ctx.lineTo(p[k + 2], p[k + 3]);
                }
            }
        }
    }
    ctx.stroke();

    const text = canvas.dataset.contourText;
    if (text) {
        ctx.font = '400 100px "Instrument Serif", Georgia, serif';
        const metrics = ctx.measureText(text);
        const ascent = metrics.actualBoundingBoxAscent || 72;
        const descent = metrics.actualBoundingBoxDescent || 2;
        const size = 100 * Math.min((canvas.width * 0.995) / metrics.width, (canvas.height * 0.94) / (ascent + descent));
        ctx.font = `400 ${size}px "Instrument Serif", Georgia, serif`;
        const baseline = (canvas.height + (ascent - descent) * (size / 100)) / 2;
        ctx.globalCompositeOperation = 'destination-in';
        ctx.fillText(text, 0, baseline);
        ctx.globalCompositeOperation = 'source-over';
        ctx.lineWidth = ratio;
        ctx.strokeText(text, 0, baseline);
    }
    return true;
}

export function mountContours() {
    const canvases = [...document.querySelectorAll('canvas[data-contour]')];
    if (!canvases.length) return;
    const drawn = new WeakSet();
    const paint = (canvas) => {
        if (drawContour(canvas)) drawn.add(canvas);
    };
    const observer = 'IntersectionObserver' in window ? new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            paint(entry.target);
            observer.unobserve(entry.target);
        });
    }, {rootMargin: '400px 0px'}) : null;
    const fonts = document.fonts ? document.fonts.load('400 64px "Instrument Serif"').catch(() => {}) : Promise.resolve();
    fonts.then(() => canvases.forEach((canvas) => (observer ? observer.observe(canvas) : paint(canvas))));
    if ('ResizeObserver' in window) {
        let timer = 0;
        const resize = new ResizeObserver(() => {
            clearTimeout(timer);
            timer = setTimeout(() => canvases.forEach((canvas) => drawn.has(canvas) && paint(canvas)), 160);
        });
        canvases.forEach((canvas) => resize.observe(canvas));
    }
}

// Frames that start below the fold are covered by their quadtree and clear
// in a seeded order once they scroll into view. Frames already visible stay clear.
export function mountResolve() {
    const frames = [...document.querySelectorAll('[data-resolve]')];
    if (!frames.length || !('IntersectionObserver' in window) || document.documentElement.classList.contains('motion-off')) return;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            requestAnimationFrame(() => entry.target.classList.remove('is-pending'));
            observer.unobserve(entry.target);
        });
    }, {threshold: 0.2});
    frames.forEach((frame) => {
        if (frame.getBoundingClientRect().top > innerHeight) {
            frame.classList.add('is-pending');
            observer.observe(frame);
        }
    });
}
