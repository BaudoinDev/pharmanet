<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Clients</title>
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
    .sidebar-nav .nav-link:hover  { background: #f2ffe8; color: var(--pn-accent-hover); }
    .sidebar-nav .nav-link.active { background: #f2ffe8; color: var(--pn-accent-hover); font-weight: 600; }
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

    /* ── Search bar ── */
    .search-wrap {
      position: relative; max-width: 320px;
    }
    .search-wrap i {
      position: absolute; left: .75rem; top: 50%; transform: translateY(-50%);
      color: #9ca3af; font-size: 1rem; pointer-events: none;
    }
    .search-input {
      padding: .55rem .85rem .55rem 2.2rem;
      border: 1.5px solid #e5e7eb; border-radius: .6rem;
      font-size: .875rem; width: 100%; outline: none;
      transition: border-color .2s;
    }
    .search-input:focus { border-color: var(--pn-accent); }

    /* ── Table card ── */
    .table-card { background: #fff; border-radius: 1rem; box-shadow: 0 1px 4px rgba(0,0,0,.06); overflow: hidden; }
    .table thead th {
      font-size: 0.8rem; font-weight: 600; color: #6c757d;
      border-bottom: 1px solid #f0f0f0; padding: 0.85rem 1.25rem;
      background: #fafafa; white-space: nowrap;
    }
    .table tbody td {
      font-size: 0.875rem; padding: 0.9rem 1.25rem;
      border-bottom: 1px solid #f8f8f8; vertical-align: middle; color: #374151;
    }
    .table tbody tr:last-child td { border-bottom: none; }
    .table tbody tr:hover td { background: #fafcff; }

    /* ── Client avatar ── */
    .client-avatar {
      width: 40px; height: 40px; border-radius: 50%;
      background: linear-gradient(135deg, #a3e635, #4ade80);
      color: #fff; font-weight: 700; font-size: .875rem;
      display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }

    /* ── Badges ── */
    .badge-sexe {
      display: inline-flex; align-items: center; gap: .25rem;
      border-radius: 2rem; padding: .2rem .6rem;
      font-size: .7rem; font-weight: 600;
    }
    .badge-sexe.m { background: #dbeafe; color: #1d4ed8; }
    .badge-sexe.f { background: #fce7f3; color: #be185d; }
    .badge-sexe.autre { background: #f3f4f6; color: #6b7280; }

    /* ── Stat chips ── */
    .stat-chips { display: flex; gap: .75rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
    .stat-chip {
      background: #fff; border-radius: .75rem; padding: .7rem 1.2rem;
      box-shadow: 0 1px 3px rgba(0,0,0,.07); min-width: 120px;
    }
    .stat-chip .num { font-size: 1.5rem; font-weight: 800; color: #111; line-height: 1; }
    .stat-chip .lbl { font-size: .75rem; color: #6b7280; margin-top: .2rem; }

    /* ── Delete btn ── */
    .btn-del {
      background: none; border: 1.5px solid #fca5a5; color: #dc2626;
      border-radius: .45rem; padding: .3rem .7rem;
      font-size: .78rem; font-weight: 600; cursor: pointer;
      transition: all .15s; display: inline-flex; align-items: center; gap: .25rem;
    }
    .btn-del:hover { background: #fef2f2; }

    .empty-state { padding: 3.5rem 1rem; text-align: center; color: #9ca3af; }
    .empty-state i { font-size: 2.25rem; margin-bottom: .65rem; display: block; color: #d1d5db; }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

<!-- ═══ SIDEBAR ═══ -->
@include('admin._sidebar')

<!-- ═══ CONTENU PRINCIPAL ═══ -->
<main class="main-content" id="main-content" tabindex="-1">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1">Clients</h4>
      <p class="text-muted small mb-0">Liste de tous les comptes clients inscrits sur la plateforme.</p>
    </div>
    <form method="GET" action="{{ route('admin.clients') }}" class="search-wrap">
      <i class="ti ti-search" aria-hidden="true"></i>
      <input type="search" name="search" maxlength="100" aria-label="Rechercher un client" class="search-input"
             placeholder="Rechercher un client…"
             value="{{ request('search') }}">
    </form>
  </div>

  <!-- Stats -->
  <div class="stat-chips">
    <div class="stat-chip">
      <div class="num">{{ $clients->total() }}</div>
      <div class="lbl">{{ request('search') ? 'résultat(s)' : 'client(s) total' }}</div>
    </div>
    @if(!request('search'))
    <div class="stat-chip">
      <div class="num">{{ $summary->hommes }}</div>
      <div class="lbl">Hommes</div>
    </div>
    <div class="stat-chip">
      <div class="num">{{ $summary->femmes }}</div>
      <div class="lbl">Femmes</div>
    </div>
    <div class="stat-chip">
      <div class="num">{{ $summary->recent }}</div>
      <div class="lbl">Nouveaux (30j)</div>
    </div>
    @endif
  </div>

  <!-- Tableau -->
  <div class="table-card">
    <div class="pn-table-scroll" role="region" aria-label="Tableau défilant horizontalement" tabindex="0"><table class="table mb-0">
      <thead>
        <tr>
          <th>Client</th>
          <th>Email</th>
          <th>Téléphone</th>
          <th>Sexe</th>
          <th>Inscrit le</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($clients as $client)
        <tr>
          <td>
            <div class="d-flex align-items-center gap-3">
              <div class="client-avatar">
                {{ strtoupper(substr($client->prenom ?? $client->nom ?? '?', 0, 1)) }}{{ strtoupper(substr($client->nom ?? '', 0, 1)) }}
              </div>
              <div>
                <div class="fw-semibold">{{ $client->prenom }} {{ $client->nom }}</div>
                @if($client->adresse)
                  <div style="font-size:.75rem;color:#9ca3af;">
                    <i class="ti ti-map-pin" style="font-size:.7rem;" aria-hidden="true"></i> {{ Str::limit($client->adresse, 40) }}
                  </div>
                @endif
              </div>
            </div>
          </td>
          <td style="color:#6b7280;">{{ $client->email ?? $client->user?->email ?? '—' }}</td>
          <td style="color:#6b7280;">{{ $client->telephone ?? '—' }}</td>
          <td>
            @if($client->sexe === 'homme')
              <span class="badge-sexe m"><i class="ti ti-gender-male" style="font-size:.8rem;" aria-hidden="true"></i> Homme</span>
            @elseif($client->sexe === 'femme')
              <span class="badge-sexe f"><i class="ti ti-gender-female" style="font-size:.8rem;" aria-hidden="true"></i> Femme</span>
            @else
              <span class="badge-sexe autre">—</span>
            @endif
          </td>
          <td style="color:#6b7280;font-size:.83rem;">
            {{ $client->created_at->format('d/m/Y') }}
            <div style="font-size:.75rem;color:#9ca3af;">{{ $client->created_at->diffForHumans() }}</div>
          </td>
          <td class="text-end">
            @if($client->user)
            <form method="POST" action="{{ route('admin.utilisateurs.status', $client->user) }}" class="mb-2">
              @csrf @method('PATCH')
              <input type="hidden" name="status" value="{{ $client->user->status === 'actif' ? 'suspendu' : 'actif' }}">
              <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $client->user->status === 'actif' ? 'Suspendre' : 'Réactiver' }}</button>
            </form>
            @endif
            <form method="POST"
                  action="{{ route('admin.clients.supprimer', $client) }}"
                  onsubmit="return confirm('Supprimer le client « {{ addslashes($client->prenom . ' ' . $client->nom) }} » et son compte ?')">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn-del">
                <i class="ti ti-trash" aria-hidden="true"></i> Supprimer
              </button>
            </form>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="6">
            <div class="empty-state">
              <i class="ti ti-users-off" aria-hidden="true"></i>
              <p class="fw-medium mb-0" style="color:#6c757d;">
                @if(request('search'))
                  Aucun client trouvé pour « {{ request('search') }} »
                @else
                  Aucun client inscrit pour le moment
                @endif
              </p>
            </div>
          </td>
        </tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

{{ $clients->links() }}
</main>

@include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
