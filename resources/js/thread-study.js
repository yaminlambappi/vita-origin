import {createRenderer, sceneState} from './stage.js';

const settings = {
    knot: {place: [0, 0, .48, 0], turn: [.35, -.55, .2, .34], shape: [3, 5, 3, .34]},
    ruled: {place: [0, 0, .45, 0], turn: [.3, .32, .22, .28], shape: [3, 1.6, .45, 1.25]},
    signal: {place: [0, 0, 1, 0], shape: [10, .26, 1.45, .18], tone: [1, .5]},
};

const knotStates = [[0, 0], [.9, 0], [.25, .62]];

export function mountThreadStudies(initialMotion) {
    const updates = [...document.querySelectorAll('[data-thread-study]')].map((element) => {
        const form = element.dataset.threadStudy;
        const options = settings[form];
        if (!options || !('IntersectionObserver' in window) || !('ResizeObserver' in window) || navigator.connection?.saveData) return null;

        const canvas = element.querySelector('canvas');
        const hero = element.closest('[data-hero-track]');
        const heroFace = hero?.querySelector('.reference-origin');
        const aim = {x: 0, y: 0};
        const tilt = {x: 0, y: 0};
        const turn = [...(options.turn ?? [0, 0, 0, 0])];

        if (heroFace) {
            function direct(event) {
                if (!event.isPrimary || !motion) return;
                const box = heroFace.getBoundingClientRect();
                aim.x = Math.max(-1, Math.min(1, (event.clientX - box.left) / box.width * 2 - 1));
                aim.y = Math.max(-1, Math.min(1, (event.clientY - box.top) / box.height * 2 - 1));
            }
            function reset() {
                aim.x = aim.y = 0;
            }
            hero.addEventListener('pointermove', direct, {passive: true});
            hero.addEventListener('pointerdown', (event) => {
                if (event.pointerType === 'touch' && !event.target.closest('a, button')) direct(event);
            });
            hero.addEventListener('pointerleave', reset);
            hero.addEventListener('pointercancel', reset);
        }
        let renderer;
        let visible = false;
        let motion = initialMotion;
        let unavailable = false;
        let frame = 0;
        let last = 0;
        let time = 0;
        const bands = new Float32Array(32);
        const progressForm = element.dataset.threadProgress && document.querySelector(element.dataset.threadProgress);
        const fields = [...(progressForm?.querySelectorAll('[required]') ?? [])];
        const shape = [...options.shape];
        const place = [...options.place];
        let convergence = shape[3];
        const cycleKnot = element.hasAttribute('data-cycle-knot');
        let knot = knotStates[0];
        let remaining = knotStates.slice(1);
        let nextChange = 4;
        let dissolve = 0;

        function draw(now) {
            frame = 0;
            const elapsed = last ? Math.min(42, now - last) : 0;
            if (motion) time += elapsed / 1000;
            last = now;
            const ease = motion ? Math.min(1, elapsed / 150) : 1;
            shape[3] += (convergence - shape[3]) * ease;
            if (hero && motion) {
                tilt.x += (aim.x - tilt.x) * ease;
                tilt.y += (aim.y - tilt.y) * ease;
                turn[0] = options.turn[0] + tilt.x * .57;
                turn[1] = options.turn[1] + tilt.y * .36;
            }
            if (cycleKnot && motion) {
                if (time >= nextChange) {
                    if (!remaining.length) remaining = [...knotStates];
                    const choices = remaining.filter((state) => state !== knot);
                    knot = choices[Math.floor(Math.random() * choices.length)];
                    remaining.splice(remaining.indexOf(knot), 1);
                    nextChange = time + 4;
                }
                place[3] += (knot[0] - place[3]) * ease;
                dissolve += (knot[1] - dissolve) * ease;
            }
            const scene = sceneState(form, {...options, shape, place, turn, dissolve, time});
            renderer.draw({a: scene, b: scene, time, mix: 0, bands, bandCount: 0, defaultInk: 1, side: -1, split: 0, packets: motion && form === 'signal'});
            if (motion) frame = requestAnimationFrame(draw);
        }

        function sync() {
            cancelAnimationFrame(frame);
            frame = 0;
            last = 0;
            if (!visible || document.hidden || unavailable) return;

            if (!renderer) {
                renderer = createRenderer(canvas, {threads: 42, samples: 320, packets: 42});
                if (!renderer) {
                    unavailable = true;
                    hero?.dispatchEvent(new Event('threadunavailable'));
                    return;
                }
                canvas.hidden = false;
                element.classList.add('thread-live');
                hero?.dispatchEvent(new Event('threadready'));
            }
            renderer.resize(Math.min(devicePixelRatio || 1, 1.5));
            draw(performance.now());
        }

        const observer = new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            sync();
        });
        observer.observe(element);
        new ResizeObserver(sync).observe(element);
        document.addEventListener('visibilitychange', sync);
        if (fields.length) {
            const measure = () => {
                convergence = fields.filter((field) => field.value && field.validity.valid).length / fields.length * .82;
                if (!motion) sync();
            };
            progressForm.addEventListener('input', measure);
            progressForm.addEventListener('change', measure);
            measure();
        }
        canvas.addEventListener('webglcontextlost', () => {
            unavailable = true;
            canvas.hidden = true;
            element.classList.remove('thread-live');
            hero?.dispatchEvent(new Event('threadunavailable'));
            sync();
        });

        return (enabled) => {
            motion = enabled;
            sync();
        };
    }).filter(Boolean);

    return (enabled) => updates.forEach((update) => update(enabled));
}
