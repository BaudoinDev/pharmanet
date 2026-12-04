<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <title>PharmaNet — Mes Réservations</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  @include('client._styles')
  <style>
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

    .code-retrait {
      font-family: monospace; font-size: .8rem; font-weight: 700;
      background: #f0fdf4; border: 1px solid #bbf7d0;
      color: #15803d; padding: .15rem .5rem; border-radius: .35rem;
    }
    .filter-tabs {
      display: flex; gap: .25rem; flex-wrap: wrap;
      background: #fff; border: 1px solid #e9ecef;
      border-radius: .6rem; padding: .25rem; width: fit-content;
    }
    .filter-tab {
      padding: .4rem 1rem; border-radius: .45rem;
      font-size: .82rem; font-weight: 500; color: #6c757d;
      border: none; background: none; cursor: pointer; transition: all .15s;
    }
    .filter-tab.active { background:#fff;color:#111;box-shadow:0 1px 3px rgba(0,0,0,.12);border:1px solid #e0e0e0; }
    .filter-tab:not(.active):hover { color: var(--pn-accent-hover); }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

@include('client._sidebar', ['active' => 'reservations'])

<main class="main-content" id="main-content" tabindex="-1">

  <div class="mb-4">
    <h4 class="fw-bold mb-1">Mes Réservations</h4>
    <p class="text-muted small mb-0">Suivez l'état de vos réservations de médicaments.</p>
  </div>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <nav class="filter-tabs" aria-label="Filtrer les réservations">
      @foreach(['' => 'Toutes', 'EN_ATTENTE' => 'En attente', 'CONFIRMEE' => 'Confirmées', 'PRETE' => 'Prêtes', 'RETIREE' => 'Retirées', 'ANNULEE' => 'Annulées', 'EXPIREE' => 'Expirées'] as $value => $label)
      <a class="filter-tab {{ request('statut', '') === $value ? 'active' : '' }}" href="{{ route('client.reservations.index', array_filter(['statut' => $value, 'search' => request('search')])) }}" @if(request('statut', '') === $value) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </nav>
    <form method="GET" class="search-wrap">
      <label class="pn-sr-only" for="reservation-search">Rechercher une réservation ou une pharmacie</label>
      <input id="reservation-search" class="form-control" type="search" name="search" maxlength="100" value="{{ request('search') }}" placeholder="Réservation, pharmacie…">
      @if(request('statut'))<input type="hidden" name="statut" value="{{ request('statut') }}">@endif
      <button class="btn btn-outline-success mt-2" type="submit">Rechercher</button>
    </form>
  </div>

  <div class="card-white">
    <div class="pn-table-scroll" role="region" aria-label="Tableau défilant horizontalement" tabindex="0"><table class="table-clean" id="resaTable">
      <thead>
        <tr>
          <th>N° Réservation</th>
          <th>Pharmacie</th>
          <th>Date limite</th>
          <th>Total</th>
          <th>Statut</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($reservations as $resa)
        <tr data-statut="{{ $resa->statut }}">
          <td>
            <div class="fw-semibold" style="font-size:.85rem;">{{ $resa->numero_reservation }}</div>
            <span class="code-retrait">{{ $resa->code_retrait }}</span>
          </td>
          <td class="fw-medium">{{ $resa->pharmacie->nom ?? '—' }}</td>
          <td>
            <div style="font-size:.83rem;color:#374151;">{{ $resa->date_limite_retrait->format('d/m/Y') }}</div>
            <div style="font-size:.72rem;color:#9ca3af;">{{ $resa->date_limite_retrait->format('H:i') }}</div>
          </td>
          <td class="fw-semibold">{{ number_format($resa->total, 0, ',', ' ') }} FCFA</td>
          <td>
            @php $s = $resa->statut; @endphp
            @include('client._badge_statut', ['statut' => $s])
          </td>
          <td>
            <div class="d-flex gap-1">
              <a href="{{ route('client.reservations.show', $resa) }}" class="btn-action" title="Voir détails" aria-label="Voir détails">
                <i class="ti ti-eye" aria-hidden="true"></i>
              </a>
              @if($resa->peutEtreAnnulee())
                <form method="POST" action="{{ route('client.reservations.cancel', $resa) }}"
                      onsubmit="return confirm('Annuler cette réservation ?')">
                  @csrf
                  <button type="submit" class="btn-action" style="color:#dc2626;" title="Annuler" aria-label="Annuler">
                    <i class="ti ti-x" aria-hidden="true"></i>
                  </button>
                </form>
              @endif
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="6">
            <div style="text-align:center;padding:3rem;color:#9ca3af;">
              <i class="ti ti-calendar-off" style="font-size:2rem;display:block;margin-bottom:.5rem;" aria-hidden="true"></i>
              Aucune réservation ne correspond à ces critères. <a href="{{ route('client.reservations.index') }}">Afficher toutes les réservations</a>.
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
