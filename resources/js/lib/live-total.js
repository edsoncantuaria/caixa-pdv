/* Total "vivo mas calmo" (v4): contagem de ~140 ms com ease-out cúbico e
   filete mel de 3 px que cresce da esquerda a cada mudança. Com
   prefers-reduced-motion o valor pinta direto e o filete não anima. */

const DURATION_MS = 140;

const REDUCED_MOTION = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function paint(el, cents) {
    el.innerHTML = `<small>R$</small>${(cents / 100).toLocaleString('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

function runFillet(el) {
    const wrap = el.closest('.total-wrap');
    const fillet = wrap ? wrap.querySelector('.fillet') : null;
    if (!fillet || REDUCED_MOTION()) return;

    fillet.classList.remove('run');
    void fillet.offsetWidth; // reinicia a animação
    fillet.classList.add('run');
}

const states = new WeakMap();

export function setLiveTotal(el, target) {
    const cents = Math.max(0, Math.round(Number(target) || 0));
    const state = states.get(el) ?? { value: null, raf: 0 };

    if (REDUCED_MOTION()) {
        if (state.raf) window.cancelAnimationFrame(state.raf);
        state.raf = 0;
        state.value = cents;
        states.set(el, state);
        paint(el, cents);
        return;
    }

    if (state.value === cents) {
        paint(el, cents);
        return;
    }

    if (state.raf) window.cancelAnimationFrame(state.raf);
    runFillet(el); // o filete cresce a cada mudança, não só no assentamento

    const from = state.value === null ? 0 : state.value;
    const start = performance.now();
    const step = (now) => {
        const progress = Math.min(1, (now - start) / DURATION_MS);
        const eased = 1 - (1 - progress) ** 3;
        const value = Math.round(from + (cents - from) * eased);
        paint(el, value);
        if (progress < 1) {
            state.raf = window.requestAnimationFrame(step);
        } else {
            state.raf = 0;
            state.value = cents;
        }
    };
    state.raf = window.requestAnimationFrame(step);
    states.set(el, state);
}

/* Mede as barras fixas do mobile para sheets/gavetas pararem antes delas. */
export function measureFixedBars() {
    const bar = document.querySelector('.mobile-bar');
    const nav = document.querySelector('.bottomnav-shell');
    const root = document.documentElement;
    const barH = bar && getComputedStyle(bar).display !== 'none' ? bar.offsetHeight : 0;
    const navH = nav && getComputedStyle(nav).display !== 'none' ? nav.offsetHeight : 0;
    root.style.setProperty('--bar-h', `${barH}px`);
    root.style.setProperty('--nav-h', `${navH}px`);
}
