import { Collapse } from 'bootstrap';

let previousFocus;
const mobile = () => matchMedia('(max-width: 1199.98px)').matches;

function initSidebar() {
    const sidebar = document.querySelector('.isp-sidebar');
    if (!sidebar) return;
    const panel = sidebar.querySelector('#navbarVerticalCollapse');
    const collapsed = document.documentElement.classList.contains('navbar-vertical-collapsed');
    sidebar.inert = mobile() ? !panel.classList.contains('show') : collapsed;
    document.querySelectorAll('[data-bs-target="#navbarVerticalCollapse"]').forEach(button => {
        button.setAttribute('aria-expanded', String(mobile() ? panel.classList.contains('show') : !collapsed));
    });
    sidebar.querySelectorAll('.sidebar-menu a.nav-link[href]').forEach(link => {
        if (link.href === location.href.split('?')[0]) {
            link.classList.add('active');
            link.setAttribute('aria-current', 'page');
            let submenu = link.closest('.nav.collapse');
            while (submenu) {
                submenu.classList.add('show');
                const toggle = sidebar.querySelector(`[aria-controls="${CSS.escape(submenu.id)}"]`);
                toggle?.setAttribute('aria-expanded', 'true');
                toggle?.classList.remove('collapsed');
                submenu = submenu.parentElement.closest('.nav.collapse');
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', initSidebar);
document.addEventListener('livewire:navigated', initSidebar);
document.addEventListener('navbarVerticalToggled', initSidebar);
window.addEventListener('resize', initSidebar);
document.addEventListener('click', event => {
    const toggle = event.target.closest('[data-bs-target="#navbarVerticalCollapse"]');
    if (!toggle || mobile() || !document.querySelector('.isp-sidebar')) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    window.CP?.handleNavbarClick();
}, true);
document.addEventListener('show.bs.collapse', event => {
    if (event.target.id !== 'navbarVerticalCollapse') return;
    previousFocus = document.activeElement;
    document.querySelector('.isp-sidebar')?.removeAttribute('inert');
});
document.addEventListener('shown.bs.collapse', event => {
    if (event.target.id !== 'navbarVerticalCollapse' || !mobile()) return;
    initSidebar();
    document.querySelector('.isp-sidebar-close')?.focus();
});
document.addEventListener('hidden.bs.collapse', event => {
    if (event.target.id !== 'navbarVerticalCollapse') return;
    initSidebar();
    if (mobile()) previousFocus?.focus();
});
document.addEventListener('keydown', event => {
    const sidebar = document.querySelector('.isp-sidebar');
    const panel = sidebar?.querySelector('#navbarVerticalCollapse.show');
    if (!mobile() || !panel) return;
    if (event.key === 'Escape') Collapse.getOrCreateInstance(panel, { toggle: false }).hide();
    if (event.key !== 'Tab') return;
    const focusable = [...sidebar.querySelectorAll('a[href], button, [tabindex="0"]')].filter(el => el.getClientRects().length && !el.disabled);
    const first = focusable[0], last = focusable.at(-1);
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
});
