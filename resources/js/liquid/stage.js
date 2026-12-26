import {
    AmbientLight,
    DirectionalLight,
    PerspectiveCamera,
    Scene,
    SRGBColorSpace,
    TextureLoader,
    WebGLRenderer,
} from 'three';
import { createDrink, createSurface } from './models';

export function mount(host, canvas, context, fail) {
    const compact = innerWidth <= 800 || navigator.hardwareConcurrency <= 4;
    const renderer = new WebGLRenderer({ canvas, context, alpha: true, antialias: !compact });
    const scene = new Scene();
    const camera = new PerspectiveCamera(11, 1, 0.1, 100);
    const key = new DirectionalLight(0xffffff, 0.91);
    key.position.set(-3, 4, 5);
    scene.add(new AmbientLight(0xffffff, 2.62), key);
    const events = new AbortController();
    const { signal } = events;
    const loaderTexture = new TextureLoader();
    loaderTexture.setCrossOrigin('');
    const studio = loaderTexture.load('/liquid/splash.webp', undefined, undefined, () => {
        if (!signal.aborted) fail();
    });
    studio.colorSpace = SRGBColorSpace;
    const pointer = { x: 0, y: 0 };
    const target = { ...pointer };
    let ratio = Math.min(devicePixelRatio, compact ? 1.25 : 1.65);
    let frame,
        previous,
        elapsed = 0,
        slow = 0,
        visible = false;
    let width, height;
    function resize() {
        width = canvas.clientWidth;
        height = canvas.clientHeight;
        surface.scale.x = Math.min(1, (width / height) * 0.8);
        renderer.setPixelRatio(ratio);
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    }
    const entries = [...host.querySelectorAll('.bottle img')].map((image) => ({
        image,
        section: image.closest('[data-family]'),
    }));
    const surface = createSurface(studio, compact);
    scene.add(surface);
    const loader = new IntersectionObserver(
        (changes) => {
            for (const change of changes) {
                if (!change.isIntersecting) continue;
                const entry = entries.find((e) => e.image === change.target);
                loader.unobserve(entry.image);
                entry.image
                    .decode()
                    .then(() => {
                        if (
                            signal.aborted ||
                            !entry.image.naturalWidth ||
                            entry.image.classList.contains('missing')
                        )
                            return;
                        entry.group = createDrink(entry.image, entry.section.dataset.family, studio, compact);
                        scene.add(entry.group);
                    })
                    .catch(() => {
                        /* Preserve this chapter's HTML alternative. */
                    });
            }
        },
        { rootMargin: '45% 0px' },
    );
    entries.forEach(({ image }) => loader.observe(image));
    function render(now) {
        const delta = previous ? now - previous : 0;
        previous = now;
        elapsed += Math.min(delta, 64) / 1000;
        slow = delta > (compact ? 36 : 24) ? slow + 1 : Math.max(0, slow - 1);
        if (slow > 24 && ratio > 0.8) {
            ratio = Math.max(0.8, ratio * 0.78);
            slow = 0;
            resize();
        }
        pointer.x += (target.x - pointer.x) * 0.075;
        pointer.y += (target.y - pointer.y) * 0.075;
        const bounds = canvas.getBoundingClientRect();
        const step = (host.getBoundingClientRect().top - bounds.top) / height;
        camera.position.set(0.25 * Math.sin(step * 3), 0.12 * Math.sin(step), 5.2);
        camera.lookAt(0, 0, 0);
        const scale = (2 * camera.position.length() * Math.tan((camera.fov * Math.PI) / 360)) / height;
        const isTrioHero = host.classList.contains('journey--quencher-hero');
        surface.visible = false;
        for (const { image, group, section } of entries) {
            const top = (section.getBoundingClientRect().top - bounds.top) / height;
            if (!isTrioHero && section !== entries[0].section && top > 0 && top < 1) {
                surface.visible = true;
                surface.userData.update(top, section.dataset.family === 'juice' ? 0xffb344 : 0x42e8ee, elapsed);
            }
            if (!group) continue;
            const rect = image.getBoundingClientRect();
            group.visible = rect.bottom > bounds.top - 60 && rect.top < bounds.bottom + 60;
            if (!group.visible) continue;
            const travel = isTrioHero ? step : top;
            const x = (rect.left + rect.width / 2 - bounds.left - width / 2) * scale;
            const y = (bounds.top + height / 2 - rect.top - rect.height / 2) * scale;
            group.position.set(x, y, -0.35 * Math.abs(travel));
            group.scale.setScalar(image.offsetHeight * scale * (1 - 0.1 * Math.abs(travel)));
            const tilt = parseFloat(getComputedStyle(section).getPropertyValue('--angle')) || 0;
            group.userData.animate(elapsed, travel, pointer, (tilt * Math.PI) / 180);
            section.classList.add('rendered');
        }
        renderer.render(scene, camera);
        frame = requestAnimationFrame(render);
    }
    function sync() {
        cancelAnimationFrame(frame);
        previous = 0;
        if (visible && !document.hidden) frame = requestAnimationFrame(render);
    }
    const viewport = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        sync();
    });
    canvas.hidden = false;
    resize();
    viewport.observe(canvas);
    window.addEventListener('resize', resize, { signal });
    document.addEventListener('visibilitychange', sync, { signal });
    canvas.addEventListener('webglcontextlost', fail, { signal });
    host.addEventListener(
        'pointermove',
        (e) => {
            const bounds = canvas.getBoundingClientRect();
            target.x = ((e.clientX - bounds.x) / width) * 2 - 1;
            target.y = ((e.clientY - bounds.y) / height) * 2 - 1;
        },
        { signal },
    );
    host.addEventListener(
        'pointerleave',
        () => {
            target.x = target.y = 0;
        },
        { signal },
    );
    return () => {
        events.abort();
        viewport.disconnect();
        loader.disconnect();
        cancelAnimationFrame(frame);
        entries.forEach(({ section }) => section.classList.remove('rendered'));
        scene.traverse((item) => {
            item.geometry?.dispose();
            item.material?.map?.dispose();
            item.material?.dispose();
            if (item.isInstancedMesh) item.dispose();
        });
        studio.dispose();
        renderer.dispose();
        canvas.hidden = true;
    };
}
