<style>
  /* ── Toast container ── */
  #pn-toast-container {
    position: fixed; bottom: 1.75rem; right: 1.75rem;
    z-index: 99999; display: flex; flex-direction: column;
    gap: .65rem; align-items: flex-end;
    pointer-events: none;
  }

  .pn-toast {
    background: #fff;
    border-radius: .875rem;
    box-shadow: 0 8px 32px rgba(0,0,0,.13), 0 2px 8px rgba(0,0,0,.06);
    padding: 1rem 1.1rem 1rem 1.1rem;
    width: min(340px, calc(100vw - 2rem));
    display: flex; align-items: flex-start; gap: .75rem;
    pointer-events: all;
    /* Animation */
    opacity: 0; transform: translateY(12px) scale(.97);
    transition: opacity .22s ease, transform .22s ease;
    position: relative;
  }
  .pn-toast.show {
    opacity: 1; transform: translateY(0) scale(1);
  }
  .pn-toast.hide {
    opacity: 0; transform: translateY(8px) scale(.97);
  }

  /* Icône selon le type */
  .pn-toast-icon {
    width: 32px; height: 32px; border-radius: .55rem; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem; margin-top: .05rem;
  }
  .pn-toast-icon.success { background: #f0fdf4; color: #16a34a; }
  .pn-toast-icon.error   { background: #fef2f2; color: #dc2626; }
  .pn-toast-icon.warning { background: #fffbeb; color: #d97706; }
  .pn-toast-icon.info    { background: #eff6ff; color: #2563eb; }
  .pn-toast-icon.default { background: #f8fafc; color: #475569; }

  .pn-toast-body { flex: 1; min-width: 0; padding-right: 1rem; }
  .pn-toast-title {
    font-size: .875rem; font-weight: 700; color: #0f172a;
    line-height: 1.3; margin-bottom: .2rem;
  }
  .pn-toast-msg {
    font-size: .8rem; color: #6b7280; line-height: 1.55; margin: 0;
  }

  .pn-toast-close {
    position: absolute; top: .75rem; right: .85rem;
    background: none; border: none; cursor: pointer;
    color: #94a3b8; font-size: 1.05rem; line-height: 1;
    padding: 0; transition: color .15s;
  }
  .pn-toast-close:hover { color: #374151; }
</style>

<div id="pn-toast-container"></div>

<script>
const PNToast = (() => {
  const container = document.getElementById('pn-toast-container');

  const ICONS = {
    success: 'ti ti-circle-check',
    error:   'ti ti-alert-circle',
    warning: 'ti ti-alert-triangle',
    info:    'ti ti-info-circle',
    default: 'ti ti-bell',
  };

  function show(title, msg, type = 'default', duration = 4500) {
    const t = document.createElement('div');
    t.className = 'pn-toast';

    const kind = Object.prototype.hasOwnProperty.call(ICONS, type) ? type : 'default';
    t.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    const icon = document.createElement('div');
    icon.className = 'pn-toast-icon ' + kind;
    const glyph = document.createElement('i');
    glyph.className = ICONS[kind];
    glyph.setAttribute('aria-hidden', 'true');
    icon.appendChild(glyph);
    const body = document.createElement('div');
    body.className = 'pn-toast-body';
    const heading = document.createElement('div');
    heading.className = 'pn-toast-title';
    heading.textContent = String(title ?? '');
    body.appendChild(heading);
    if (msg) {
      const message = document.createElement('p');
      message.className = 'pn-toast-msg';
      message.textContent = String(msg);
      body.appendChild(message);
    }
    const closeButton = document.createElement('button');
    closeButton.className = 'pn-toast-close';
    closeButton.type = 'button';
    closeButton.setAttribute('aria-label', 'Fermer la notification');
    closeButton.textContent = '×';
    closeButton.addEventListener('click', () => close(t));
    t.append(icon, body, closeButton);

    container.appendChild(t);

    // Trigger animation
    requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('show')));

    if (duration > 0) {
      setTimeout(() => PNToast.close(t), duration);
    }

    return t;
  }

  function close(el) {
    if (!el) return;
    el.classList.add('hide');
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) { el.remove(); return; }
    el.addEventListener('transitionend', () => el.remove(), { once: true });
    setTimeout(() => el.remove(), 400);
  }

  return { show, close };
})();

/* ── Auto-affichage depuis les variables de session Laravel ── */
document.addEventListener('DOMContentLoaded', () => {
  @if(session('success'))
    PNToast.show('Succès', @json(session('success')), 'success');
  @endif

  @if(session('error'))
    PNToast.show('Erreur', @json(session('error')), 'error');
  @endif

  @if(session('warning'))
    PNToast.show('Attention', @json(session('warning')), 'warning');
  @endif

  @if(session('info'))
    PNToast.show('Information', @json(session('info')), 'info');
  @endif

  @if(session('status'))
    PNToast.show('Information', @json(session('status')), 'info');
  @endif

  @if(session('pharmacie_registered'))
    PNToast.show('Demande envoyée', @json(session('pharmacie_registered')), 'success', 7000);
  @endif

  @if($errors->any())
    PNToast.show('Erreur de validation', @json($errors->first()), 'error', 6000);
  @endif
});
</script>
