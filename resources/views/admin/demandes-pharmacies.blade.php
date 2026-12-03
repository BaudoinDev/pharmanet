<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Demandes de pharmacies</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  <style>
    :root { --sidebar-width: 230px; }
    body { background: #f5f6fa; margin: 0; font-family: system-ui, -apple-system, sans-serif; }

    /* ── Sidebar ── */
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

    /* ── Main ── */
    .main-content { margin-left: var(--sidebar-width); padding: 2rem 2.25rem; min-height: 100vh; }

    /* ── Demande card ── */
    .demande-card {
      background: #fff; border-radius: 1rem;
      box-shadow: 0 1px 4px rgba(0,0,0,.06);
      padding: 1.5rem; margin-bottom: 1rem;
      border-left: 4px solid #f59e0b;
      transition: box-shadow .15s;
    }
    .demande-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,.1); }

    .pharma-logo-thumb {
      width: 52px; height: 52px; border-radius: .65rem;
      background: linear-gradient(135deg, #f0fdf4, #dcfce7);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem; font-weight: 800; color: #16a34a; flex-shrink: 0;
      overflow: hidden;
    }
    .pharma-logo-thumb img { width: 100%; height: 100%; object-fit: cover; }

    .badge-attente {
      display: inline-flex; align-items: center; gap: .3rem;
      background: #fffbeb; border: 1px solid #fde68a;
      border-radius: 2rem; padding: .2rem .7rem;
      font-size: .72rem; font-weight: 600; color: #d97706;
    }

    .info-grid {
      display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: .75rem; margin-top: 1rem;
    }
    .info-item { display: flex; flex-direction: column; gap: .1rem; }
    .info-item .info-lbl { font-size: .72rem; font-weight: 600; color: #9ca3af; text-transform: uppercase; letter-spacing: .04em; }
    .info-item .info-val { font-size: .875rem; color: #374151; font-weight: 500; }

    .doc-link {
      display: inline-flex; align-items: center; gap: .35rem;
      background: #f8fafc; border: 1px solid #e2e8f0;
      border-radius: .5rem; padding: .3rem .7rem;
      font-size: .78rem; font-weight: 500; color: #374151;
      text-decoration: none; transition: border-color .15s;
    }
    .doc-link:hover { border-color: #94a3b8; color: #0f172a; }
    .doc-link i { font-size: .9rem; color: #64748b; }

    /* ── Action buttons ── */
    .btn-approuver {
      background: #16a34a; color: #fff; border: none;
      border-radius: .6rem; padding: .55rem 1.2rem;
      font-size: .875rem; font-weight: 700; cursor: pointer;
      display: inline-flex; align-items: center; gap: .4rem;
      transition: background .15s;
    }
    .btn-approuver:hover { background: #15803d; }
    .btn-refuser {
      background: none; border: 1.5px solid #fca5a5; color: #dc2626;
      border-radius: .6rem; padding: .55rem 1.2rem;
      font-size: .875rem; font-weight: 700; cursor: pointer;
      display: inline-flex; align-items: center; gap: .4rem;
      transition: all .15s;
    }
    .btn-refuser:hover { background: #fef2f2; }

    /* ── Empty state ── */
    .empty-state {
      text-align: center; padding: 5rem 1rem;
      background: #fff; border-radius: 1rem;
      box-shadow: 0 1px 4px rgba(0,0,0,.06);
    }
    .empty-state i { font-size: 3rem; color: #d1d5db; display: block; margin-bottom: 1rem; }
    .empty-state h5 { color: #374151; margin-bottom: .35rem; }
    .empty-state p { color: #9ca3af; font-size: .875rem; margin: 0; }

    /* ── Count badge ── */
    .count-badge {
      background: #fef3c7; color: #92400e; border-radius: 2rem;
      padding: .2rem .65rem; font-size: .75rem; font-weight: 700;
      display: inline-flex; align-items: center; gap: .3rem;
    }
  </style>
</head>
<body>

<!-- ═══ SIDEBAR ═══ -->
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
      <li><a href="{{ route('admin.dashboard') }}" class="nav-link"><i class="ti ti-layout-dashboard"></i> Vue Globale</a></li>
      <li><a href="{{ route('admin.pharmacies') }}" class="nav-link"><i class="ti ti-pill"></i> Pharmacies</a></li>
      <li><a href="{{ route('admin.demandes.pharmacies') }}" class="nav-link active"><i class="ti ti-clock-hour-4"></i> Demandes</a></li>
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

<!-- ═══ CONTENU PRINCIPAL ═══ -->
<main class="main-content">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1">
        Demandes d'inscription
        @if($demandes->count() > 0)
          <span class="count-badge ms-2"><i class="ti ti-clock"></i> {{ $demandes->count() }} en attente</span>
        @endif
      </h4>
      <p class="text-muted small mb-0">Pharmacies en attente de validation. Examinez les informations avant d'approuver ou de refuser.</p>
    </div>
  </div>

  @forelse($demandes as $demande)
  <div class="demande-card">
    <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">

      <!-- Logo + Nom -->
      <div class="d-flex align-items-center gap-3">
        <div class="pharma-logo-thumb">
          @if($demande->logo)
            <img src="{{ asset('storage/' . $demande->logo) }}" alt="{{ $demande->nom }}">
          @else
            {{ strtoupper(substr($demande->nom, 0, 1)) }}
          @endif
        </div>
        <div>
          <div class="fw-bold" style="font-size:1rem;">{{ $demande->nom }}</div>
          <span class="badge-attente"><i class="ti ti-clock"></i> En attente</span>
        </div>
      </div>

      <!-- Date de soumission -->
      <div class="text-end">
        <div style="font-size:.78rem;color:#9ca3af;">Soumise le</div>
        <div style="font-size:.85rem;font-weight:600;color:#374151;">{{ $demande->created_at->format('d/m/Y') }}</div>
        <div style="font-size:.75rem;color:#9ca3af;">{{ $demande->created_at->diffForHumans() }}</div>
      </div>
    </div>

    <!-- Infos -->
    <div class="info-grid">
      <div class="info-item">
        <span class="info-lbl"><i class="ti ti-user"></i> Propriétaire</span>
        <span class="info-val">{{ $demande->user?->name ?? '—' }}</span>
        <span style="font-size:.75rem;color:#9ca3af;">{{ $demande->user?->email ?? '' }}</span>
      </div>
      <div class="info-item">
        <span class="info-lbl"><i class="ti ti-map-pin"></i> Adresse</span>
        <span class="info-val">{{ $demande->adresse ?? '—' }}</span>
      </div>
      <div class="info-item">
        <span class="info-lbl"><i class="ti ti-phone"></i> Téléphone</span>
        <span class="info-val">{{ $demande->telephone ?? '—' }}</span>
      </div>
      <div class="info-item">
        <span class="info-lbl"><i class="ti ti-certificate"></i> N° agrément</span>
        <span class="info-val">{{ $demande->numero_agrement ?? '—' }}</span>
      </div>
      @if($demande->latitude && $demande->longitude)
      <div class="info-item">
        <span class="info-lbl"><i class="ti ti-location"></i> Coordonnées GPS</span>
        <span class="info-val">{{ number_format($demande->latitude, 5) }}, {{ number_format($demande->longitude, 5) }}</span>
      </div>
      @endif
    </div>

    <!-- Documents -->
    @if($demande->documents && count($demande->documents) > 0)
    <div class="mt-3">
      <div style="font-size:.72rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.5rem;">
        <i class="ti ti-paperclip"></i> Documents joints
      </div>
      <div class="d-flex flex-wrap gap-2">
        @foreach($demande->documents as $index => $doc)
          <a href="{{ route('documents.pharmacie', [$demande, $index]) }}" target="_blank" class="doc-link">
            <i class="ti ti-file-text"></i>
            Document {{ $index + 1 }}
          </a>
        @endforeach
      </div>
    </div>
    @else
    <div class="mt-3" style="font-size:.8rem;color:#9ca3af;">
      <i class="ti ti-file-off"></i> Aucun document fourni
    </div>
    @endif

    <!-- Actions -->
    <div class="d-flex gap-2 mt-4 pt-3" style="border-top:1px solid #f3f4f6;">
      <form method="POST" action="{{ route('admin.pharmacies.approuver', $demande) }}">
        @csrf
        <button type="submit" class="btn-approuver">
          <i class="ti ti-check"></i> Approuver
        </button>
      </form>
      <form method="POST" action="{{ route('admin.pharmacies.refuser', $demande) }}"
            onsubmit="return confirm('Refuser la demande de « {{ addslashes($demande->nom) }} » ?')">
        @csrf
        <button type="submit" class="btn-refuser">
          <i class="ti ti-x"></i> Refuser
        </button>
      </form>
      <a href="{{ route('admin.pharmacies') }}?statut=en_attente"
         class="doc-link ms-auto" style="padding:.55rem .9rem;">
        <i class="ti ti-external-link"></i> Voir dans Pharmacies
      </a>
    </div>
  </div>
  @empty
  <div class="empty-state">
    <i class="ti ti-circle-check"></i>
    <h5 class="fw-bold">Aucune demande en attente</h5>
    <p>Toutes les demandes d'inscription ont été traitées. Revenez plus tard.</p>
  </div>
  @endforelse

</main>

@include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
