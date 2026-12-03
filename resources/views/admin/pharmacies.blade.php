<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Pharmacies</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  <style>
    :root { --sidebar-width: 230px; }

    body { background: #f5f6fa; margin: 0; font-family: system-ui, -apple-system, sans-serif; }

    /* ── Sidebar ─────────────────────────────── */
    .sidebar {
      position: fixed; top: 0; left: 0;
      width: var(--sidebar-width); height: 100vh;
      background: #fff; border-right: 1px solid #e9ecef;
      display: flex; flex-direction: column; z-index: 100;
    }
    .sidebar-logo { padding: 1.25rem 1rem; border-bottom: 1px solid #f0f0f0; }
    .sidebar-nav { flex: 1; padding: 1rem 0.75rem; overflow-y: auto; }
    .sidebar-nav .nav-link {
      display: flex; align-items: center; gap: 0.65rem;
      padding: 0.6rem 0.85rem; border-radius: 0.5rem;
      color: #6c757d; font-size: 0.875rem; font-weight: 500;
      transition: all 0.15s; margin-bottom: 0.125rem;
    }
    .sidebar-nav .nav-link:hover  { background: #f2ffe8; color: #5ab832; }
    .sidebar-nav .nav-link.active { background: #f2ffe8; color: #5ab832; font-weight: 600; }
    .sidebar-nav .nav-link i { font-size: 1.1rem; flex-shrink: 0; }
    .sidebar-footer { padding: 0.75rem; border-top: 1px solid #f0f0f0; }
    .btn-logout {
      display: flex; align-items: center; gap: 0.5rem;
      color: #dc3545; background: none; border: none;
      font-size: 0.875rem; font-weight: 500;
      padding: 0.55rem 0.85rem; border-radius: 0.5rem;
      width: 100%; cursor: pointer; text-align: left; margin-top: 0.5rem;
    }
    .btn-logout:hover { background: #fff0f0; }

    /* ── Main ────────────────────────────────── */
    .main-content { margin-left: var(--sidebar-width); padding: 2rem 2.25rem; min-height: 100vh; }

    /* ── Filter tabs ─────────────────────────── */
    .filter-tabs {
      display: flex; gap: 0.25rem; flex-wrap: wrap;
      background: #fff; border: 1px solid #e9ecef;
      border-radius: 0.6rem; padding: 0.25rem; width: fit-content;
    }
    .filter-tab {
      padding: 0.4rem 1rem; border-radius: 0.45rem;
      font-size: 0.82rem; font-weight: 500; color: #6c757d;
      border: none; background: none; cursor: pointer; transition: all 0.15s;
      display: flex; align-items: center; gap: .35rem;
    }
    .filter-tab.active { background: #fff; color: #111; box-shadow: 0 1px 3px rgba(0,0,0,.12); border: 1px solid #e0e0e0; }
    .filter-tab:not(.active):hover { color: #5ab832; }
    .tab-count { background: #f1f5f9; border-radius: 9999px; padding: .05rem .45rem; font-size: .72rem; font-weight: 700; }
    .filter-tab.active .tab-count { background: #e9ecef; }

    /* ── Search ──────────────────────────────── */
    .search-input {
      border: 1px solid #e9ecef; border-radius: 0.6rem;
      padding: 0.45rem 0.85rem 0.45rem 2.25rem;
      font-size: 0.875rem; background: #fff; color: #374151;
      outline: none; width: 260px;
    }
    .search-input:focus { border-color: #7ed957; box-shadow: 0 0 0 3px rgba(126,217,87,.15); }
    .search-wrapper { position: relative; }
    .search-wrapper > i { position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); color: #9ca3af; font-size: 1rem; }

    /* ── Table ───────────────────────────────── */
    .table-card { background: #fff; border-radius: 1rem; box-shadow: 0 1px 4px rgba(0,0,0,.06); overflow: hidden; }
    .table thead th {
      font-size: 0.8rem; font-weight: 600; color: #6c757d;
      border-bottom: 1px solid #f0f0f0; padding: 0.85rem 1rem;
      background: #fafafa; white-space: nowrap;
    }
    .table tbody td {
      font-size: 0.875rem; padding: 0.85rem 1rem;
      border-bottom: 1px solid #f8f8f8; vertical-align: middle; color: #374151;
    }
    .table tbody tr:last-child td { border-bottom: none; }
    .table tbody tr:hover td { background: #fafcff; }

    /* ── Status badges ───────────────────────── */
    .status-badge {
      display: inline-flex; align-items: center; gap: 0.35rem;
      padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;
    }
    .badge-acceptee  { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
    .badge-en_attente{ background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .badge-refusee   { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .badge-suspendue { background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; }

    /* ── Garde badge ──────────────────────────── */
    .garde-badge {
      display: inline-flex; align-items: center; gap: .25rem;
      background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe;
      border-radius: 9999px; padding: .2rem .55rem; font-size: .7rem; font-weight: 600;
    }

    /* ── Pharmacy logo thumb ─────────────────── */
    .pharma-logo {
      width: 36px; height: 36px; border-radius: .5rem;
      object-fit: cover; border: 1px solid #e9ecef; background: #f8fafc;
      display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .pharma-logo i { color: #9ca3af; font-size: 1.1rem; }

    /* ── Action buttons ──────────────────────── */
    .btn-action {
      padding: 0.3rem 0.65rem; border-radius: 0.4rem;
      font-size: 0.78rem; font-weight: 500; border: 1px solid #e9ecef;
      background: #fff; color: #374151; cursor: pointer;
      transition: all 0.15s; text-decoration: none;
      display: inline-flex; align-items: center; gap: 0.25rem;
    }
    .btn-action:hover { border-color: #7ed957; color: #5ab832; }
    .btn-action-success { border-color: #bbf7d0; color: #16a34a; }
    .btn-action-success:hover { background: #f0fdf4; border-color: #16a34a; color: #15803d; }
    .btn-action-danger  { border-color: #fecaca; color: #dc2626; }
    .btn-action-danger:hover  { background: #fef2f2; border-color: #dc2626; }

    /* ── Modal ────────────────────────────────── */
    .modal-content { border-radius: 1rem; border: none; }
    .modal-section { margin-bottom: 1.25rem; }
    .modal-section-title { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #9ca3af; margin-bottom: .65rem; }
    .info-row { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: .5rem; font-size: .875rem; }
    .info-row .label { color: #6c757d; flex-shrink: 0; min-width: 130px; }
    .info-row .value { font-weight: 500; color: #111; text-align: right; word-break: break-word; }
    .doc-link { display: inline-flex; align-items: center; gap: .35rem; font-size: .82rem; color: #2563eb; text-decoration: none; }
    .doc-link:hover { text-decoration: underline; }

    /* ── Empty state ─────────────────────────── */
    .empty-state { padding: 4rem 1rem; text-align: center; color: #9ca3af; }
    .empty-state i { font-size: 2.5rem; margin-bottom: 0.75rem; display: block; color: #d1d5db; }

    /* ── Alerts ──────────────────────────────── */
    .alert-success-custom {
      background: #f0fdf4; border: 1px solid #86efac; border-radius: .65rem;
      padding: .7rem 1rem; font-size: .875rem; color: #15803d;
      display: flex; align-items: center; gap: .5rem; margin-bottom: 1.25rem;
    }
  </style>
</head>
<body>

<!-- ═══ SIDEBAR ══════════════════════════════════════════════════ -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <a href="{{ url('/') }}" class="d-flex align-items-center gap-2 text-decoration-none">
      <svg width="28" height="28" viewBox="0 0 402 382" xmlns="http://www.w3.org/2000/svg">
        <path fill="#7ed957" d="M271.75 127.13L178.68 34.06C160.75 16.13 136.8 6.25 111.25 6.25c-25.55 0-49.5 9.88-67.43 27.81C6.65 71.25 6.65 131.74 43.82 168.92l93.07 93.07Z"/>
        <path fill="#000" opacity=".85" d="M111.25 11.55c-24.13 0-46.75 9.32-63.68 26.26C12.46 72.92 12.46 130.06 47.57 165.18l89.33 89.34L264.27 127.13 174.93 37.8C158.01 20.87 135.39 11.55 111.25 11.55m0-10.59c25.8 0 51.6 9.78 71.17 29.35l96.81 96.82L136.89 269.47 40.07 172.66C.93 133.51.93 69.46 40.07 30.31 59.65 10.74 85.46.96 111.25.96Z"/>
        <path fill="#fff" d="M291.08 376.75c25.42 0 49.26-9.84 67.11-27.68 37.64-37.65 37.64-97.85.65-134.86l-91.89-91.88-134.86 134.86 91.88 91.88c17.85 17.84 41.69 27.68 67.11 27.68Z"/>
        <path fill="#000" opacity=".85" d="M266.95 129.82L139.58 257.19l88.13 88.14c16.86 16.84 39.36 26.12 63.37 26.12s46.52-9.28 63.36-26.12l.64-.64c34.94-34.94 34.94-91.78 0-126.73l-88.13-88.14m0-14.97 95.62 95.62c38.97 38.97 38.97 102.73 0 141.7l-.63.63c-19.49 19.5-45.17 29.24-70.86 29.24s-51.37-9.74-70.85-29.23l-95.62-95.62Z"/>
      </svg>
      <span style="font-size:1.05rem;font-weight:700;color:#111;">Pharma<span style="color:#7ed957;">Net</span></span>
    </a>
  </div>

  <nav class="sidebar-nav">
    <ul class="list-unstyled mb-0">
      <li><a href="{{ route('admin.dashboard') }}" class="nav-link"><i class="ti ti-activity"></i> Vue Globale</a></li>
      <li><a href="{{ route('admin.pharmacies') }}" class="nav-link active"><i class="ti ti-pill"></i> Pharmacies</a></li>
      <li><a href="{{ route('admin.demandes.pharmacies') }}" class="nav-link"><i class="ti ti-clock-hour-4"></i> Demandes</a></li>
      <li><a href="{{ route('admin.clients') }}" class="nav-link"><i class="ti ti-users"></i> Clients</a></li>
      <li><a href="{{ route('admin.administrateurs') }}" class="nav-link"><i class="ti ti-shield-check"></i> Administrateurs</a></li>
    </ul>
  </nav>

  <div class="sidebar-footer">
    <div class="d-flex align-items-center gap-2 px-2 mb-1">
      <div class="d-flex align-items-center justify-content-center fw-bold text-white rounded-circle flex-shrink-0"
           style="width:38px;height:38px;background:#7ed957;font-size:.82rem;">
        {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
      </div>
      <div style="min-width:0;">
        <div class="fw-semibold text-truncate" style="font-size:.8rem;">{{ Auth::user()->name }}</div>
        <div class="text-muted text-truncate" style="font-size:.72rem;">{{ Auth::user()->email }}</div>
      </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="btn-logout"><i class="ti ti-logout"></i> Déconnexion</button>
    </form>
  </div>
</aside>

<!-- ═══ CONTENU PRINCIPAL ════════════════════════════════════════ -->
<main class="main-content">

  <div class="mb-4">
    <h4 class="fw-bold mb-1">Pharmacies</h4>
    <p class="text-muted small mb-0">Gérez le réseau des pharmacies partenaires.</p>
  </div>

  <!-- Barre filtre + recherche -->
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="filter-tabs">
      <button class="filter-tab active" onclick="setFilter(this,'toutes')">
        Toutes <span class="tab-count">{{ $counts['toutes'] }}</span>
      </button>
      <button class="filter-tab" onclick="setFilter(this,'en_attente')">
        En attente <span class="tab-count">{{ $counts['en_attente'] }}</span>
      </button>
      <button class="filter-tab" onclick="setFilter(this,'acceptee')">
        Actives <span class="tab-count">{{ $counts['acceptee'] }}</span>
      </button>
      <button class="filter-tab" onclick="setFilter(this,'refusee')">
        Refusées <span class="tab-count">{{ $counts['refusee'] }}</span>
      </button>
      <button class="filter-tab" onclick="setFilter(this,'suspendue')">
        Suspendues <span class="tab-count">{{ $counts['suspendue'] }}</span>
      </button>
    </div>
    <div class="search-wrapper">
      <i class="ti ti-search"></i>
      <input type="text" class="search-input" placeholder="Nom, adresse, responsable…" id="searchInput" oninput="filterTable()">
    </div>
  </div>

  <!-- Tableau -->
  <div class="table-card">
    <table class="table mb-0" id="pharmacieTable">
      <thead>
        <tr>
          <th>Pharmacie</th>
          <th>Responsable</th>
          <th>Téléphone</th>
          <th>Agrément</th>
          <th>Inscrit le</th>
          <th>Statut</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody id="tableBody">
        @forelse($pharmacies as $pharmacie)
        <tr data-statut="{{ $pharmacie->statut }}">
          <td>
            <div class="d-flex align-items-center gap-2">
              @if($pharmacie->logo)
                <img src="{{ asset('storage/'.$pharmacie->logo) }}" class="pharma-logo" alt="">
              @else
                <div class="pharma-logo"><i class="ti ti-building-store"></i></div>
              @endif
              <div>
                <div class="fw-semibold">{{ $pharmacie->nom }}</div>
                <div class="text-muted" style="font-size:.77rem;">{{ Str::limit($pharmacie->adresse, 38) }}</div>
              </div>
            </div>
          </td>
          <td>{{ $pharmacie->user->name ?? '—' }}</td>
          <td>{{ $pharmacie->telephone ?? '—' }}</td>
          <td>
            @if($pharmacie->numero_agrement)
              <code style="font-size:.78rem;background:#f8fafc;padding:.15rem .4rem;border-radius:.3rem;">{{ $pharmacie->numero_agrement }}</code>
            @else
              <span class="text-muted">—</span>
            @endif
          </td>
          <td style="white-space:nowrap;">{{ $pharmacie->created_at->format('d/m/Y') }}</td>
          <td>
            @php
              $badges = [
                'acceptee'   => ['class' => 'badge-acceptee',   'icon' => 'ti-circle-check', 'label' => 'Active'],
                'en_attente' => ['class' => 'badge-en_attente', 'icon' => 'ti-clock',         'label' => 'En attente'],
                'refusee'    => ['class' => 'badge-refusee',    'icon' => 'ti-x',             'label' => 'Refusée'],
                'suspendue'  => ['class' => 'badge-suspendue',  'icon' => 'ti-pause',         'label' => 'Suspendue'],
              ];
              $b = $badges[$pharmacie->statut] ?? $badges['suspendue'];
            @endphp
            <span class="status-badge {{ $b['class'] }}">
              <i class="ti {{ $b['icon'] }}" style="font-size:.8rem;"></i>
              {{ $b['label'] }}
            </span>
            @if($pharmacie->garde)
              <span class="garde-badge ms-1"><i class="ti ti-moon" style="font-size:.7rem;"></i> Garde</span>
            @endif
          </td>
          <td class="text-end" style="white-space:nowrap;">

            {{-- Bouton Détails --}}
            <button class="btn-action"
              onclick="openDetails({{ $pharmacie->id }})"
              title="Voir les détails">
              <i class="ti ti-eye"></i> Détails
            </button>

            {{-- Approuver / Refuser selon statut --}}
            @if($pharmacie->statut === 'en_attente')
              <form method="POST" action="{{ route('admin.pharmacies.approuver', $pharmacie) }}" class="d-inline ms-1">
                @csrf
                <button type="submit" class="btn-action btn-action-success" title="Approuver">
                  <i class="ti ti-check"></i>
                </button>
              </form>
              <form method="POST" action="{{ route('admin.pharmacies.refuser', $pharmacie) }}" class="d-inline ms-1">
                @csrf
                <button type="submit" class="btn-action btn-action-danger" title="Refuser">
                  <i class="ti ti-x"></i>
                </button>
              </form>
            @elseif($pharmacie->statut === 'acceptee')
              <form method="POST" action="{{ route('admin.pharmacies.refuser', $pharmacie) }}" class="d-inline ms-1">
                @csrf
                <button type="submit" class="btn-action btn-action-danger" title="Suspendre"
                  onclick="return confirm('Suspendre cette pharmacie ?')">
                  <i class="ti ti-ban"></i>
                </button>
              </form>
            @endif

          </td>
        </tr>

        {{-- Données pour le modal (raw JSON, pas de double-échappement Blade) --}}
        <script type="application/json" id="data-{{ $pharmacie->id }}">{!! json_encode([
          'nom'       => $pharmacie->nom,
          'adresse'   => $pharmacie->adresse,
          'telephone' => $pharmacie->telephone,
          'agrement'  => $pharmacie->numero_agrement,
          'statut'    => $pharmacie->statut,
          'garde'     => (bool) $pharmacie->garde,
          'owner'     => $pharmacie->user->name ?? null,
          'email'     => $pharmacie->user->email ?? null,
          'created'   => $pharmacie->created_at->format('d/m/Y'),
          'logo'      => $pharmacie->logo ? asset('storage/'.$pharmacie->logo) : null,
          'documents' => collect($pharmacie->documents ?? [])->map(fn ($path, $index) => ['name' => basename($path), 'url' => route('documents.pharmacie', [$pharmacie, $index])])->values()->all(),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>

        @empty
        <tr id="emptyRow">
          <td colspan="7">
            <div class="empty-state">
              <i class="ti ti-pill-off"></i>
              <p class="mb-0 fw-medium" style="color:#6c757d;">Aucune pharmacie enregistrée</p>
              <p class="small mb-0" style="color:#9ca3af;">Les pharmacies apparaîtront ici une fois inscrites.</p>
            </div>
          </td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>

</main>

<!-- ═══ MODAL DÉTAILS ════════════════════════════════════════════ -->
<div class="modal fade" id="detailsModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
    <div class="modal-content">
      <div class="modal-header border-0 pb-0">
        <div class="d-flex align-items-center gap-2">
          <div id="modal-logo-wrap"></div>
          <div>
            <h5 class="modal-title fw-bold mb-0" id="modal-nom"></h5>
            <div id="modal-statut-badge"></div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body pt-3">

        <div class="modal-section">
          <div class="modal-section-title">Informations pharmacie</div>
          <div class="info-row"><span class="label">Adresse</span><span class="value" id="modal-adresse"></span></div>
          <div class="info-row"><span class="label">Téléphone</span><span class="value" id="modal-telephone"></span></div>
          <div class="info-row"><span class="label">N° d'agrément</span><span class="value" id="modal-agrement"></span></div>
          <div class="info-row"><span class="label">Pharmacie de garde</span><span class="value" id="modal-garde"></span></div>
          <div class="info-row"><span class="label">Inscrite le</span><span class="value" id="modal-created"></span></div>
        </div>

        <div class="modal-section">
          <div class="modal-section-title">Compte responsable</div>
          <div class="info-row"><span class="label">Nom</span><span class="value" id="modal-owner"></span></div>
          <div class="info-row"><span class="label">Email</span><span class="value" id="modal-email"></span></div>
        </div>

        <div class="modal-section" id="modal-docs-section" style="display:none;">
          <div class="modal-section-title">Documents joints</div>
          <div id="modal-docs-list" class="d-flex flex-column gap-1"></div>
        </div>

      </div>
    </div>
  </div>
</div>

  @include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('components.safe-dom')
<script>
let currentFilter = 'toutes';

function setFilter(btn, filter) {
  document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  currentFilter = filter;
  filterTable();
}

function filterTable() {
  const search = document.getElementById('searchInput').value.toLowerCase();
  const rows   = document.querySelectorAll('#tableBody tr[data-statut]');
  let visible  = 0;
  rows.forEach(row => {
    const matchFilter = currentFilter === 'toutes' || row.dataset.statut === currentFilter;
    const matchSearch = row.textContent.toLowerCase().includes(search);
    const show = matchFilter && matchSearch;
    row.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  document.getElementById('emptyRow') && (document.getElementById('emptyRow').style.display = visible === 0 ? '' : 'none');
}

function openDetails(id) {
  const raw  = document.getElementById('data-' + id);
  if (!raw) return;
  const d = JSON.parse(raw.textContent);

  const statusMap = {
    acceptee:   { cls: 'badge-acceptee',   label: 'Active' },
    en_attente: { cls: 'badge-en_attente', label: 'En attente' },
    refusee:    { cls: 'badge-refusee',    label: 'Refusée' },
    suspendue:  { cls: 'badge-suspendue',  label: 'Suspendue' },
  };
  const s = statusMap[d.statut] || statusMap.suspendue;

  document.getElementById('modal-nom').textContent    = d.nom;
  document.getElementById('modal-statut-badge').innerHTML = `<span class="status-badge ${s.cls}" style="font-size:.7rem;">${s.label}</span>`;
  document.getElementById('modal-adresse').textContent   = d.adresse || '—';
  document.getElementById('modal-telephone').textContent = d.telephone || '—';
  document.getElementById('modal-agrement').textContent  = d.agrement || '—';
  document.getElementById('modal-garde').textContent     = d.garde ? 'Oui' : 'Non';
  document.getElementById('modal-created').textContent   = d.created;
  document.getElementById('modal-owner').textContent     = d.owner || '—';
  document.getElementById('modal-email').textContent     = d.email || '—';

  // Logo
  const logoWrap = document.getElementById('modal-logo-wrap');
  logoWrap.innerHTML = d.logo
    ? `<img src="${PNSafe.text(PNSafe.url(d.logo))}" style="width:44px;height:44px;border-radius:.5rem;object-fit:cover;border:1px solid #e9ecef;">`
    : `<div style="width:44px;height:44px;border-radius:.5rem;background:#f1f5f9;display:flex;align-items:center;justify-content:center;"><i class="ti ti-building-store" style="color:#9ca3af;font-size:1.2rem;"></i></div>`;

  // Documents
  const docsSection = document.getElementById('modal-docs-section');
  const docsList    = document.getElementById('modal-docs-list');
  if (d.documents && d.documents.length > 0) {
    docsSection.style.display = '';
    docsList.innerHTML = d.documents.map(doc => {
      const name = String(doc.name ?? 'Document');
      const ext  = name.split('.').pop().toUpperCase();
      const icon = ext === 'PDF' ? 'ti-file-type-pdf' : 'ti-file-type-doc';
      const url = PNSafe.url(doc.url);
      return `<a href="${PNSafe.text(url)}" target="_blank" class="doc-link"><i class="ti ${icon}"></i>${PNSafe.text(name)}</a>`;
    }).join('');
  } else {
    docsSection.style.display = 'none';
  }

  new bootstrap.Modal(document.getElementById('detailsModal')).show();
}
</script>
</body>
</html>
