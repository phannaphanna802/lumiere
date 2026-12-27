/**
 * Storefront JavaScript (ES modules, bundled by Vite).
 *
 *  - Alpine.js      small UI interactions (drawer, modal, gallery, filters)
 *  - GSAP           scroll + intro animations            (modules/animations.js)
 *  - Three.js       homepage 3D hero, lazy loaded on demand (three/*)
 *
 * Laravel renders every page with Blade; JavaScript only enhances it.
 */
import Alpine from 'alpinejs';
import { registerThemeToggle } from './modules/theme.js';
import { initAnimations, revealInserted } from './modules/animations.js';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function request(url, { method = 'GET', body = null, json = true } = {}) {
    const response = await fetch(url, {
        method,
        body,
        credentials: 'same-origin',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf(),
            Accept: json ? 'application/json' : 'text/html',
        },
    });

    return response;
}

/* ------------------------------------------------------------------ stores */

document.addEventListener('alpine:init', () => {
    registerThemeToggle(Alpine);

    Alpine.store('toast', {
        items: [],
        push(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => this.dismiss(id), 4200);
        },
        dismiss(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    });

    Alpine.store('cart', {
        open: false,
        loading: false,
        count: Number(document.body.dataset.cartCount || 0),
        html: '',

        async show() {
            this.open = true;
            await this.refresh();
        },

        async refresh() {
            this.loading = true;
            try {
                const response = await request(document.body.dataset.cartDrawerUrl, { json: false });
                this.html = await response.text();
            } finally {
                this.loading = false;
            }
        },

        /** Submit an add / update / remove form without leaving the page. */
        async submit(form, { openDrawer = true } = {}) {
            const submitter = form.querySelector('[type="submit"]');
            submitter?.setAttribute('disabled', 'disabled');

            try {
                const response = await request(form.action, { method: 'POST', body: new FormData(form) });

                // Session expired, validation redirect, buy-now ... => let the browser do a normal submit.
                if (response.redirected || ![200, 422].includes(response.status)) {
                    form.submit();

                    return;
                }

                const data = await response.json();
                this.count = data.count ?? this.count;

                if (!data.success) {
                    Alpine.store('toast').push(data.message || 'Something went wrong.', 'error');
                    if (this.open) await this.refresh();

                    return;
                }

                Alpine.store('quickView').open = false;

                if (openDrawer) {
                    await this.show();
                } else {
                    await this.refresh();
                }
            } catch {
                form.submit();
            } finally {
                submitter?.removeAttribute('disabled');
            }
        },
    });

    Alpine.store('quickView', {
        open: false,
        loading: false,
        html: '',

        async show(url) {
            this.open = true;
            this.loading = true;
            this.html = '';

            try {
                const response = await request(url, { json: false });
                this.html = response.ok ? await response.text() : '<p class="p-10 text-center">This product is not available.</p>';
            } finally {
                this.loading = false;
                requestAnimationFrame(() => {
                    const panel = document.querySelector('[data-quick-view-body]');
                    if (panel) revealInserted(panel);
                });
            }
        },
    });

    Alpine.store('ui', { menu: false, search: false });

    /* ---------------------------------------------------------------- components */

    // Sticky header that turns solid after scrolling.
    Alpine.data('siteHeader', () => ({
        scrolled: false,
        init() {
            const update = () => { this.scrolled = window.scrollY > 24; };
            update();
            window.addEventListener('scroll', update, { passive: true });
        },
    }));

    // Rotating announcement bar.
    Alpine.data('announcements', (total) => ({
        index: 0,
        init() {
            if (total > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                setInterval(() => { this.index = (this.index + 1) % total; }, 4500);
            }
        },
    }));

    // Quantity stepper.
    Alpine.data('quantity', (initial = 1, max = 20) => ({
        value: initial,
        max,
        decrease() { this.value = Math.max(1, Number(this.value) - 1); },
        increase() { this.value = Math.min(this.max, Number(this.value) + 1); },
        clamp() { this.value = Math.min(this.max, Math.max(1, parseInt(this.value, 10) || 1)); },
    }));

    // Product purchase box: variant selection updates price / stock labels.
    // (Display only - the server re-reads the real price when adding to the cart.)
    Alpine.data('purchase', (config) => ({
        variants: config.variants || [],
        variantId: config.variantId || null,
        base: config.base,
        qty: 1,
        get current() {
            return this.variants.find((v) => v.id === this.variantId) || this.base;
        },
        get maxQty() {
            return Math.max(1, Math.min(config.maxPerItem, this.current.stock));
        },
        select(id) {
            this.variantId = id;
            this.qty = Math.min(this.qty, this.maxQty);
        },
        decrease() { this.qty = Math.max(1, this.qty - 1); },
        increase() { this.qty = Math.min(this.maxQty, this.qty + 1); },
    }));

    // Product photo gallery with hover zoom.
    Alpine.data('gallery', (images) => ({
        images,
        active: 0,
        mode: 'photo',
        zoomed: false,
        origin: '50% 50%',
        select(index) {
            this.active = index;
            this.mode = 'photo';
        },
        move(event) {
            const rect = event.currentTarget.getBoundingClientRect();
            const x = ((event.clientX - rect.left) / rect.width) * 100;
            const y = ((event.clientY - rect.top) / rect.height) * 100;
            this.origin = `${x.toFixed(1)}% ${y.toFixed(1)}%`;
        },
    }));

    // Wishlist heart.
    Alpine.data('wishlist', (active, url, loginUrl) => ({
        active,
        busy: false,
        async toggle() {
            if (!document.body.dataset.auth) {
                window.location.href = loginUrl;

                return;
            }

            this.busy = true;
            try {
                const response = await request(url, { method: 'POST' });
                if (!response.ok) throw new Error();
                const data = await response.json();
                this.active = data.added;
                Alpine.store('toast').push(data.message);
                document.querySelectorAll('[data-wishlist-count]').forEach((el) => {
                    el.textContent = data.count;
                    el.classList.toggle('hidden', data.count < 1);
                });
            } catch {
                Alpine.store('toast').push('Please try again.', 'error');
            } finally {
                this.busy = false;
            }
        },
    }));

    // Horizontal slider (testimonials).
    Alpine.data('slider', () => ({
        atStart: true,
        atEnd: false,
        init() {
            this.update();
        },
        track() { return this.$refs.track; },
        update() {
            const el = this.track();
            this.atStart = el.scrollLeft < 8;
            this.atEnd = el.scrollLeft + el.clientWidth > el.scrollWidth - 8;
        },
        step(direction) {
            const el = this.track();
            const card = el.firstElementChild;
            el.scrollBy({ left: direction * ((card?.offsetWidth || 320) + 24), behavior: 'smooth' });
        },
    }));

    // Checkout: the totals of each delivery method are rendered by the server;
    // this only switches which one is visible.
    Alpine.data('checkout', (delivery, payment) => ({ delivery, payment }));

    Alpine.data('supportChat', (endpoint) => ({
        open: false,
        busy: false,
        draft: '',
        messages: [{ role: 'assistant', text: 'Hello! How can I help with products, shipping, or returns?' }],
        async send() {
            const message = this.draft.trim();
            if (!message || this.busy) return;

            this.messages.push({ role: 'user', text: message });
            this.draft = '';
            this.busy = true;
            this.$nextTick(() => { this.$refs.messages.scrollTop = this.$refs.messages.scrollHeight; });

            try {
                const body = new FormData();
                body.append('message', message);
                const response = await request(endpoint, { method: 'POST', body });
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Please try again shortly.');
                this.messages.push({ role: 'assistant', text: data.answer });
            } catch (error) {
                this.messages.push({ role: 'assistant', text: error.message || 'I could not reach support just now. Please try again.' });
            } finally {
                this.busy = false;
                this.$nextTick(() => { this.$refs.messages.scrollTop = this.$refs.messages.scrollHeight; });
            }
        },
    }));
});

window.Alpine = Alpine;
Alpine.start();

/* ------------------------------------------------------------------ flash messages => toasts */

document.querySelectorAll('[data-flash]').forEach((element) => {
    Alpine.store('toast').push(element.dataset.flash, element.dataset.flashType || 'success');
});

/* ------------------------------------------------------------------ animations */

initAnimations();

/* ------------------------------------------------------------------ lazy 3D
   Three.js is a separate chunk: it is only downloaded when a 3D stage is
   about to be shown, after the page itself is interactive.                */

const whenIdle = (callback) => ('requestIdleCallback' in window
    ? window.requestIdleCallback(callback, { timeout: 1800 })
    : setTimeout(callback, 400));

function mount3d(container, loader) {
    if (!container || container.dataset.mounted) {
        return;
    }

    container.dataset.mounted = '1';

    import('./three/stage.js')
        .then(({ webglAvailable }) => {
            if (!webglAvailable()) {
                throw new Error('WebGL unavailable');
            }

            return loader();
        })
        .then((init) => init(container))
        .catch(() => {
            // Any failure keeps the fallback product photo visible.
            container.classList.add('is-fallback');
        });
}

const hero = document.querySelector('[data-hero-stage]');

if (hero) {
    const start = () => whenIdle(() => mount3d(hero, () => import('./three/hero.js').then((m) => m.initHero)));
    document.readyState === 'complete' ? start() : window.addEventListener('load', start, { once: true });
}

