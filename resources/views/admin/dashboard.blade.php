<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Admin</title>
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
      display: flex; flex-direction: column; z-index: 200;
    }
    .sidebar-logo { padding: 1.25rem 1rem; border-bottom: 1px solid #f0f0f0; }

    .sidebar-nav { flex: 1; padding: 1rem 0.75rem; overflow-y: auto; }
    .sidebar-nav .nav-link {
      display: flex; align-items: center; gap: 0.65rem;
      padding: 0.6rem 0.85rem; border-radius: 0.5rem;
      color: #6c757d; font-size: 0.875rem; font-weight: 500;
      transition: all 0.15s; margin-bottom: 0.125rem;
    }
    .sidebar-nav .nav-link:hover  { background: #f2ffe8; color: var(--pn-accent-hover); }
    .sidebar-nav .nav-link.active { background: #f2ffe8; color: var(--pn-accent-hover); }
    .sidebar-nav .nav-link i { font-size: 1.1rem; flex-shrink: 0; }

    .sidebar-footer { padding: 0.75rem; border-top: 1px solid #f0f0f0; }
    .avatar-circle { width: 42px; height: 42px; border-radius: 50%; background: #dde4f0; flex-shrink: 0; }

    .btn-logout {
      display: flex; align-items: center; gap: 0.5rem;
      color: #dc3545; background: none; border: none;
      font-size: 0.875rem; font-weight: 500;
      padding: 0.55rem 0.85rem; border-radius: 0.5rem;
      width: 100%; cursor: pointer; text-align: left; margin-top: 0.5rem;
    }
    .btn-logout:hover { background: #fff0f0; }

    /* ── Topbar ──────────────────────────────── */
    .topbar {
      position: fixed; top: 0; left: var(--sidebar-width); right: 0;
      height: 60px; background: #fff;
      border-bottom: 1px solid #e9ecef;
      display: flex; align-items: center;
      padding: 0 2.25rem; z-index: 150;
      justify-content: space-between;
    }
    .topbar-title { font-weight: 700; font-size: 1rem; color: #111827; }
    .topbar-actions { display: flex; align-items: center; gap: .75rem; }

    /* Cloche notification */
    .notif-btn {
      position: relative; background: #f5f6fa; border: none;
      width: 40px; height: 40px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      color: #6b7280; font-size: 1.15rem; cursor: pointer;
      transition: background .15s;
    }
    .notif-btn:hover { background: #f2ffe8; color: var(--pn-accent-hover); }
    .notif-badge {
      position: absolute; top: 4px; right: 4px;
      background: #dc2626; color: #fff; border-radius: 999px;
      font-size: .6rem; font-weight: 700;
      min-width: 16px; height: 16px;
      display: flex; align-items: center; justify-content: center;
      padding: 0 3px; border: 2px solid #fff;
      animation: pulse-badge 2s infinite;
    }
    @keyframes pulse-badge {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.15); }
    }

    /* Dropdown notification */
    .notif-dropdown {
      position: absolute; top: calc(100% + 10px); right: 0;
      width: 360px; background: #fff;
      border: 1px solid #e5e7eb; border-radius: 1rem;
      box-shadow: 0 12px 40px rgba(0,0,0,.12);
      z-index: 300; overflow: hidden;
    }
    .notif-header {
      padding: .85rem 1.1rem;
      border-bottom: 1px solid #f3f4f6;
      display: flex; align-items: center; justify-content: space-between;
    }
    .notif-header h6 { margin: 0; font-weight: 700; font-size: .875rem; }
    .notif-list { max-height: 340px; overflow-y: auto; }
    .notif-item {
      display: flex; align-items: flex-start; gap: .75rem;
      padding: .85rem 1.1rem; border-bottom: 1px solid #f9fafb;
      transition: background .12s; text-decoration: none;
    }
    .notif-item:hover { background: #f9fafb; }
    .notif-icon {
      width: 38px; height: 38px; border-radius: 50%;
      background: #fef9c3; display: flex; align-items: center;
      justify-content: center; color: #ca8a04; font-size: 1rem; flex-shrink: 0;
    }
    .notif-icon.green { background: #dcfce7; color: #16a34a; }
    .notif-body { font-size: .8rem; color: #374151; line-height: 1.4; }
    .notif-body strong { display: block; color: #111827; font-size: .825rem; }
    .notif-time { font-size: .7rem; color: #9ca3af; margin-top: .15rem; }
    .notif-empty { padding: 2rem 1rem; text-align: center; color: #9ca3af; font-size: .85rem; }
    .notif-footer {
      padding: .65rem 1.1rem; text-align: center;
      border-top: 1px solid #f3f4f6;
    }
    .notif-footer a { font-size: .8rem; color: var(--pn-accent-hover); text-decoration: none; font-weight: 600; }

    /* ── Main ────────────────────────────────── */
    .main-content {
      margin-left: var(--sidebar-width);
      padding: 2rem 2.25rem;
      padding-top: calc(60px + 2rem);
      min-height: 100vh;
    }

    /* ── Stat cards ──────────────────────────── */
    .card-blue {
      background: linear-gradient(135deg, var(--pn-accent) 0%, var(--pn-accent-hover) 100%);
      border-radius: 1rem; color: #fff; padding: 1.5rem; border: none;
    }
    .card-white {
      background: #fff; border-radius: 1rem; padding: 1.5rem;
      border: none; box-shadow: 0 1px 4px rgba(0,0,0,.06);
    }
    .icon-box-blue {
      width: 48px; height: 48px; background: #f2ffe8;
      border-radius: 0.75rem; display: flex; align-items: center;
      justify-content: center; color: var(--pn-accent-hover); font-size: 1.35rem; flex-shrink: 0;
    }
    .icon-box-green {
      width: 48px; height: 48px; background: #f2ffe8;
      border-radius: 0.75rem; display: flex; align-items: center;
      justify-content: center; color: var(--pn-accent-hover); font-size: 1.35rem; flex-shrink: 0;
    }
    .icon-box-sm {
      width: 36px; height: 36px; background: rgba(255,255,255,0.2);
      border-radius: 0.5rem; display: flex; align-items: center;
      justify-content: center; font-size: 1.1rem; flex-shrink: 0;
    }
    .divider-white { border-top: 1px solid rgba(255,255,255,0.2); margin: 1rem 0; }

    /* ── Action buttons ──────────────────────── */
    .action-link {
      display: flex; align-items: center; gap: 0.75rem;
      padding: 0.85rem 1rem; border: 1.5px solid #e9ecef;
      border-radius: 0.75rem; color: #374151; font-size: 0.875rem;
      font-weight: 500; text-decoration: none; transition: all 0.15s;
    }
    .action-link:hover { border-color: var(--pn-accent); color: var(--pn-accent-hover); background: #f2ffe8; }
    .action-link i { color: var(--pn-accent); font-size: 1.05rem; }

    /* ── Demandes table ──────────────────────── */
    .demande-card {
      background: #fff; border-radius: 1rem;
      border: none; box-shadow: 0 1px 4px rgba(0,0,0,.06);
      overflow: hidden;
    }
    .demande-card-header {
      padding: 1.1rem 1.5rem;
      border-bottom: 1px solid #f3f4f6;
      display: flex; align-items: center; justify-content: space-between;
    }
    .demande-card-header h6 { margin: 0; font-weight: 700; font-size: .95rem; }

    .table-demandes { margin: 0; }
    .table-demandes th {
      font-size: .72rem; font-weight: 700; text-transform: uppercase;
      letter-spacing: .06em; color: #9ca3af; background: #f9fafb;
      border-bottom: 1px solid #f3f4f6; padding: .65rem 1.25rem;
    }
    .table-demandes td {
      padding: 1rem 1.25rem; vertical-align: middle;
      border-bottom: 1px solid #f9fafb; font-size: .875rem; color: #374151;
    }
    .table-demandes tr:last-child td { border-bottom: none; }

    .pharma-avatar {
      width: 38px; height: 38px; border-radius: .5rem;
      background: linear-gradient(135deg, #f0fdf4, #dcfce7);
      display: flex; align-items: center; justify-content: center;
      font-weight: 700; font-size: .85rem; color: #16a34a; flex-shrink: 0;
    }
    .pharma-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: .5rem; }

    .badge-attente {
      background: #fef9c3; color: #854d0e; border: 1px solid #fde68a;
      border-radius: 2rem; padding: .2rem .65rem; font-size: .72rem; font-weight: 700;
    }
    .badge-garde {
      background: #dcfce7; color: #15803d; border: 1px solid #86efac;
      border-radius: 2rem; padding: .2rem .55rem; font-size: .7rem; font-weight: 600;
    }

    .btn-approuver {
      background: var(--pn-accent); color: #fff; border: none;
      border-radius: .45rem; padding: .35rem .8rem;
      font-size: .78rem; font-weight: 600; cursor: pointer;
      transition: background .15s; display: inline-flex; align-items: center; gap: .25rem;
    }
    .btn-approuver:hover { background: var(--pn-accent-hover); }
    .btn-refuser {
      background: none; border: 1.5px solid #fca5a5; color: #dc2626;
      border-radius: .45rem; padding: .35rem .8rem;
      font-size: .78rem; font-weight: 600; cursor: pointer;
      transition: all .15s; display: inline-flex; align-items: center; gap: .25rem;
    }
    .btn-refuser:hover { background: #fef2f2; }

    /* Alert success */
    .alert-success-custom {
      background: #f0fdf4; border: 1px solid #86efac; border-radius: .65rem;
      padding: .75rem 1.1rem; color: #15803d; font-size: .875rem;
      display: flex; align-items: center; gap: .5rem; margin-bottom: 1.25rem;
    }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

  <!-- ═══ SIDEBAR ══════════════════════════════════════════════════ -->
  @include('admin._sidebar')

  <!-- ═══ TOPBAR ═══════════════════════════════════════════════════ -->
  <header class="topbar">
    <div class="topbar-title">
      Vue Globale Plateforme
    </div>
    <div class="topbar-actions">

      <!-- Cloche de notification -->
      <div class="position-relative" id="notifWrapper">
        <button class="notif-btn" id="notifToggle" data-pn-notification-toggle aria-controls="notifDropdown" aria-expanded="false" title="Notifications" aria-label="Notifications">
          <i class="ti ti-bell" aria-hidden="true"></i>
          @if($stats['pharmacies_attente'] > 0)
            <span class="notif-badge">{{ $stats['pharmacies_attente'] }}</span>
          @endif
        </button>

        <!-- Dropdown -->
        <div class="notif-dropdown" id="notifDropdown" data-pn-notifications hidden aria-label="Notifications">
          <div class="notif-header">
            <h6>Notifications</h6>
            @if($stats['pharmacies_attente'] > 0)
              <span style="background:#fef9c3;color:#854d0e;border-radius:999px;font-size:.7rem;font-weight:700;padding:.15rem .55rem;">
                {{ $stats['pharmacies_attente'] }} en attente
              </span>
            @endif
          </div>
          <div class="notif-list">
            @forelse($demandesEnAttente as $demande)
              <div class="notif-item">
                <div class="notif-icon">
                  <i class="ti ti-building-store" aria-hidden="true"></i>
                </div>
                <div class="notif-body">
                  <strong>Nouvelle demande de pharmacie</strong>
                  <span style="color:var(--pn-accent);">{{ $demande->nom }}</span> souhaite rejoindre le réseau PharmaNet.
                  <div class="notif-time">
                    <i class="ti ti-clock me-1" aria-hidden="true"></i>{{ $demande->created_at->diffForHumans() }}
                    @if($demande->numero_agrement)
                      · Agrément : {{ $demande->numero_agrement }}
                    @endif
                  </div>
                </div>
              </div>
            @empty
              <div class="notif-empty">
                <i class="ti ti-bell-off" style="font-size:1.5rem;display:block;margin-bottom:.4rem;" aria-hidden="true"></i>
                Aucune nouvelle notification
              </div>
            @endforelse
          </div>
          @if($stats['pharmacies_attente'] > 0)
            <div class="notif-footer">
              <a href="{{ route('admin.demandes.pharmacies') }}">Voir toutes les demandes →</a>
            </div>
          @endif
        </div>
      </div>

      <!-- Avatar admin -->
      <div class="d-flex align-items-center gap-2">
        <div style="width:36px;height:36px;border-radius:50%;background:var(--pn-accent);color:#fff;font-weight:700;font-size:.8rem;display:flex;align-items:center;justify-content:center;">
          {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
        </div>
        <div class="d-none d-md-block" style="font-size:.825rem;">
          <div class="fw-semibold" style="line-height:1.2;">{{ Auth::user()->name }}</div>
          <div style="color:#9ca3af;font-size:.72rem;">Administrateur</div>
        </div>
      </div>

    </div>
  </header>

  <!-- ═══ CONTENU PRINCIPAL ════════════════════════════════════════ -->
  <main class="main-content" id="main-content" tabindex="-1">

    @if(session('success'))
      <div class="alert-success-custom">
        <i class="ti ti-circle-check" aria-hidden="true"></i> {{ session('success') }}
      </div>
    @endif

    <!-- Statistiques -->
    <div class="row g-3 mb-4">

      <!-- Total Pharmacies -->
      <div class="col-12 col-md-4">
        <div class="card-blue">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <p class="mb-0 small" style="opacity:.8;">Total Pharmacies</p>
            <div class="icon-box-sm"><i class="ti ti-pill text-white" aria-hidden="true"></i></div>
          </div>
          <h2 class="fw-bold text-white mb-0" style="font-size:2.25rem;">{{ $stats['pharmacies_total'] }}</h2>
          <div class="divider-white"></div>
          <div class="d-flex justify-content-between text-center">
            <div>
              <div class="fw-bold small text-white">{{ $stats['pharmacies_actives'] }}</div>
              <div style="opacity:.7;font-size:.75rem;">Actives</div>
            </div>
            <div>
              <div class="fw-bold small text-white">{{ $stats['pharmacies_attente'] }}</div>
              <div style="opacity:.7;font-size:.75rem;">En attente</div>
            </div>
            <div>
              <div class="fw-bold small text-white">{{ $stats['pharmacies_suspendues'] }}</div>
              <div style="opacity:.7;font-size:.75rem;">Suspendues</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Total Clients -->
      <div class="col-12 col-md-4">
        <div class="card-white h-100 d-flex align-items-center">
          <div class="d-flex align-items-center gap-3">
            <div class="icon-box-blue"><i class="ti ti-users" aria-hidden="true"></i></div>
            <div>
              <p class="text-muted small mb-1">Total Clients</p>
              <h2 class="fw-bold mb-0" style="font-size:2.25rem;">{{ $stats['clients_total'] }}</h2>
            </div>
          </div>
        </div>
      </div>

      <!-- Commandes -->
      <div class="col-12 col-md-4">
        <div class="card-white h-100 d-flex align-items-center">
          <div class="d-flex align-items-center gap-3">
            <div class="icon-box-green"><i class="ti ti-shopping-bag" aria-hidden="true"></i></div>
            <div>
              <p class="text-muted small mb-1">Commandes (Ce mois)</p>
              <h2 class="fw-bold mb-0" style="font-size:2.25rem;">{{ $stats['commandes_mois'] }}</h2>
              <small class="text-muted">{{ $stats['commandes_semaine'] }} cette semaine</small>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- ═══ Demandes en attente ═══════════════════════════════════ -->
    @if($stats['pharmacies_attente'] > 0)
    <div class="demande-card mb-4">
      <div class="demande-card-header">
        <div class="d-flex align-items-center gap-2">
          <i class="ti ti-clock-hour-4" style="color:#ca8a04;font-size:1.1rem;" aria-hidden="true"></i>
          <h6>Demandes d'inscription en attente</h6>
          <span class="badge-attente">{{ $stats['pharmacies_attente'] }} nouvelle{{ $stats['pharmacies_attente'] > 1 ? 's' : '' }}</span>
        </div>
        <a href="{{ route('admin.demandes.pharmacies') }}" style="font-size:.8rem;color:var(--pn-accent-hover);text-decoration:none;font-weight:600;">
          Voir tout →
        </a>
      </div>

      <div class="table-responsive">
        <div class="pn-table-scroll" role="region" aria-label="Tableau défilant horizontalement" tabindex="0"><table class="table table-demandes">
          <thead>
            <tr>
              <th>Pharmacie</th>
              <th>Responsable</th>
              <th>Contact</th>
              <th>Agrément</th>
              <th>Garde</th>
              <th>Reçue le</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($demandesEnAttente as $demande)
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="pharma-avatar">
                    @if($demande->logo)
                      <img src="{{ Storage::url($demande->logo) }}" alt="{{ $demande->nom }}">
                    @else
                      {{ strtoupper(substr($demande->nom, 0, 2)) }}
                    @endif
                  </div>
                  <div>
                    <div class="fw-semibold" style="font-size:.85rem;">{{ $demande->nom }}</div>
                    <div class="text-muted" style="font-size:.75rem;">{{ Str::limit($demande->adresse, 30) }}</div>
                  </div>
                </div>
              </td>
              <td>{{ $demande->user->name ?? '—' }}</td>
              <td>
                <div style="font-size:.8rem;">{{ $demande->user->email ?? '—' }}</div>
                @if($demande->telephone)
                  <div class="text-muted" style="font-size:.75rem;">{{ $demande->telephone }}</div>
                @endif
              </td>
              <td>
                @if($demande->numero_agrement)
                  <span style="font-family:monospace;font-size:.8rem;background:#f3f4f6;padding:.15rem .45rem;border-radius:.3rem;">
                    {{ $demande->numero_agrement }}
                  </span>
                @else
                  <span class="text-muted" style="font-size:.8rem;">Non fourni</span>
                @endif
              </td>
              <td>
                @if($demande->garde)
                  <span class="badge-garde"><i class="ti ti-moon me-1" aria-hidden="true"></i>Oui</span>
                @else
                  <span class="text-muted" style="font-size:.78rem;">Non</span>
                @endif
              </td>
              <td>
                <span style="font-size:.8rem;">{{ $demande->created_at->format('d/m/Y') }}</span>
                <div class="text-muted" style="font-size:.72rem;">{{ $demande->created_at->diffForHumans() }}</div>
              </td>
              <td>
                <div class="d-flex gap-2">
                  <form method="POST" action="{{ route('admin.pharmacies.approuver', $demande) }}">
                    @csrf
                    <button type="submit" class="btn-approuver" title="Approuver" aria-label="Approuver">
                      <i class="ti ti-check" aria-hidden="true"></i> Approuver
                    </button>
                  </form>
                  <form method="POST" action="{{ route('admin.pharmacies.refuser', $demande) }}">
                    @csrf
                    <button type="submit" class="btn-refuser" title="Refuser"
                      onclick="return confirm('Refuser la demande de {{ addslashes($demande->nom) }} ?')" aria-label="Refuser">
                      <i class="ti ti-x" aria-hidden="true"></i> Refuser
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table></div>
      </div>
    </div>
    @endif

    <!-- Actions Rapides -->
    <div class="row">
      <div class="col-12 col-md-6 col-lg-5">
        <div class="card-white">
          <h6 class="fw-bold mb-3">Actions Rapides</h6>
          <div class="d-flex flex-column gap-2">
            <a href="{{ route('admin.pharmacies') }}" class="action-link">
              <i class="ti ti-pill" aria-hidden="true"></i> Gérer les pharmacies
            </a>
            <a href="{{ route('admin.demandes.pharmacies') }}" class="action-link">
              <i class="ti ti-clock-hour-4" aria-hidden="true"></i> Demandes en attente
              @if($stats['pharmacies_attente'] > 0)
                <span class="ms-auto" style="background:#fef9c3;color:#854d0e;border-radius:999px;font-size:.68rem;font-weight:700;padding:.1rem .45rem;">
                  {{ $stats['pharmacies_attente'] }}
                </span>
              @endif
            </a>
            <a href="{{ route('admin.clients') }}" class="action-link"><i class="ti ti-users" aria-hidden="true"></i> Gérer les clients</a>
            <a href="{{ route('admin.administrateurs') }}" class="action-link"><i class="ti ti-shield-check" aria-hidden="true"></i> Gérer les administrateurs</a>
          </div>
        </div>
      </div>
    </div>

  </main>

    @include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
