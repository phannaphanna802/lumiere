/**
 * Homepage hero: a floating 3D product that follows the pointer, with
 * drifting pearls, a slow golden halo and a scroll driven camera move.
 */
import * as THREE from 'three';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { buildModel } from './models.js';
import { contactShadow, createStage } from './stage.js';

export function initHero(container) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const stage = createStage(container, { fov: 28, distance: 9.2 });
    const { scene, camera, quality } = stage;

    /* Product ----------------------------------------------------------- */
    const product = buildModel(container.dataset.model || 'serum', {
        color: container.dataset.color || '#d9a45b',
        name: container.dataset.name || 'Radiance Serum',
        quality,
    });

    const rig = new THREE.Group();   // pointer + scroll
    const float = new THREE.Group(); // idle float
    float.add(product);
    rig.add(float);
    rig.rotation.set(0.06, -0.5, 0.04);
    scene.add(rig);

    const shadow = contactShadow(3.6);
    shadow.position.y = -1.95;
    scene.add(shadow);

    /* Animated background elements --------------------------------------- */
    const decor = new THREE.Group();
    scene.add(decor);

    const halo = new THREE.Mesh(
        new THREE.TorusGeometry(1.7, 0.011, 16, 160),
        new THREE.MeshStandardMaterial({ color: '#c8ad82', metalness: 1, roughness: 0.25 }),
    );
    halo.position.set(0.1, 0.1, -1.6);
    halo.rotation.set(1.05, 0.3, 0);
    const halo2 = halo.clone();
    halo2.scale.setScalar(1.18);
    halo2.rotation.set(1.35, -0.5, 0.4);
    decor.add(halo, halo2);

    const pearlMaterial = (color, roughness = 0.2) => new THREE.MeshPhysicalMaterial({
        color, roughness, metalness: 0, clearcoat: 1, clearcoatRoughness: 0.15, envMapIntensity: 1.1,
    });

    const pearls = [
        { color: '#e9dcc6', r: 0.34, pos: [-1.55, 1.45, -1.2], speed: 0.6 },
        { color: '#a8b39c', r: 0.2, pos: [1.5, 1.75, -0.6], speed: 0.9 },
        { color: '#d6c2a2', r: 0.14, pos: [1.4, -1.3, 0.6], speed: 1.2 },
        { color: '#f4ede1', r: 0.24, pos: [-1.4, -1.25, 0.3], speed: 0.75 },
        { color: '#c8ad82', r: 0.09, pos: [-0.95, 1.9, 0.5], speed: 1.4, metal: true },
        { color: '#a8b39c', r: 0.1, pos: [0.9, -1.85, -0.4], speed: 1.1 },
    ].map((cfg, i) => {
        const material = cfg.metal
            ? new THREE.MeshStandardMaterial({ color: cfg.color, metalness: 1, roughness: 0.25 })
            : pearlMaterial(cfg.color);
        const mesh = new THREE.Mesh(new THREE.SphereGeometry(cfg.r, 48, 48), material);
        mesh.position.set(...cfg.pos);
        mesh.userData = { origin: mesh.position.clone(), speed: cfg.speed, phase: i * 1.7 };
        decor.add(mesh);

        return mesh;
    });

    // Fine golden dust.
    const dustCount = quality === 'high' ? 90 : 40;
    const dustPositions = new Float32Array(dustCount * 3);
    for (let i = 0; i < dustCount; i++) {
        dustPositions[i * 3] = (Math.random() - 0.5) * 4.5;
        dustPositions[i * 3 + 1] = (Math.random() - 0.5) * 5;
        dustPositions[i * 3 + 2] = -2.5 + Math.random() * 3.5;
    }
    const dustGeometry = new THREE.BufferGeometry();
    dustGeometry.setAttribute('position', new THREE.BufferAttribute(dustPositions, 3));
    const dust = new THREE.Points(dustGeometry, new THREE.PointsMaterial({
        color: '#b89a68', size: 0.028, transparent: true, opacity: 0.7, sizeAttenuation: true, depthWrite: false,
    }));
    decor.add(dust);

    /* Pointer interaction ------------------------------------------------ */
    const pointer = { x: 0, y: 0 };
    const eased = { x: 0, y: 0 };
    const zone = container.closest('[data-hero]') || container;

    const onPointerMove = (event) => {
        const rect = zone.getBoundingClientRect();
        pointer.x = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
        pointer.y = ((event.clientY - rect.top) / rect.height - 0.5) * 2;
    };

    if (!reduced) {
        zone.addEventListener('pointermove', onPointerMove, { passive: true });
        zone.addEventListener('pointerleave', () => { pointer.x = 0; pointer.y = 0; }, { passive: true });
    }

    /* Scroll driven camera / product move -------------------------------- */
    const scroll = { progress: 0 };

    if (!reduced) {
        gsap.registerPlugin(ScrollTrigger);
        ScrollTrigger.create({
            trigger: zone,
            start: 'top top',
            end: 'bottom top',
            scrub: 0.8,
            onUpdate: (self) => { scroll.progress = self.progress; },
        });

        // Entrance: the product rises and turns into place.
        gsap.from(rig.position, { y: -1.4, duration: 2.2, ease: 'expo.out', delay: 0.35 });
        gsap.from(rig.rotation, { y: -2.6, duration: 2.6, ease: 'expo.out', delay: 0.35 });
        gsap.from(decor.scale, { x: 0.6, y: 0.6, z: 0.6, duration: 2.4, ease: 'expo.out', delay: 0.2 });
    }

    /* Render loop --------------------------------------------------------- */
    let ready = false;

    const update = (delta, time) => {
        eased.x += (pointer.x - eased.x) * Math.min(1, delta * 3.2);
        eased.y += (pointer.y - eased.y) * Math.min(1, delta * 3.2);

        if (!reduced) {
            float.position.y = Math.sin(time * 0.9) * 0.1;
            float.rotation.z = Math.sin(time * 0.6) * 0.03;
            float.rotation.y = Math.sin(time * 0.35) * 0.22 + eased.x * 0.55 + scroll.progress * Math.PI * 1.1;
            float.rotation.x = eased.y * 0.22 + scroll.progress * 0.25;

            halo.rotation.z += delta * 0.09;
            halo2.rotation.z -= delta * 0.06;
            dust.rotation.y = time * 0.02;

            for (const pearl of pearls) {
                const { origin, speed, phase } = pearl.userData;
                pearl.position.y = origin.y + Math.sin(time * 0.5 * speed + phase) * 0.18;
                pearl.position.x = origin.x + Math.cos(time * 0.35 * speed + phase) * 0.1 - eased.x * 0.22 * speed;
            }

            decor.rotation.y = eased.x * -0.06;
            rig.position.x = scroll.progress * -0.4;
            shadow.material.opacity = 1 - scroll.progress * 0.8;

            // Smooth camera: slight parallax with the pointer, pull back while scrolling.
            camera.position.x += (eased.x * 0.35 - camera.position.x) * 0.06;
            camera.position.y += (-eased.y * 0.22 + scroll.progress * 0.9 - camera.position.y) * 0.06;
            camera.lookAt(0, scroll.progress * 0.3, 0);
        }

        if (!ready) {
            ready = true;
            requestAnimationFrame(() => container.classList.add('is-ready'));
        }
    };

    stage.start(update);

    return stage;
}
