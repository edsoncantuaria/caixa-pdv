export function activeSectionId(sections, line) {
    let active = sections[0].id;
    sections.forEach((section) => {
        if (section.getBoundingClientRect().top <= line) active = section.id;
    });

    return active;
}

export const landingTape = () => ({
    current: '',
    init() {
        const sections = [...document.querySelectorAll('[data-tape-section]')];
        if (sections.length === 0) return;

        this.current = sections[0].id;
        let ticking = false;
        const update = () => {
            ticking = false;
            this.current = activeSectionId(sections, window.innerHeight * 0.4);
        };

        window.addEventListener('scroll', () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });
        window.addEventListener('resize', update, { passive: true });
        update();
    },
});
