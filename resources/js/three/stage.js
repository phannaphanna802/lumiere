/**
 * Shared WebGL stage: renderer, studio lighting, resize handling and a
 * render loop that only runs while the canvas is visible.
 */
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

export function webglAvailable() {
    try {
        const canvas = document.createElement('canvas');

        return !!(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
    } catch {
        return false;
    }
}

export function deviceQuality() {
    const small = window.matchMedia('(max-width: 820px)').matches;
    const weak = (navigator.hardwareConcurrency || 4) <= 4 || (navigator.deviceMemory || 4) < 4;

    return small || weak ? 'low' : 'high';
}

export function createStage(container, { fov = 30, distance = 8 } = {}) {
    const quality = deviceQuality();

    const renderer = new THREE.WebGLRenderer({
        antialias: true,
        alpha: true,
        powerPreference: 'high-performance',
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, quality === 'high' ? 2 : 1.5));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;
    renderer.setClearColor(0x000000, 0);
    container.appendChild(renderer.domElement);
    renderer.domElement.setAttribute('aria-hidden', 'true');

    const scene = new THREE.Scene();

    // Image based lighting generated in code (no HDR file to download).
    const pmrem = new THREE.PMREMGenerator(renderer);
    const environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environment = environment;
    scene.environmentIntensity = 0.9;
    pmrem.dispose();

    const key = new THREE.DirectionalLight('#F7F5F2', 2.4);
    key.position.set(-4, 6, 5);
    const rim = new THREE.DirectionalLight('#ffffff', 1.3);
    rim.position.set(5, 3, -4);
    const fill = new THREE.HemisphereLight('#F7F5F2', '#1F3A5F', 0.55);
    scene.add(key, rim, fill);

    const camera = new THREE.PerspectiveCamera(fov, 1, 0.1, 60);
    camera.position.set(0, 0, distance);

    const resize = () => {
        const width = container.clientWidth || 1;
        const height = container.clientHeight || 1;

        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        // Keep the product fully visible on narrow (portrait) stages.
        camera.position.z = distance * (camera.aspect < 0.8 ? 0.8 / camera.aspect : 1);
        camera.updateProjectionMatrix();
    };

    const observer = new ResizeObserver(resize);
    observer.observe(container);
    resize();

    // Render loop: paused when off-screen or when the tab is hidden.
    let visible = true;
    let running = false;
    let frame = 0;
    let onFrame = () => {};
    const clock = new THREE.Clock();

    const tick = () => {
        if (!running) return;
        frame = requestAnimationFrame(tick);
        onFrame(clock.getDelta(), clock.elapsedTime);
        renderer.render(scene, camera);
    };

    const sync = () => {
        const shouldRun = visible && !document.hidden;

        if (shouldRun && !running) {
            running = true;
            clock.getDelta();
            tick();
        } else if (!shouldRun && running) {
            running = false;
            cancelAnimationFrame(frame);
        }
    };

    const io = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        sync();
    }, { rootMargin: '120px' });
    io.observe(container);
    document.addEventListener('visibilitychange', sync);

    renderer.domElement.addEventListener('webglcontextlost', (event) => {
        event.preventDefault();
        running = false;
        container.classList.remove('is-ready'); // fall back to the product photo
    });

    return {
        renderer,
        scene,
        camera,
        quality,
        distance,
        start(callback) {
            onFrame = callback;
            sync();
        },
        renderOnce() {
            renderer.render(scene, camera);
        },
        destroy() {
            running = false;
            cancelAnimationFrame(frame);
            observer.disconnect();
            io.disconnect();
            document.removeEventListener('visibilitychange', sync);
            environment.dispose();
            renderer.dispose();
            renderer.domElement.remove();
        },
    };
}

/** Soft blurred contact shadow drawn on a canvas. */
export function contactShadow(size = 3.2) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(128, 128, 0, 128, 128, 128);
    gradient.addColorStop(0, 'rgba(52,43,39,0.34)');
    gradient.addColorStop(0.45, 'rgba(52,43,39,0.12)');
    gradient.addColorStop(1, 'rgba(52,43,39,0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 256, 256);

    const mesh = new THREE.Mesh(
        new THREE.PlaneGeometry(size, size),
        new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(canvas), transparent: true, depthWrite: false }),
    );
    mesh.rotation.x = -Math.PI / 2;
    mesh.scale.y = 0.55;

    return mesh;
}
