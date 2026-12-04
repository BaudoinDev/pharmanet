@include('components.safe-dom')
<script>
const SEARCH_URL = '{{ route('recherche') }}';

let userLat = null, userLng = null;

/* ── Geolocation ─────────────────────────────────────────────────── */
async function useGeolocation() {
  const button = document.getElementById('locationButton');
  const feedback = document.getElementById('location-feedback');
  button.disabled = true;
  feedback.textContent = 'Localisation en cours…';
  try {
    const position = await fetchPosition();
    userLat = position.coords.latitude;
    userLng = position.coords.longitude;
    feedback.textContent = 'Localisation activée. Les résultats sont triés par distance.';
    if (document.getElementById('searchInput').value.trim().length >= 2) await doSearch();
  } catch {
    feedback.textContent = 'Localisation indisponible ou refusée. Vous pouvez rechercher sans localisation.';
  } finally { button.disabled = false; }
}

/* ── Distance (Haversine) ────────────────────────────────────────── */
function haversine(lat1, lon1, lat2, lon2) {
  const R = 6371;
  const dLat = (lat2 - lat1) * Math.PI / 180;
  const dLon = (lon2 - lon1) * Math.PI / 180;
  const a = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180) * Math.cos(lat2*Math.PI/180) * Math.sin(dLon/2)**2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
}

/* ── Geolocation (promise wrapper) ───────────────────────────────── */
function fetchPosition(timeout = 5000) {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) return reject('unavailable');
    navigator.geolocation.getCurrentPosition(resolve, reject, {
      timeout, maximumAge: 120000, enableHighAccuracy: false
    });
  });
}

/* ── Search ──────────────────────────────────────────────────────── */
let searchSequence = 0;
let pendingSearch;
let currentResults = [], currentQuery = '';
const searchPage = @js($searchPage ?? false);
function searchMessage(message, error = false) {
  const feedback = document.getElementById('search-feedback');
  feedback.textContent = message;
  feedback.dataset.error = String(error);
}
async function doSearch(options = {}) {
  const sequence = ++searchSequence;
  pendingSearch?.abort();
  const input = document.getElementById('searchInput');
  const query = input.value.trim();
  const button = document.querySelector('.btn-search');
  const section = document.getElementById('resultsSection');
  if (query.length < 2) {
    section.classList.remove('visible');
    section.setAttribute('aria-busy', 'false');
    button.textContent = 'Rechercher';
    button.disabled = false;
    searchMessage('Saisissez au moins deux caractères.');
    return;
  }
  document.getElementById('searchStart')?.setAttribute('hidden', '');
  document.getElementById('resultsTools').hidden = true;
  document.getElementById('resultsTitle').textContent = 'Recherche en cours…';
  document.getElementById('resultsSubtitle').textContent = 'Nous consultons les disponibilités des pharmacies.';
  document.getElementById('resultsGrid').innerHTML = Array.from({length: 3}, () => '<div class="pn-skeleton" aria-hidden="true"><span></span><span></span><span></span></div>').join('');
  pendingSearch = new AbortController();
  const controller = pendingSearch;
  const timeout = setTimeout(() => controller.abort(), 12000);
  button.textContent = 'Recherche…';
  section.classList.add('visible');
  section.setAttribute('aria-busy', 'true');
  searchMessage('Recherche en cours…');
  try {
    const response = await fetch(`${SEARCH_URL}?q=${encodeURIComponent(query)}`, { signal: controller.signal, headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error('search-unavailable');
    const data = await response.json();
    if (sequence !== searchSequence) return;
    if (!Array.isArray(data.results)) throw new Error('invalid-search-response');
    const results = data.results.map(result => {
      if (userLat !== null && Number.isFinite(result.lat) && Number.isFinite(result.lng)) result.distance = haversine(userLat, userLng, result.lat, result.lng);
      return result;
    });
    if (userLat !== null) results.sort((a, b) => (a.distance ?? Infinity) - (b.distance ?? Infinity));
    renderResults(query, results, options.scroll !== false);
    searchMessage(data.truncated ? '40 résultats affichés au maximum. Précisez le nom pour affiner la recherche.' : `${results.length} résultat${results.length > 1 ? 's' : ''} affiché${results.length > 1 ? 's' : ''}.`);
  } catch (error) {
    if (sequence !== searchSequence) return;
    document.getElementById('resultsTitle').textContent = 'Recherche indisponible';
    document.getElementById('resultsSubtitle').textContent = 'Réessayez dans quelques instants. Votre panier est conservé.';
    document.getElementById('resultsGrid').innerHTML = '<button type="button" class="pn-search-retry" onclick="doSearch()">Réessayer la recherche</button>';
    searchMessage('La recherche n’a pas abouti. Vérifiez la connexion puis réessayez.', true);
  } finally {
    clearTimeout(timeout);
    if (sequence === searchSequence) {
      button.textContent = 'Rechercher';
      button.disabled = false;
      section.setAttribute('aria-busy', 'false');
    }
  }
}

/* ── Render ──────────────────────────────────────────────────────── */
function renderResults(q, results, scroll = true) {
  currentQuery = q;
  currentResults = results;
  document.getElementById('resultsSection').classList.add('visible');
  document.getElementById('resultsTools').hidden = results.length === 0;
  applyResultFilters();
  if (searchPage) {
    const url = new URL(location.href);
    url.searchParams.set('q', q);
    history.replaceState(null, '', url);
  }
  if (scroll) document.getElementById('resultsSection').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
}

function applyResultFilters() {
  const available = document.getElementById('availableOnly').checked;
  const onDuty = document.getElementById('gardeOnly').checked;
  const sort = document.getElementById('resultSort').value;
  const results = currentResults.filter(r => (!available || r.disponible) && (!onDuty || r.garde));
  if (sort === 'price') results.sort((a,b) => (Number(a.prix) || Infinity) - (Number(b.prix) || Infinity));
  if (sort === 'distance' && userLat !== null) results.sort((a,b) => (a.distance ?? Infinity) - (b.distance ?? Infinity));
  document.getElementById('distanceSort').disabled = userLat === null;
  document.getElementById('resultsTitle').textContent = `Résultats pour « ${currentQuery} »`;
  document.getElementById('resultsSubtitle').textContent = `${results.length} disponibilité${results.length > 1 ? 's' : ''} affichée${results.length > 1 ? 's' : ''} sur ${currentResults.length} trouvée${currentResults.length > 1 ? 's' : ''}.`;
  document.getElementById('resultsGrid').innerHTML = results.length
    ? results.map(buildCard).join('')
    : `<div class="no-results"><span class="pn-empty-icon"><i class="ti ti-search" aria-hidden="true"></i></span><h3>Aucun résultat pour le moment</h3><p>${currentResults.length ? 'Aucune disponibilité ne correspond aux filtres sélectionnés.' : `Aucun médicament trouvé pour « ${PNSafe.text(currentQuery)} ». Vérifiez le nom ou essayez une autre orthographe.`}</p>${currentResults.length ? '<button type="button" class="pn-button pn-button-outline" onclick="resetResultFilters()">Réinitialiser les filtres</button>' : ''}</div>`;
}

function resetResultFilters() {
  document.getElementById('availableOnly').checked = false;
  document.getElementById('gardeOnly').checked = false;
  document.getElementById('resultSort').value = 'relevance';
  applyResultFilters();
}

function buildCard(r) {
  r = { ...r, medicament_id: PNSafe.id(r.medicament_id), pharmacie_id: PNSafe.id(r.pharmacie_id), prix: Number.isFinite(Number(r.prix)) ? Number(r.prix) : 0 };
  const prescriptionBadge = r.prescription
    ? `<span class="badge-prescription"><i class="ti ti-alert-circle" aria-hidden="true"></i> Ordonnance</span>` : '';

  const gardeBadge = r.garde
    ? `<span class="badge-garde"><i class="ti ti-moon" aria-hidden="true"></i> De Garde</span>` : '';

  let stockBadge;
  if (!r.disponible) {
    stockBadge = `<span class="badge-rupture"><i class="ti ti-x" aria-hidden="true"></i> Rupture</span>`;
  } else if (r.stock <= 5) {
    stockBadge = `<span class="badge-stock-low"><i class="ti ti-alert-triangle" aria-hidden="true"></i> Stock Limité</span>`;
  } else {
    stockBadge = `<span class="badge-stock-ok"><i class="ti ti-circle-check" aria-hidden="true"></i> En Stock</span>`;
  }

  const logoHtml = r.logo
    ? `<img src="${PNSafe.text(PNSafe.url(r.logo))}" alt="${PNSafe.text(r.pharmacie_nom)}">`
    : `<i class="ti ti-building-store" aria-hidden="true"></i>`;

  let distanceBadge = '';
  if (r.distance != null) {
    const km = r.distance;
    const label = km < 1
      ? `${Math.round(km * 1000)} m`
      : `${km.toFixed(1)} km`;
    distanceBadge = `<span class="badge-distance"><i class="ti ti-map-pin" aria-hidden="true"></i> ${label}</span>`;
  }

  const prix = r.prix > 0
    ? `${Number(r.prix).toLocaleString('fr-FR')} <span>FCFA</span>`
    : `<span style="color:#94a3b8;">Prix non renseigné</span>`;

  const addBtn = r.disponible && r.medicament_id && r.pharmacie_id
    ? `<button type="button" class="btn-ajouter" data-add-med="${r.medicament_id}" data-pharmacie="${r.pharmacie_id}" data-med-name="${PNSafe.text(r.medicament_nom)}" data-pharm-name="${PNSafe.text(r.pharmacie_nom)}" data-prix="${r.prix}"><i class="ti ti-calendar-check" aria-hidden="true"></i> Réserver</button>`
    : `<button class="btn-ajouter" disabled><i class="ti ti-x" aria-hidden="true"></i> Indisponible</button>`;

  const mapsQuery = encodeURIComponent(r.pharmacie_nom + ' ' + r.adresse);
  const itineraireHref = `https://maps.google.com/?q=${mapsQuery}`;

  return `
  <div class="result-card">
    <div class="card-med">
      <div>
        <h3 class="card-med-name"><span class="pn-med-icon"><i class="ti ti-pill" aria-hidden="true"></i></span> ${PNSafe.text(r.medicament_nom)}</h3>
        ${r.categorie ? `<p class="card-med-cat">${PNSafe.text(r.categorie)}</p>` : ''}
      </div>
      ${prescriptionBadge}
    </div>

    <div class="card-pharmacy">
      <div class="pharmacy-info">
        <div class="pharmacy-logo">${logoHtml}</div>
        <div>
          <div class="pharmacy-name">${PNSafe.text(r.pharmacie_nom)}</div>
          <div class="pharmacy-addr">
            <i class="ti ti-map-pin" style="font-size:.75rem;" aria-hidden="true"></i>
            ${PNSafe.text(r.adresse || 'Adresse non renseignée')}
          </div>
        </div>
      </div>
      <div style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;">
        ${gardeBadge}${distanceBadge}
      </div>
    </div>

    ${r.telephone ? `<div class="card-meta"><i class="ti ti-phone" aria-hidden="true"></i> ${PNSafe.text(r.telephone)}</div>` : ''}

    <div class="card-footer-row">
      ${stockBadge}
      <div class="card-price">${prix}</div>
    </div>

    <div class="card-footer-row">
      <div class="card-actions">
        <a href="${itineraireHref}" target="_blank" rel="noopener noreferrer" class="btn-itineraire">
          <i class="ti ti-map-pin" aria-hidden="true"></i> Itinéraire
        </a>
        ${addBtn}
      </div>
    </div>
  </div>`;
}

/* ── Search on Enter in navbar link ─────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  const input = document.getElementById('searchInput');
  input.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); doSearch(); } });
  input.addEventListener('input', () => { searchSequence++; pendingSearch?.abort(); document.querySelector('.btn-search').textContent = 'Rechercher'; document.getElementById('resultsSection').classList.remove('visible'); document.getElementById('resultsSection').setAttribute('aria-busy', 'false'); searchMessage('Appuyez sur Entrée ou Rechercher pour lancer la recherche.'); });
  renderCartUI();
  document.getElementById('resultsTools').addEventListener('change', applyResultFilters);
  document.getElementById('searchForm').addEventListener('submit', event => { event.preventDefault(); doSearch(); });
  if (searchPage && input.value.trim().length >= 2) doSearch({ scroll: false });
  document.getElementById('resultsGrid').addEventListener('click', event => {
    const button = event.target.closest('[data-add-med]');
    if (!button) return;
    addToCart(PNSafe.id(button.dataset.addMed), PNSafe.id(button.dataset.pharmacie), button.dataset.medName, button.dataset.pharmName, Number(button.dataset.prix));
  });
});

/* ══ CART ═══════════════════════════════════════════════════════════ */
const CART_KEY = 'pharmanet_cart';
for (const id of ['checkout-prescription', 'checkout-comment']) document.getElementById(id)?.addEventListener('change', () => { const cart = getCart(); if (cart) saveCart(cart); });

function getCart() {
  try {
    const cart = JSON.parse(localStorage.getItem(CART_KEY));
    if (!cart || !PNSafe.id(cart.pharmacie_id) || !Array.isArray(cart.items)) return null;
    return {
      request_token: typeof cart.request_token === 'string' ? cart.request_token : null,
      pharmacie_id: PNSafe.id(cart.pharmacie_id), pharmacie_nom: String(cart.pharmacie_nom ?? '').slice(0, 255),
      items: cart.items.filter(item => item && PNSafe.id(item.id)).map(item => ({
        id: PNSafe.id(item.id), nom: String(item.nom ?? '').slice(0, 255),
        quantite: Math.max(1, Math.min(10, Math.trunc(Number(item.quantite) || 1))),
        prix: Number.isFinite(Number(item.prix)) && Number(item.prix) >= 0 ? Number(item.prix) : 0,
      })),
    };
  } catch { return null; }
}
function saveCart(cart) {
  delete cart.request_token;
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
}
function clearCart() {
  localStorage.removeItem(CART_KEY);
}

/* Ouvrir / fermer le tiroir */
function toggleCart() {
  const drawer  = document.getElementById('cartDrawer');
  const overlay = document.getElementById('cartOverlay');
  const isOpen  = drawer.classList.contains('open');
  drawer.classList.toggle('open', !isOpen);
  overlay.classList.toggle('open', !isOpen);
  document.body.style.overflow = isOpen ? '' : 'hidden';
}

/* Ajouter un article */
function addToCart(medId, pharmId, medNom, pharmNom, prix) {
  let cart = getCart();

  // Changement de pharmacie ?
  if (cart && cart.pharmacie_id !== pharmId && cart.items.length > 0) {
    if (!confirm(`Vous avez déjà des articles de "${cart.pharmacie_nom}".\nVider la réservation en cours et changer de pharmacie ?`)) return;
    cart = null;
  }

  if (!cart) {
    cart = { pharmacie_id: pharmId, pharmacie_nom: pharmNom, items: [] };
  }

  const existing = cart.items.find(i => i.id === medId);
  if (existing) {
    existing.quantite = Math.min(existing.quantite + 1, 10);
  } else {
    cart.items.push({ id: medId, nom: medNom, quantite: 1, prix: parseFloat(prix) || 0 });
  }

  saveCart(cart);
  renderCartUI();

  // Ouvrir le tiroir
  document.getElementById('cartDrawer').classList.add('open');
  document.getElementById('cartOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}

/* Modifier la quantité */
function updateQty(medId, delta) {
  const cart = getCart();
  if (!cart) return;
  const item = cart.items.find(i => i.id === medId);
  if (!item) return;
  item.quantite = Math.max(1, Math.min(10, item.quantite + delta));
  saveCart(cart);
  renderCartUI();
}

/* Supprimer un article */
function removeItem(medId) {
  const cart = getCart();
  if (!cart) return;
  cart.items = cart.items.filter(i => i.id !== medId);
  if (cart.items.length === 0) { clearCart(); renderCartUI(); return; }
  saveCart(cart);
  renderCartUI();
}

/* Mettre à jour l'UI */
function renderCartUI() {
  const cart      = getCart();
  const badge     = document.getElementById('cartBadge');
  const body      = document.getElementById('cartBody');
  const footer    = document.getElementById('cartFooter');
  const pharmBar  = document.getElementById('cartPharmacieBar');
  const pharmName = document.getElementById('cartPharmacieName');
  const total     = document.getElementById('cartTotal');

  const count = cart ? cart.items.reduce((s, i) => s + i.quantite, 0) : 0;

  /* Badge */
  badge.textContent = count;
  badge.style.display = count > 0 ? 'flex' : 'none';

  if (!cart || cart.items.length === 0) {
    pharmBar.style.display = 'none';
    footer.style.display   = 'none';
    body.innerHTML = `<div class="cart-empty">
      <i class="ti ti-calendar-off" aria-hidden="true"></i>
      <p>Votre réservation est vide.<br>Recherchez un médicament et cliquez sur <strong>Réserver</strong>.</p>
    </div>`;
    return;
  }

  /* Pharmacie */
  pharmBar.style.display = 'flex';
  pharmName.textContent  = cart.pharmacie_nom;
  footer.style.display   = 'block';

  /* Articles */
  body.innerHTML = cart.items.map(item => {
    const sousTotal = (item.prix * item.quantite).toLocaleString('fr-FR');
    const prixUnit  = item.prix > 0 ? `${Number(item.prix).toLocaleString('fr-FR')} FCFA × ${item.quantite}` : 'Prix à confirmer';
    return `<div class="cart-item">
      <div class="cart-item-info">
        <div class="cart-item-name">${PNSafe.text(item.nom)}</div>
        <div class="cart-item-prix">${prixUnit}</div>
      </div>
      <div class="qty-ctrl">
        <button class="qty-btn" aria-label="Diminuer la quantité de ${PNSafe.text(item.nom)}" onclick="updateQty(${item.id}, -1)">−</button>
        <span class="qty-val">${item.quantite}</span>
        <button class="qty-btn" aria-label="Augmenter la quantité de ${PNSafe.text(item.nom)}" onclick="updateQty(${item.id}, +1)">+</button>
      </div>
      <div class="cart-item-total">${sousTotal} FCFA</div>
      <button class="cart-remove" onclick="removeItem(${item.id})" title="Retirer" aria-label="Retirer ${PNSafe.text(item.nom)}">
        <i class="ti ti-trash" style="font-size:.9rem;" aria-hidden="true"></i>
      </button>
    </div>`;
  }).join('');

  /* Total */
  const totalVal = cart.items.reduce((s, i) => s + (i.prix * i.quantite), 0);
  total.textContent = totalVal > 0
    ? `${totalVal.toLocaleString('fr-FR')} FCFA`
    : 'À confirmer en pharmacie';
}

/* Soumettre la réservation */
async function submitReservation() {
  const cart = getCart();
  if (!cart || cart.items.length === 0) return;

  const form = document.getElementById('reservationForm');
  if (!form) {
    window.location.href = '{{ route("login") }}';
    return;
  }

  document.getElementById('formPharmacieId').value = cart.pharmacie_id;

  const container = document.getElementById('formMedicaments');
  container.innerHTML = cart.items.map((item, idx) => `
    <input type="hidden" name="medicaments[${idx}][id]"       value="${item.id}">
    <input type="hidden" name="medicaments[${idx}][quantite]" value="${item.quantite}">
  `).join('');

  const button = document.getElementById('reserve-button');
  if (button.disabled) return;
  button.disabled = true;
  const errorBox = document.getElementById('checkout-error');
  errorBox.textContent = '';
  button.textContent = 'Réservation en cours…';
  cart.request_token ||= crypto.randomUUID();
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
  const body = new FormData(form);
  body.set('request_token', cart.request_token);
  try {
    const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body });
    if (response.status >= 500) throw new Error('La réservation est momentanément indisponible. Votre panier est conservé.');
    const data = await response.json();
    if (!response.ok) throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Réservation indisponible. Réessayez.'));
    clearCart();
    window.location.assign(data.redirect);
  } catch (error) {
    errorBox.textContent = error instanceof TypeError || error instanceof SyntaxError ? 'Connexion interrompue ou session expirée. Votre panier est conservé.' : error.message;
    errorBox.focus();
    button.disabled = false;
    button.textContent = 'Confirmer la réservation';
  }
}
</script>
