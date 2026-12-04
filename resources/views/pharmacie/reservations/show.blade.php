<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <title>PharmaNet — {{ $reservation->numero_reservation }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  @include('pharmacie._styles')
  <style>
    .info-card {
      background: #fff; border-radius: .75rem;
      box-shadow: 0 1px 3px rgba(0,0,0,.07);
      padding: 1.25rem; margin-bottom: 1rem;
    }
    .info-card h6 {
      font-size: .72rem; font-weight: 700; text-transform: uppercase;
      letter-spacing: .06em; color: #9ca3af; margin-bottom: .75rem;
    }
    .detail-row {
      display: flex; align-items: center; justify-content: space-between;
      padding: .65rem 0; border-bottom: 1px solid #f3f4f6; gap: .5rem;
    }
    .detail-row:last-child { border-bottom: none; }

    .badge-res {
      display: inline-flex; align-items: center; gap: .3rem;
      border-radius: 2rem; padding: .25rem .75rem;
      font-size: .8rem; font-weight: 600;
    }
    .badge-en-attente { background:#fffbeb;color:#92400e; }
    .badge-confirmee  { background:#dbeafe;color:#1e40af; }
    .badge-prete      { background:#dcfce7;color:#15803d; }
    .badge-retiree    { background:#f0fdf4;color:#166534; }
    .badge-annulee    { background:#fef2f2;color:#dc2626; }
    .badge-expiree    { background:#f3f4f6;color:#6b7280; }

    .action-btn {
      display: inline-flex; align-items: center; gap: .4rem;
      border-radius: .6rem; padding: .6rem 1.2rem;
      font-size: .875rem; font-weight: 700; cursor: pointer;
      border: none; transition: background .15s;
    }
    .action-btn.green  { background:#16a34a;color:#fff; }
    .action-btn.green:hover { background:#15803d; }
    .action-btn.blue   { background:#2563eb;color:#fff; }
    .action-btn.blue:hover  { background:#1d4ed8; }

    .code-big {
      font-family: monospace; font-size: 1.5rem; font-weight: 900;
      color: #15803d; letter-spacing: .1em;
    }
    .badge-payee {
      display: inline-flex; align-items: center; gap: .35rem;
      background: #dcfce7; color: #15803d;
      border-radius: 2rem; padding: .3rem .85rem;
      font-size: .82rem; font-weight: 700;
    }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

@include('pharmacie._sidebar', ['active' => 'reservations'])

<main class="main-content" id="main-content" tabindex="-1">
@include('components.form-errors')

  <div class="d-flex align-items-center gap-2 mb-4">
    <a href="{{ route('pharmacie.reservations.index') }}" class="btn-action"><i class="ti ti-arrow-left" aria-hidden="true"></i></a>
    <div>
      <h4 class="fw-bold mb-0">{{ $reservation->numero_reservation }}</h4>
      <p class="text-muted small mb-0">{{ $reservation->date_reservation->format('d/m/Y à H:i') }}</p>
    </div>
    <div class="ms-auto">
      @php
        $slugMap  = ['EN_ATTENTE'=>'en-attente','CONFIRMEE'=>'confirmee','PRETE'=>'prete','RETIREE'=>'retiree','ANNULEE'=>'annulee','EXPIREE'=>'expiree'];
        $labelMap = ['EN_ATTENTE'=>'En attente','CONFIRMEE'=>'Confirmée','PRETE'=>'Prête','RETIREE'=>'Retirée','ANNULEE'=>'Annulée','EXPIREE'=>'Expirée'];
      @endphp
      <span class="badge-res badge-{{ $slugMap[$reservation->statut] ?? 'expiree' }}">
        {{ $labelMap[$reservation->statut] ?? $reservation->statut }}
      </span>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-8">

      <!-- Médicaments -->
      <div class="info-card">
        <h6><i class="ti ti-pill" aria-hidden="true"></i> Médicaments réservés</h6>
        @foreach($reservation->details as $detail)
        <div class="detail-row">
          <div>
            <div class="fw-semibold" style="font-size:.875rem;">{{ $detail->nom_medicament }}</div>
            <div class="text-muted" style="font-size:.75rem;">
              Qté : {{ $detail->quantite }} × {{ number_format($detail->prix_unitaire, 0, ',', ' ') }} FCFA
              @if($detail->necessite_ordonnance)
                <span class="ms-1" style="background:#fef3c7;color:#92400e;padding:.1rem .4rem;border-radius:.3rem;font-size:.68rem;font-weight:700;">
                  Ordonnance
                </span>
              @endif
            </div>
          </div>
          <div class="fw-bold">{{ number_format($detail->sous_total, 0, ',', ' ') }} FCFA</div>
        </div>
        @endforeach
        <div class="detail-row">
          <div class="fw-bold">Total</div>
          <div class="fw-bold" style="font-size:1.15rem;color:#16a34a;">
            {{ number_format($reservation->total, 0, ',', ' ') }} FCFA
          </div>
        </div>
      </div>

      <!-- Ordonnance -->
      @if($reservation->ordonnance)
      <div class="info-card">
        <h6><i class="ti ti-file-description" aria-hidden="true"></i> Ordonnance</h6>
        @php $ord = $reservation->ordonnance; @endphp
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div style="font-size:.85rem;font-weight:600;">
              @if($ord->statut === 'EN_ATTENTE')
                <span style="color:#d97706;"><i class="ti ti-clock" aria-hidden="true"></i> En attente de vérification</span>
              @elseif($ord->statut === 'VALIDEE')
                <span style="color:#16a34a;"><i class="ti ti-check" aria-hidden="true"></i> Validée</span>
              @else
                <span style="color:#dc2626;"><i class="ti ti-x" aria-hidden="true"></i> Refusée</span>
                @if($ord->motif_refus)
                  <div class="text-muted small">{{ $ord->motif_refus }}</div>
                @endif
              @endif
            </div>
            @if($ord->nom_medecin)
              <div class="text-muted" style="font-size:.78rem;">Dr {{ $ord->nom_medecin }}</div>
            @endif
            @if($ord->date_prescription)
              <div class="text-muted" style="font-size:.78rem;">Prescrite le {{ $ord->date_prescription->format('d/m/Y') }}</div>
            @endif
          </div>
          <div class="d-flex gap-2">
            <a href="{{ route('documents.ordonnance', $ord) }}" target="_blank"
               class="action-btn blue" style="font-size:.8rem;padding:.4rem .9rem;">
              <i class="ti ti-eye" aria-hidden="true"></i> Voir
            </a>
          </div>
        </div>
      </div>
      @endif

      <!-- Commentaire client -->
      @if($reservation->commentaire)
      <div class="info-card">
        <h6><i class="ti ti-message" aria-hidden="true"></i> Commentaire client</h6>
        <p class="mb-0" style="font-size:.875rem;color:#374151;">{{ $reservation->commentaire }}</p>
      </div>
      @endif

      <p class="small"><a href="{{ route('pharmacie.ordonnances', ['statut' => 'EN_ATTENTE']) }}">Examiner les ordonnances en attente</a></p>
      <!-- Actions selon statut -->
      @if($reservation->statut === 'EN_ATTENTE')
      <div class="info-card">
        <h6><i class="ti ti-settings" aria-hidden="true"></i> Actions</h6>
        <p class="text-muted small mb-3">Confirmez la disponibilité des médicaments avant de préparer la commande.</p>
        <form method="POST" action="{{ route('pharmacie.reservations.confirm', $reservation) }}">
          @csrf
          <button type="submit" class="action-btn green">
            <i class="ti ti-check" aria-hidden="true"></i> Confirmer la réservation
          </button>
        </form>
      </div>

      @elseif($reservation->statut === 'CONFIRMEE')
      <div class="info-card">
        <h6><i class="ti ti-settings" aria-hidden="true"></i> Actions</h6>
        <p class="text-muted small mb-3">Préparez les médicaments, puis marquez la réservation comme prête.</p>
        <form method="POST" action="{{ route('pharmacie.reservations.ready', $reservation) }}">
          @csrf
          <button type="submit" class="action-btn green">
            <i class="ti ti-package" aria-hidden="true"></i> Médicaments prêts
          </button>
        </form>
      </div>

      @elseif($reservation->statut === 'PRETE')
      <div class="info-card">
        <h6><i class="ti ti-settings" aria-hidden="true"></i> Finaliser le retrait</h6>

        @if($reservation->estPayee())
          <div class="mb-3">
            <span class="badge-payee">
              <i class="ti ti-circle-check-filled" aria-hidden="true"></i> Pré-payé via KKiaPay
            </span>
            <div class="text-muted small mt-1">
              Transaction : {{ $reservation->kkiapay_transaction_id }}<br>
              Payé le {{ $reservation->paiement_date?->format('d/m/Y à H:i') }}
            </div>
          </div>
        @endif

        <p class="text-muted small mb-3">
          Code de retrait client : <span class="code-big">{{ $reservation->code_retrait }}</span><br>
          Vérifiez l'identité du client{{ $reservation->estPayee() ? '.' : ' et collectez le paiement.' }}
        </p>
        <form method="POST" action="{{ route('pharmacie.reservations.complete', $reservation) }}">
          @csrf
          <div class="mb-3"><label for="pickup-code" class="form-label">Code présenté par le client</label><input id="pickup-code" name="code_retrait" class="form-control" maxlength="20" required autocomplete="off" value="{{ old('code_retrait') }}"></div>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:.82rem;">Mode de paiement</label>
            <select name="mode_paiement" class="form-select form-select-sm" required style="max-width:220px;">
              <option value="">-- Choisir --</option>
              @if($reservation->estPayee())
                <option value="KKIAPAY" selected>✅ KKiaPay (déjà payé)</option>
              @endif
              @if(!$reservation->estPayee())
              <option value="ESPECES">💵 Espèces</option>
              <option value="CARTE">💳 Carte bancaire</option>
              <option value="MOBILE_MONEY">Mobile Money</option>
              @endif
            </select>
          </div>
          <button type="submit" class="action-btn green"
                  onclick="return confirm('Confirmer le retrait et enregistrer la vente ?')">
            <i class="ti ti-shopping-bag-check" aria-hidden="true"></i> Valider le retrait
          </button>
        </form>
      </div>
      @endif

    </div>

    <div class="col-lg-4">

      <!-- Client -->
      <div class="info-card">
        <h6><i class="ti ti-user" aria-hidden="true"></i> Client</h6>
        <div class="fw-semibold">{{ $reservation->client->prenom }} {{ $reservation->client->nom }}</div>
        <div class="text-muted small">
          <i class="ti ti-mail" aria-hidden="true"></i> {{ $reservation->client->email ?? $reservation->client->user?->email ?? '—' }}
        </div>
        <div class="text-muted small">
          <i class="ti ti-phone" aria-hidden="true"></i> {{ $reservation->client->telephone ?? '—' }}
        </div>
      </div>

      <!-- Délai -->
      <div class="info-card">
        <h6><i class="ti ti-clock" aria-hidden="true"></i> Délai de retrait</h6>
        <div class="fw-semibold">{{ $reservation->date_limite_retrait->format('d/m/Y à H:i') }}</div>
        <div class="text-muted small">
          @if($reservation->estExpiree())
            <span style="color:#dc2626;"><i class="ti ti-alert-circle" aria-hidden="true"></i> Délai dépassé</span>
          @elseif(in_array($reservation->statut, ['RETIREE','ANNULEE','EXPIREE']))
            —
          @else
            {{ $reservation->date_limite_retrait->diffForHumans() }}
          @endif
        </div>
        @if($reservation->date_retrait)
          <div class="mt-2 text-muted small">
            <i class="ti ti-check" aria-hidden="true"></i> Retiré le {{ $reservation->date_retrait->format('d/m/Y à H:i') }}
          </div>
        @endif
      </div>

      <!-- Vente -->
      @if($reservation->vente)
      <div class="info-card">
        <h6><i class="ti ti-receipt" aria-hidden="true"></i> Vente enregistrée</h6>
        <div class="fw-semibold">{{ $reservation->vente->numero_ticket }}</div>
        <div class="text-muted small">
          Mode : {{ $reservation->vente->mode_paiement }}<br>
          Montant : {{ number_format($reservation->vente->montant_total, 0, ',', ' ') }} FCFA
        </div>
      </div>
      @endif

    </div>
  </div>

  @include('components.reservation-history', ['events' => $events])
</main>

@include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
