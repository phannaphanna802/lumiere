/**
 * LUMIÈRE - procedural 3D packaging models.
 *
 * Every model is built in code from primitive / lathe geometry, so there are
 * no model files to download and nothing to license: the bottles are original.
 * Each builder returns a THREE.Group that is centred and normalised to the
 * same height, ready for the hero scene and the product viewer.
 */
import * as THREE from 'three';

const GOLD = '#c8ad82';
const IVORY = '#f3ede2';
const INK = '#342b27';

/* ------------------------------------------------------------------ helpers */

const lathe = (profile, segments = 72) =>
    new THREE.LatheGeometry(profile.map(([x, y]) => new THREE.Vector2(x, y)), segments);

/** Canvas texture for printed labels - no image download needed. */
export function createLabelTexture({
    title = 'LUMIÈRE',
    line1 = 'Radiance Serum',
    line2 = '30 ml · 1.0 fl oz',
    background = '#f4efe6',
    ink = INK,
    width = 1024,
    height = 640,
} = {}) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');

    if (background) {
        ctx.fillStyle = background;
        ctx.fillRect(0, 0, width, height);
    }

    ctx.fillStyle = ink;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    const serif = '"Cormorant Garamond Variable", "Cormorant Garamond", Georgia, serif';
    const sans = '"Jost Variable", "Jost", Helvetica, Arial, sans-serif';

    // Wordmark with manual letter spacing.
    ctx.font = `500 ${Math.round(height * 0.17)}px ${serif}`;
    drawSpaced(ctx, title, width / 2, height * 0.36, height * 0.035);

    ctx.globalAlpha = 0.55;
    ctx.fillRect(width / 2 - width * 0.05, height * 0.52, width * 0.1, Math.max(2, height * 0.004));
    ctx.globalAlpha = 1;

    ctx.font = `400 ${Math.round(height * 0.062)}px ${sans}`;
    drawSpaced(ctx, line1.toUpperCase(), width / 2, height * 0.64, height * 0.016);

    ctx.globalAlpha = 0.7;
    ctx.font = `400 ${Math.round(height * 0.046)}px ${sans}`;
    drawSpaced(ctx, line2, width / 2, height * 0.78, height * 0.008);
    ctx.globalAlpha = 1;

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 8;

    return texture;
}

function drawSpaced(ctx, text, x, y, spacing) {
    const chars = [...text];
    const total = chars.reduce((sum, ch) => sum + ctx.measureText(ch).width + spacing, -spacing);
    let cursor = x - total / 2;

    ctx.textAlign = 'left';
    for (const ch of chars) {
        ctx.fillText(ch, cursor, y);
        cursor += ctx.measureText(ch).width + spacing;
    }
    ctx.textAlign = 'center';
}

/** A printed label wrapped around the front of a cylindrical body. */
function wrapLabel(radius, height, y, texture, arc = Math.PI * 0.86, transparent = false) {
    const geometry = new THREE.CylinderGeometry(radius, radius, height, 64, 1, true, -arc / 2, arc);
    const material = new THREE.MeshStandardMaterial({
        map: texture,
        roughness: 0.82,
        metalness: 0,
        transparent,
        side: THREE.FrontSide,
    });
    const mesh = new THREE.Mesh(geometry, material);
    mesh.position.y = y;

    return mesh;
}

function materials(color, quality) {
    const tint = new THREE.Color(color);
    const high = quality === 'high';

    return {
        // Real refraction on capable devices, cheap transparency elsewhere.
        glass: new THREE.MeshPhysicalMaterial({
            color: high ? '#ffffff' : tint,
            roughness: 0.06,
            metalness: 0,
            transmission: high ? 1 : 0,
            thickness: high ? 0.35 : 0,
            ior: 1.48,
            attenuationColor: tint,
            attenuationDistance: 0.9,
            transparent: !high,
            opacity: high ? 1 : 0.42,
            clearcoat: 1,
            clearcoatRoughness: 0.05,
            envMapIntensity: 1.25,
            side: THREE.DoubleSide,
        }),
        frosted: new THREE.MeshPhysicalMaterial({
            color: tint.clone().lerp(new THREE.Color('#ffffff'), 0.55),
            roughness: 0.42,
            metalness: 0,
            transmission: high ? 0.55 : 0,
            thickness: high ? 0.5 : 0,
            transparent: !high,
            opacity: high ? 1 : 0.9,
            clearcoat: 0.6,
            clearcoatRoughness: 0.35,
            envMapIntensity: 1.0,
        }),
        liquid: new THREE.MeshPhysicalMaterial({
            color: tint,
            roughness: 0.18,
            metalness: 0,
            transmission: high ? 0.35 : 0,
            thickness: 0.6,
            transparent: !high,
            opacity: high ? 1 : 0.88,
            envMapIntensity: 0.8,
        }),
        gold: new THREE.MeshStandardMaterial({ color: GOLD, metalness: 1, roughness: 0.3, envMapIntensity: 1.2 }),
        matte: new THREE.MeshStandardMaterial({ color: IVORY, roughness: 0.62, metalness: 0 }),
        tinted: new THREE.MeshStandardMaterial({ color: tint, roughness: 0.5, metalness: 0 }),
    };
}

/* ------------------------------------------------------------------ models */

/** Dropper serum bottle. */
function serum(m, label) {
    const group = new THREE.Group();

    const body = new THREE.Mesh(
        lathe([[0, 0], [0.5, 0], [0.56, 0.05], [0.56, 1.02], [0.5, 1.14], [0.3, 1.22], [0.24, 1.28], [0.24, 1.42]]),
        m.glass,
    );
    body.renderOrder = 2;

    const liquid = new THREE.Mesh(
        lathe([[0, 0.05], [0.47, 0.05], [0.51, 0.09], [0.51, 0.9], [0, 0.9]]),
        m.liquid,
    );

    const pipette = new THREE.Mesh(new THREE.CylinderGeometry(0.035, 0.022, 1.15, 16), m.matte);
    pipette.position.y = 0.82;

    const collar = new THREE.Mesh(
        lathe([[0, 1.38], [0.285, 1.38], [0.3, 1.4], [0.3, 1.62], [0.285, 1.64], [0, 1.64]]),
        m.gold,
    );

    const bulb = new THREE.Mesh(
        lathe([[0, 1.64], [0.2, 1.64], [0.215, 1.72], [0.2, 2.02], [0.15, 2.14], [0.07, 2.19], [0, 2.2]]),
        m.matte,
    );

    group.add(liquid, pipette, body, collar, bulb, wrapLabel(0.566, 0.62, 0.52, label));

    return group;
}

/** Cream jar with a metal lid. */
function jar(m, label) {
    const group = new THREE.Group();

    const body = new THREE.Mesh(
        lathe([[0, 0], [0.8, 0], [0.88, 0.07], [0.88, 0.66], [0.82, 0.72], [0.74, 0.74], [0.74, 0.8]]),
        m.frosted,
    );

    const cream = new THREE.Mesh(new THREE.CylinderGeometry(0.78, 0.76, 0.6, 64), m.matte);
    cream.position.y = 0.4;

    const lid = new THREE.Mesh(
        lathe([[0, 1.16], [0.86, 1.16], [0.91, 1.11], [0.91, 0.78], [0.89, 0.76], [0, 0.76]]),
        m.gold,
    );

    group.add(cream, body, lid, wrapLabel(0.886, 0.42, 0.37, label, Math.PI * 0.7, true));

    return group;
}

/** Pump bottle (cleansers, lotions). */
function pump(m, label) {
    const group = new THREE.Group();

    const body = new THREE.Mesh(
        lathe([[0, 0], [0.5, 0], [0.56, 0.06], [0.56, 1.5], [0.5, 1.62], [0.24, 1.7], [0.22, 1.8]]),
        m.frosted,
    );

    const collar = new THREE.Mesh(
        lathe([[0, 1.76], [0.25, 1.76], [0.26, 1.78], [0.26, 1.96], [0.2, 2.0], [0, 2.0]]),
        m.gold,
    );

    const stem = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, 0.3, 24), m.gold);
    stem.position.y = 2.14;

    const head = new THREE.Mesh(
        lathe([[0, 2.26], [0.19, 2.26], [0.2, 2.28], [0.2, 2.4], [0.17, 2.44], [0, 2.44]], 48),
        m.gold,
    );

    const spout = new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.06, 0.48, 20), m.gold);
    spout.rotation.z = Math.PI / 2 + 0.16;
    spout.position.set(0.34, 2.32, 0);

    group.add(body, collar, stem, head, spout, wrapLabel(0.566, 0.78, 0.78, label));

    return group;
}

/** Squeeze tube standing on its cap. */
function tube(m, label) {
    const group = new THREE.Group();

    const cap = new THREE.Mesh(
        lathe([[0, 0], [0.34, 0], [0.37, 0.03], [0.37, 0.42], [0.35, 0.45], [0, 0.45]]),
        m.gold,
    );

    // Body: a circle at the cap that flattens into the crimped seal at the top.
    const rings = 28;
    const segments = 56;
    const positions = [];
    const uvs = [];
    const indices = [];
    const bottom = 0.45;
    const top = 2.3;

    for (let r = 0; r <= rings; r++) {
        const t = r / rings;
        const y = bottom + (top - bottom) * t;
        const rx = 0.36 + 0.13 * Math.pow(t, 1.2);                // gets wider ...
        const rz = Math.max(0.012, 0.36 * (1 - Math.pow(t, 2.4))); // ... and flatter

        for (let s = 0; s <= segments; s++) {
            // The seam (u = 0 / 1) sits at the back; u = 0.5 is the front (+Z).
            const a = (s / segments) * Math.PI * 2 + Math.PI;
            positions.push(Math.sin(a) * rx, y, Math.cos(a) * rz);
            uvs.push(s / segments, t);
        }
    }

    for (let r = 0; r < rings; r++) {
        for (let s = 0; s < segments; s++) {
            const a = r * (segments + 1) + s;
            const b = a + segments + 1;
            indices.push(a, a + 1, b, b, a + 1, b + 1);
        }
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();

    const body = new THREE.Mesh(
        geometry,
        new THREE.MeshStandardMaterial({ map: label, roughness: 0.55, metalness: 0, side: THREE.DoubleSide }),
    );

    const seal = new THREE.Mesh(new THREE.BoxGeometry(0.98, 0.14, 0.03), m.matte);
    seal.position.y = top + 0.05;

    group.add(cap, body, seal);

    return group;
}

const BUILDERS = { serum, jar, pump, tube };

const LABEL_PRESETS = {
    serum: { line2: '30 ml · 1.0 fl oz' },
    jar: { line2: '50 ml · 1.7 fl oz', background: null },
    pump: { line2: '150 ml · 5.0 fl oz' },
    tube: { line2: '50 ml · 1.7 fl oz', width: 1536, height: 1536 },
};

/**
 * @param {'serum'|'jar'|'pump'|'tube'} type
 * @param {{color?: string, quality?: 'high'|'low', name?: string}} options
 */
export function buildModel(type, { color = '#d6c2a2', quality = 'high', name = 'Skincare' } = {}) {
    const key = BUILDERS[type] ? type : 'serum';
    const preset = LABEL_PRESETS[key];
    let label;

    if (key === 'tube') {
        // The tube is printed all around: draw the artwork in the middle band of a square canvas.
        label = createTubeTexture(name, preset.line2);
    } else {
        label = createLabelTexture({ line1: name, ...preset });
    }

    const model = BUILDERS[key](materials(color, quality), label);

    // Centre the model and normalise its height so every type frames the same way.
    const box = new THREE.Box3().setFromObject(model);
    const size = box.getSize(new THREE.Vector3());
    const centre = box.getCenter(new THREE.Vector3());
    const scale = (key === 'jar' ? 1.75 : 2.5) / size.y;

    model.position.sub(centre);

    const wrapper = new THREE.Group();
    wrapper.add(model);
    wrapper.scale.setScalar(scale);
    wrapper.userData.dispose = () => {
        label.dispose();
        wrapper.traverse((child) => {
            if (child.isMesh) {
                child.geometry.dispose();
                child.material.dispose();
            }
        });
    };

    return wrapper;
}

function createTubeTexture(name, line2) {
    const size = 1024;
    const canvas = document.createElement('canvas');
    canvas.width = size * 2;
    canvas.height = size;
    const ctx = canvas.getContext('2d');

    ctx.fillStyle = IVORY;
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    // v runs from the cap (bottom of the canvas) to the seal, so the artwork is
    // drawn upright in the upper half; u = 0.5 is the front of the tube.
    ctx.fillStyle = INK;
    const serif = '"Cormorant Garamond Variable", "Cormorant Garamond", Georgia, serif';
    const sans = '"Jost Variable", "Jost", Helvetica, Arial, sans-serif';
    const cx = canvas.width / 2;

    ctx.font = `500 ${size * 0.105}px ${serif}`;
    drawSpaced(ctx, 'LUMIÈRE', cx, size * 0.36, size * 0.02);
    ctx.globalAlpha = 0.55;
    ctx.fillRect(cx - 40, size * 0.46, 80, 3);
    ctx.globalAlpha = 1;
    ctx.font = `400 ${size * 0.036}px ${sans}`;
    drawSpaced(ctx, name.toUpperCase(), cx, size * 0.53, size * 0.01);
    ctx.globalAlpha = 0.7;
    ctx.font = `400 ${size * 0.028}px ${sans}`;
    drawSpaced(ctx, line2, cx, size * 0.6, size * 0.005);
    ctx.globalAlpha = 1;

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 8;

    return texture;
}
