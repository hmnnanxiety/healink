const toggle = document.getElementById('menu-toggle');
const links = document.getElementById('sidebar-links');
const compact = window.matchMedia('(max-width: 50rem)');

function setMenuOpen(open) {
    links.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
}

function syncMenu() {
    toggle.hidden = !compact.matches;
    setMenuOpen(!compact.matches || links.contains(document.activeElement));
}

toggle.addEventListener('click', () => setMenuOpen(links.hidden));
compact.addEventListener('change', syncMenu);
syncMenu();
