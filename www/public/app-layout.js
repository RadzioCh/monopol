document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-games-toggle]');
    const list = document.querySelector('[data-games-list]');
    if (!toggle || !list) return;

    toggle.addEventListener('click', () => {
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!expanded));
        toggle.setAttribute('aria-label', expanded
            ? 'Rozwiń listę aktywnych gier'
            : 'Zwiń listę aktywnych gier');
        toggle.textContent = expanded ? '+' : '−';
        list.hidden = expanded;
    });
});
