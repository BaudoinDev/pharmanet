<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <title>PharmaNet — Réservations</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  @include('pharmacie._styles')
  <style>
    .filter-tabs {
      display: flex; gap: .25rem; flex-wrap: wrap;
      background: #fff; border: 1px solid #e9ecef;
      border-radius: .6rem; padding: .25rem;
    }
    .filter-tab {
      padding: .4rem 1rem; border-radius: .45rem;
      font-size: .82rem; font-weight: 500; color: #6c757d;
      border: none; background: none; cursor: pointer; transition: all .15s;
      display: flex; align-items: center; gap: .3rem;
    }
    .filter-tab.active { background:#fff;color:#111;box-shadow:0 1px 3px rgba(0,0,0,.12);border:1px solid #e0e0e0; }
    .filter-tab:not(.active):hover { color: var(--pn-accent-hover); }
    .tab-count { background:#f1f5f9;border-radius:9999px;padding:.05rem .4rem;font-size:.7rem;font-weight:700; }

    .badge-res {
      display: inline-flex; align-items: center; gap: .3rem;
      border-radius: 2rem; padding: .2rem .65rem;
      font-size: .72rem; font-weight: 600; white-space: nowrap;
    }
    .badge-en-attente { background:#fffbeb;border:1px solid #fde68a;color:#92400e; }
    .badge-confirmee  { background:#dbeafe;border:1px solid #93c5fd;color:#1e40af; }
    .badge-prete      { background:#dcfce7;border:1px solid #86efac;color:#15803d; }
    .badge-retiree    { background:#f0fdf4;border:1px solid #bbf7d0;color:#166534; }
    .badge-annulee    { background:#fef2f2;border:1px solid #fca5a5;color:#dc2626; }
    .badge-expiree    { background:#f3f4f6;border:1px solid #d1d5db;color:#6b7280; }

    .code-pill {
      font-family: monospace; font-size: .78rem; font-weight: 700;
      background: #f0fdf4; border: 1px solid #bbf7d0;
      color: #15803d; padding: .1rem .45rem; border-radius: .3rem;
    }
    .btn-action-sm {
      display: inline-flex; align-items: center; gap: .25rem;
      border: 1.5px solid #e5e7eb; border-radius: .45rem;
      padding: .3rem .7rem; font-size: .78rem; font-weight: 600;
      background: #fff; color: #374151; cursor: pointer;
      transition: all .15s; text-decoration: none;
    }
    .btn-action-sm:hover { border-color: #94a3b8; color: #111; }
    .btn-action-sm.green { background: #16a34a; border-color: #16a34a; color: #fff; }
    .btn-action-sm.green:hover { background: #15803d; }

    .search-wrap { position: relative; }
    .search-wrap i { position:absolute;left:.7rem;top:50%;transform:translateY(-50%);color:#9ca3af; }
    .search-input {
      padding:.5rem .85rem .5rem 2.1rem;border:1.5px solid #e5e7eb;
      border-radius:.6rem;font-size:.875rem;outline:none;width:240px;
    }
    .search-input:focus { border-color:var(--pn-accent); }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

@include('pharmacie._sidebar', ['active' => 'reservations'])

<main class="main-content" id="main-content" tabindex="-1">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1">Réservations</h4>
      <p class="text-muted small mb-0">Gérez les réservations de médicaments de vos clients.</p>
    </div>
    <form method="GET" class="search-wrap">
      <i class="ti ti-search" aria-hidden="true"></i>
      <input type="text" name="search" class="search-input"
             placeholder="N° réservation, client…" value="{{ request('search') }}">
      @if(request('statut'))
        <input type="hidden" name="statut" value="{{ request('statut') }}">
      @endif
    </form>
  </div>

  <!-- Filtres par statut -->
  <div class="filter-tabs mb-3" id="filterTabs">
    @php
      $statuts = [
        ''          => ['label' => 'Toutes',     'count' => $counts['total']],
        'EN_ATTENTE'=> ['label' => 'En attente', 'count' => $counts['en_attente']],
        'CONFIRMEE' => ['label' => 'Confirmées', 'count' => $counts['confirmee']],
        'PRETE'     => ['label' => 'Prêtes',     'count' => $counts['prete']],
        'RETIREE'   => ['label' => 'Retirées',   'count' => $counts['retiree']],
        'ANNULEE' => ['label' => 'Annulées', 'count' => $counts['annulee']],
        'EXPIREE' => ['label' => 'Expirées', 'count' => $counts['expiree']],
      ];
      $activeStatut = request('statut', '');
    @endphp
    @foreach($statuts as $val => $info)
    <a href="{{ route('pharmacie.reservations.index', array_filter(['statut' => $val, 'search' => request('search')])) }}"
       class="filter-tab {{ $activeStatut === $val ? 'active' : '' }}">
      {{ $info['label'] }}
      <span class="tab-count">{{ $info['count'] }}</span>
    </a>
    @endforeach
  </div>

  <div class="card-white">
    <div class="pn-table-scroll" role="region" aria-label="Tableau défilant horizontalement" tabindex="0"><table class="table-clean">
      <thead>
        <tr>
          <th>Réservation</th>
          <th>Client</th>
          <th>Médicaments</th>
          <th>Date limite</th>
          <th>Total</th>
          <th>Statut</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($reservations as $resa)
        <tr>
          <td>
            <div class="fw-semibold" style="font-size:.83rem;">{{ $resa->numero_reservation }}</div>
            <span class="code-pill">{{ $resa->code_retrait }}</span>
          </td>
          <td>
            <div class="fw-medium">{{ $resa->client->prenom ?? '' }} {{ $resa->client->nom ?? '—' }}</div>
            @if($resa->ordonnance)
              <span style="font-size:.7rem;color:#d97706;"><i class="ti ti-file-description" aria-hidden="true"></i> Ordonnance</span>
            @endif
          </td>
          <td style="font-size:.82rem;color:#6b7280;">
            {{ $resa->details->count() }} article(s)
          </td>
          <td>
            <div style="font-size:.82rem;">{{ $resa->date_limite_retrait->format('d/m/Y') }}</div>
            @if($resa->estExpiree())
              <span style="font-size:.7rem;color:#dc2626;">Expirée</span>
            @else
              <div style="font-size:.72rem;color:#9ca3af;">{{ $resa->date_limite_retrait->diffForHumans() }}</div>
            @endif
          </td>
          <td class="fw-semibold">{{ number_format($resa->total, 0, ',', ' ') }} FCFA</td>
          <td>
            @php
              $slugMap = ['EN_ATTENTE'=>'en-attente','CONFIRMEE'=>'confirmee','PRETE'=>'prete','RETIREE'=>'retiree','ANNULEE'=>'annulee','EXPIREE'=>'expiree'];
              $labelMap = ['EN_ATTENTE'=>'En attente','CONFIRMEE'=>'Confirmée','PRETE'=>'Prête','RETIREE'=>'Retirée','ANNULEE'=>'Annulée','EXPIREE'=>'Expirée'];
            @endphp
            <span class="badge-res badge-{{ $slugMap[$resa->statut] ?? 'expiree' }}">
              {{ $labelMap[$resa->statut] ?? $resa->statut }}
            </span>
          </td>
          <td>
            <div class="d-flex gap-1 flex-wrap">
              <a href="{{ route('pharmacie.reservations.show', $resa) }}" class="btn-action-sm">
                <i class="ti ti-eye" aria-hidden="true"></i>
              </a>

              @if($resa->statut === 'EN_ATTENTE')
                <form method="POST" action="{{ route('pharmacie.reservations.confirm', $resa) }}">
                  @csrf
                  <button type="submit" class="btn-action-sm green" title="Confirmer" aria-label="Confirmer">
                    <i class="ti ti-check" aria-hidden="true"></i>
                  </button>
                </form>
              @elseif($resa->statut === 'CONFIRMEE')
                <form method="POST" action="{{ route('pharmacie.reservations.ready', $resa) }}">
                  @csrf
                  <button type="submit" class="btn-action-sm green" title="Marquer prête" aria-label="Marquer prête">
                    <i class="ti ti-package" aria-hidden="true"></i>
                  </button>
                </form>
              @endif
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="7">
            <div style="text-align:center;padding:3rem;color:#9ca3af;">
              <i class="ti ti-calendar-off" style="font-size:2rem;display:block;margin-bottom:.5rem;" aria-hidden="true"></i>
              Aucune réservation
              @if(request('statut')) pour le statut sélectionné @endif
            </div>
          </td>
        </tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  <div class="mt-3 d-flex justify-content-center">
    {{ $reservations->links() }}
  </div>

</main>

@include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
