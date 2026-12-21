/**
 * GSAP + ScrollTrigger: scroll reveals, split headlines, parallax, intro.
 * Everything is wrapped in gsap.matchMedia so visitors who prefer reduced
 * motion get a static, fully visible page.
 */
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const EASE = 'expo.out';

/** Split a headline into lines of masked words (no paid plugin needed). */
function splitLines(element) {
    if (element.dataset.splitDone) {
        return [...element.querySelectorAll('.split-line > span')];
    }

    const original = element.innerHTML;
    const words = [];

    // Wrap every word (keeping inline tags such as <em>) so line breaks can be measured.
    const walk = (node, wrapper) => {
        node.childNodes.forEach((child) => {
            if (child.nodeType === Node.TEXT_NODE) {
                child.textContent.split(/(\s+)/).forEach((part) => {
                    if (!part.trim()) {
                        return;
                    }
                    const span = document.createElement('span');
                    span.style.display = 'inline-block';
                    span.textContent = part;
                    const holder = wrapper ? wrapper.cloneNode(false) : null;
                    if (holder) {
                        holder.appendChild(span);
                        holder.style.display = 'inline-block';
                    }
                    words.push(holder || span);
                });
            } else if (child.nodeName === 'BR') {
                words.push('break');
            } else if (child.nodeType === Node.ELEMENT_NODE) {
                walk(child, child);
            }
        });
    };

    walk(element, null);
    element.setAttribute('aria-label', element.textContent.trim().replace(/\s+/g, ' '));
    element.innerHTML = '';

    const probe = document.createElement('span');
    probe.setAttribute('aria-hidden', 'true');
    element.appendChild(probe);
    words.forEach((word) => {
        if (word === 'break') {
            probe.appendChild(document.createElement('br'));
        } else {
            probe.appendChild(word);
            probe.appendChild(document.createTextNode(' '));
        }
    });

    // Group the words by their vertical position => visual lines.
    const lines = [];
    let top = null;
    words.filter((w) => w !== 'break').forEach((word) => {
        const y = Math.round(word.getBoundingClientRect().top);
        if (top === null || Math.abs(y - top) > 6) {
            lines.push([]);
            top = y;
        }
        lines[lines.length - 1].push(word);
    });

    element.innerHTML = '';
    const inners = lines.map((lineWords) => {
        const line = document.createElement('span');
        line.className = 'split-line';
        line.setAttribute('aria-hidden', 'true');
        const inner = document.createElement('span');
        lineWords.forEach((word, i) => {
            inner.appendChild(word);
            if (i < lineWords.length - 1) {
                inner.appendChild(document.createTextNode(' '));
            }
        });
        line.appendChild(inner);
        element.appendChild(line);

        return inner;
    });

    element.dataset.splitDone = '1';
    element.dataset.splitOriginal = original;

    return inners;
}

function playIntro() {
    const root = document.documentElement;
    const curtain = document.querySelector('.intro-curtain');

    if (!curtain || root.classList.contains('intro-done')) {
        root.classList.add('intro-done');

        return 0;
    }

    const timeline = gsap.timeline({ onComplete: () => root.classList.add('intro-done') });
    timeline
        .fromTo(curtain.querySelectorAll('[data-intro-letter]'),
            { yPercent: 110 },
            { yPercent: 0, duration: 0.9, stagger: 0.045, ease: EASE })
        .to(curtain.querySelector('[data-intro-line]'), { scaleX: 1, duration: 0.7, ease: 'power3.inOut' }, '-=0.5')
        .to(curtain, { yPercent: -100, duration: 0.95, ease: 'power4.inOut' }, '+=0.15');

    try {
        sessionStorage.setItem('lumiere-intro', '1');
    } catch { /* private mode */ }

    return 1.55; // seconds until the page content may start animating
}

export function initAnimations() {
    const root = document.documentElement;
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: reduce)', () => {
        root.classList.remove('motion-ok');
        root.classList.add('intro-done');
        gsap.set('[data-split]', { visibility: 'visible' });
    });

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        const delay = playIntro();

        /* Split headlines ------------------------------------------------ */
        document.fonts.ready.then(() => {
            gsap.utils.toArray('[data-split]').forEach((element) => {
                const lines = splitLines(element);
                gsap.set(element, { visibility: 'visible' });

                const inView = element.getBoundingClientRect().top < window.innerHeight;

                gsap.from(lines, {
                    yPercent: 115,
                    duration: 1.25,
                    ease: EASE,
                    stagger: 0.11,
                    delay: inView ? delay + 0.05 : 0,
                    scrollTrigger: inView ? undefined : { trigger: element, start: 'top 86%', once: true },
                });
            });
            ScrollTrigger.refresh();
        });

        /* Single element reveals ------------------------------------------ */
        gsap.utils.toArray('[data-reveal]').forEach((element) => {
            const kind = element.dataset.reveal || 'up';
            const inView = element.getBoundingClientRect().top < window.innerHeight;
            const from = { opacity: 0 };

            if (kind === 'up') from.y = 44;
            if (kind === 'left') from.x = -56;
            if (kind === 'right') from.x = 56;
            if (kind === 'scale') from.scale = 0.92;
            if (kind === 'clip') {
                from.clipPath = 'inset(100% 0% 0% 0%)';
                from.opacity = 1;
            }

            gsap.fromTo(element, from, {
                opacity: 1, x: 0, y: 0, scale: 1,
                clipPath: kind === 'clip' ? 'inset(0% 0% 0% 0%)' : undefined,
                duration: kind === 'clip' ? 1.5 : 1.15,
                ease: EASE,
                delay: (inView ? delay : 0) + Number(element.dataset.delay || 0),
                scrollTrigger: inView ? undefined : { trigger: element, start: 'top 88%', once: true },
                clearProps: kind === 'clip' ? 'clipPath' : 'transform',
            });
        });

        /* Staggered groups (product grids, feature lists) ------------------ */
        gsap.utils.toArray('[data-reveal-group]').forEach((group) => {
            const children = [...group.children];

            if (!children.length) {
                return;
            }

            const inView = group.getBoundingClientRect().top < window.innerHeight;

            gsap.fromTo(children, { opacity: 0, y: 48 }, {
                opacity: 1, y: 0,
                duration: 1.05,
                ease: EASE,
                stagger: 0.09,
                delay: inView ? delay : 0,
                scrollTrigger: inView ? undefined : { trigger: group, start: 'top 86%', once: true },
                clearProps: 'transform',
            });
        });

        /* Parallax photography --------------------------------------------- */
        gsap.utils.toArray('[data-parallax]').forEach((element) => {
            const amount = Number(element.dataset.parallax || 12);

            gsap.fromTo(element, { yPercent: -amount }, {
                yPercent: amount,
                ease: 'none',
                scrollTrigger: { trigger: element.parentElement, start: 'top bottom', end: 'bottom top', scrub: 0.6 },
            });
        });

        /* Hero copy drifts away while the 3D scene keeps moving ------------- */
        const heroCopy = document.querySelector('[data-hero-copy]');
        if (heroCopy) {
            gsap.to(heroCopy, {
                yPercent: -18, opacity: 0.15, ease: 'none',
                scrollTrigger: { trigger: '[data-hero]', start: 'top top', end: 'bottom 35%', scrub: 0.5 },
            });
        }

        /* Number counters ---------------------------------------------------- */
        gsap.utils.toArray('[data-count]').forEach((element) => {
            const target = Number(element.dataset.count);
            const decimals = (element.dataset.count.split('.')[1] || '').length;
            const counter = { value: 0 };

            gsap.to(counter, {
                value: target, duration: 2, ease: 'power2.out',
                scrollTrigger: { trigger: element, start: 'top 90%', once: true },
                onUpdate: () => { element.textContent = counter.value.toFixed(decimals); },
            });
        });

        return () => ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
    });

    // Fail-safe: never leave content invisible if something goes wrong.
    window.addEventListener('load', () => {
        setTimeout(() => {
            root.classList.add('intro-done');
            ScrollTrigger.refresh();
        }, 4000);
    });
}

/** Animate freshly inserted content (quick view, cart drawer). */
export function revealInserted(container) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    gsap.fromTo(container.querySelectorAll('[data-stagger]'), { opacity: 0, y: 18 }, {
        opacity: 1, y: 0, duration: 0.7, ease: EASE, stagger: 0.06, clearProps: 'all',
    });
}
