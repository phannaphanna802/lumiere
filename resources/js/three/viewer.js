/**
 * Product page: interactive 3D viewer.
 * Drag (mouse or touch) to rotate, release for inertia, auto-rotates when idle.
 */
import * as THREE from 'three';
import { buildModel } from './models.js';
import { contactShadow, createStage } from './stage.js';

export function initViewer(container) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const stage = createStage(container, { fov: 28, distance: 8.4 });
    const { scene, renderer, quality } = stage;

    const product = buildModel(container.dataset.model || 'serum', {
        color: container.dataset.color || '#d6c2a2',
        name: container.dataset.name || 'Skincare',
        quality,
    });

    const pivot = new THREE.Group();
    pivot.add(product);
    pivot.rotation.set(0.08, -0.45, 0);
    scene.add(pivot);

    const shadow = contactShadow(3.4);
    shadow.position.y = -1.5;
    scene.add(shadow);

    const canvas = renderer.domElement;
    const state = { dragging: false, lastX: 0, lastY: 0, velocityX: 0, velocityY: 0, idle: 0, tilt: 0.08 };

    canvas.addEventListener('pointerdown', (event) => {
        state.dragging = true;
        state.lastX = event.clientX;
        state.lastY = event.clientY;
        state.velocityX = state.velocityY = 0;
        canvas.setPointerCapture(event.pointerId);
        container.classList.add('is-grabbing');
    });

    canvas.addEventListener('pointermove', (event) => {
        if (!state.dragging) return;

        const dx = event.clientX - state.lastX;
        const dy = event.clientY - state.lastY;
        state.lastX = event.clientX;
        state.lastY = event.clientY;

        state.velocityX = dx * 0.011;
        state.velocityY = dy * 0.006;
        pivot.rotation.y += state.velocityX;
        state.tilt = THREE.MathUtils.clamp(state.tilt + state.velocityY, -0.45, 0.6);
        state.idle = 0;
    });

    const release = () => {
        state.dragging = false;
        container.classList.remove('is-grabbing');
    };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);

    // Keyboard support: arrow keys rotate the product.
    container.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') { pivot.rotation.y -= 0.25; state.idle = 0; }
        if (event.key === 'ArrowRight') { pivot.rotation.y += 0.25; state.idle = 0; }
    });

    let ready = false;

    stage.start((delta, time) => {
        if (!state.dragging) {
            // Inertia after release.
            pivot.rotation.y += state.velocityX;
            state.velocityX *= 0.93;
            state.idle += delta;

            // Gentle auto-rotation once the visitor stops interacting.
            if (!reduced && state.idle > 1.6) {
                pivot.rotation.y += delta * 0.35;
                state.tilt += (0.08 - state.tilt) * 0.02;
            }
        }

        pivot.rotation.x += (state.tilt - pivot.rotation.x) * 0.12;

        if (!reduced) {
            product.position.y = Math.sin(time * 0.9) * 0.05;
        }

        if (!ready) {
            ready = true;
            requestAnimationFrame(() => container.classList.add('is-ready'));
        }
    });

    return stage;
}
