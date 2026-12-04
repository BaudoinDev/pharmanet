const focusable = root => [...root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex="0"]')].filter(node => !node.hidden && node.getClientRects().length);

// One active drawer: preserve existing inert state and return focus on close.
let activeDrawer;
function openDrawer(drawer, opener, close) {
    activeDrawer?.close();
    const previous = document.activeElement;
    const inertStates = [];
    for (const node of document.body.children) {
        if (node === drawer || node.contains(drawer) || node.matches('.pn-menu-backdrop, .cart-overlay, script, style, link')) continue;
        inertStates.push([node, node.inert]);
        node.inert = true;
    }
    drawer.inert = false;
    drawer.setAttribute('role', 'dialog');
    drawer.setAttribute('aria-modal', 'true');
    const keydown = event => {
        if (event.key === 'Escape') { event.preventDefault(); close(); return; }
        if (event.key !== 'Tab') return;
        const nodes = focusable(drawer);
        const first = nodes[0], last = nodes.at(-1);
        if (!first) { event.preventDefault(); return; }
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    };
    document.addEventListener('keydown', keydown);
    activeDrawer = { drawer, close, cleanup() {
        document.removeEventListener('keydown', keydown);
        for (const [node, wasInert] of inertStates) node.inert = wasInert;
        drawer.removeAttribute('aria-modal');
        drawer.removeAttribute('role');
        activeDrawer = undefined;
        (opener || previous)?.focus();
    } };
    requestAnimationFrame(() => {
        if (activeDrawer?.drawer === drawer) (focusable(drawer).find(node => node.matches('[data-pn-close], .cart-close')) || focusable(drawer)[0])?.focus();
    });
}

function init() {
    const sidebar = document.getElementById('workspace-navigation');
    const toggle = document.getElementById('pn-menu-toggle');
    if (sidebar && toggle) {
        const mobile = matchMedia('(max-width: 991.98px)');
        const backdrop = document.getElementById('pn-menu-backdrop');
        const close = (restoreFocus = true) => {
            const wasOpen = sidebar.dataset.open === 'true';
            sidebar.dataset.open = 'false';
            backdrop.hidden = true;
            document.body.classList.remove('pn-menu-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Ouvrir le menu');
            if (activeDrawer?.drawer === sidebar) activeDrawer.cleanup();
            sidebar.inert = mobile.matches;
            if (wasOpen && restoreFocus && mobile.matches) toggle.focus();
        };
        toggle.addEventListener('click', () => {
            if (sidebar.dataset.open === 'true') { close(); return; }
            sidebar.dataset.open = 'true';
            backdrop.hidden = false;
            sidebar.inert = false;
            document.body.classList.add('pn-menu-open');
            toggle.setAttribute('aria-expanded', 'true');
            toggle.setAttribute('aria-label', 'Fermer le menu');
            openDrawer(sidebar, toggle, close);
        });
        sidebar.querySelector('[data-pn-close]')?.addEventListener('click', () => close());
        backdrop.addEventListener('click', () => close());
        sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', () => { if (mobile.matches) close(); }));
        mobile.addEventListener('change', () => close(false));
        close(false);
    }

    document.querySelectorAll('.sidebar .nav-link.active').forEach(link => link.setAttribute('aria-current', 'page'));
    document.querySelectorAll('.pn-table-scroll').forEach((region, index) => {
        const hint = document.createElement('p');
        hint.className = 'pn-table-hint';
        hint.id = 'pn-table-hint-' + index;
        hint.textContent = 'Faites défiler le tableau pour voir toutes les colonnes.';
        region.before(hint);
        const refresh = () => {
            const overflow = region.scrollWidth > region.clientWidth + 1;
            hint.hidden = !overflow;
            region.tabIndex = overflow ? 0 : -1;
            if (overflow) region.setAttribute('aria-describedby', hint.id);
            else region.removeAttribute('aria-describedby');
        };
        new ResizeObserver(refresh).observe(region);
        refresh();
    });

    for (const button of document.querySelectorAll('[data-pn-notification-toggle]')) {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        if (!panel) continue;
        const close = () => { panel.hidden = true; button.setAttribute('aria-expanded', 'false'); };
        button.addEventListener('click', () => { const open = panel.hidden; panel.hidden = !open; button.setAttribute('aria-expanded', String(open)); });
        document.addEventListener('click', event => { if (!button.contains(event.target) && !panel.contains(event.target)) close(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden) { close(); button.focus(); } });
        close();
    }

    const cart = document.getElementById('cartDrawer');
    if (cart) {
        cart.inert = !cart.classList.contains('open');
        new MutationObserver(() => {
            const open = cart.classList.contains('open');
            document.getElementById('cartToggle')?.setAttribute('aria-expanded', String(open));
            if (open && activeDrawer?.drawer !== cart) openDrawer(cart, document.activeElement, () => window.toggleCart());
            if (!open && activeDrawer?.drawer === cart) activeDrawer.cleanup();
            cart.inert = !open;
        }).observe(cart, { attributes: true, attributeFilter: ['class'] });
    }
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();


// Finite entrance animations; every element remains visible without JavaScript.
function initVisualMotion() {
    const preference = matchMedia('(prefers-reduced-motion: reduce)');
    const animations = new Set();
    if (!('IntersectionObserver' in window) || !Element.prototype.animate || preference.matches) return;
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            observer.unobserve(entry.target);
            if (preference.matches) continue;
            const animation = entry.target.animate([
                { opacity: 0, transform: 'translateY(16px)' },
                { opacity: 1, transform: 'translateY(0)' },
            ], { duration: 650, easing: 'cubic-bezier(.22,1,.36,1)', fill: 'none' });
            animations.add(animation);
            animation.finished.then(() => animations.delete(animation)).catch(() => animations.delete(animation));
        }
    }, { threshold: 0.12 });
    document.querySelectorAll('[data-pn-reveal]').forEach(element => observer.observe(element));
    const heading = document.querySelector('.pn-workspace .main-content > :first-child');
    if (heading) observer.observe(heading);
    preference.addEventListener('change', event => {
        if (!event.matches) return;
        observer.disconnect();
        animations.forEach(animation => animation.cancel());
        animations.clear();
    });
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initVisualMotion);
else initVisualMotion();
