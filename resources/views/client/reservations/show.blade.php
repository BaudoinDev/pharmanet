<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <title>PharmaNet — Réservation {{ $reservation->numero_reservation }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  <script src="https://cdn.kkiapay.me/k.js"></script>
  @include('client._styles')
  <style>
    @keyframes spin { to { transform: rotate(360deg); } }
    .code-box {
      background: #f0fdf4; border: 2px dashed #86efac; border-radius: 1rem;
      padding: 1.5rem; text-align: center;
    }
    .code-box .code-val {
      font-family: monospace; font-size: 2rem; font-weight: 900;
      color: #15803d; letter-spacing: .15em; line-height: 1;
    }
    .code-box .code-lbl { font-size: .78rem; color: #6b7280; margin-top: .4rem; }

    .info-section {
      background: #fff; border-radius: .75rem;
      box-shadow: 0 1px 3px rgba(0,0,0,.07);
      padding: 1.25rem; margin-bottom: 1rem;
    }
    .info-section h6 {
      font-size: .72rem; font-weight: 700; text-transform: uppercase;
      letter-spacing: .06em; color: #9ca3af; margin-bottom: .75rem;
    }
    .detail-row {
      display: flex; align-items: center; justify-content: space-between;
      padding: .6rem 0; border-bottom: 1px solid #f3f4f6; gap: .5rem;
    }
    .detail-row:last-child { border-bottom: none; }
    .med-name { font-weight: 600; font-size: .875rem; }
    .med-meta { font-size: .75rem; color: #6b7280; }

    .timeline { position: relative; }
    .timeline-item {
      display: flex; align-items: flex-start; gap: .75rem;
      padding: .5rem 0;
    }
    .tl-dot {
      width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
      font-size: .8rem;
    }
    .tl-dot.done   { background: #dcfce7; color: #16a34a; }
    .tl-dot.active { background: #dbeafe; color: #2563eb; }
    .tl-dot.wait   { background: #f3f4f6; color: #9ca3af; }

    .badge-ordonnance {
      display: inline-flex; align-items: center; gap: .3rem;
      border-radius: 2rem; padding: .2rem .65rem;
      font-size: .72rem; font-weight: 600;
    }
    .badge-ord-attente  { background:#fffbeb;color:#92400e; }
    .badge-ord-validee  { background:#dcfce7;color:#15803d; }
    .badge-ord-refusee  { background:#fef2f2;color:#dc2626; }

    .pay-card {
      background: linear-gradient(135deg,#15803d 0%,#16a34a 100%);
      border-radius: .85rem; padding: 1.5rem; color: #fff; margin-bottom: 1rem;
    }
    .pay-card h6 { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;opacity:.75;margin-bottom:.6rem; }
    .pay-card .pay-amount { font-size: 1.75rem; font-weight: 900; letter-spacing: -.01em; }
    .pay-card .pay-sub { font-size:.8rem;opacity:.8;margin-top:.2rem; }
    .btn-pay {
      display: inline-flex; align-items: center; gap: .5rem;
      background: #fff; color: #15803d;
      font-weight: 700; font-size: .9rem;
      border: none; border-radius: .6rem;
      padding: .7rem 1.4rem; cursor: pointer;
      transition: background .15s, transform .1s;
    }
    .btn-pay:hover { background: #f0fdf4; transform: translateY(-1px); }
    .btn-pay:disabled { opacity:.55;cursor:not-allowed;transform:none; }
    .pay-done {
      display: inline-flex; align-items: center; gap: .4rem;
      background: rgba(255,255,255,.18); border-radius: .5rem;
      padding: .5rem 1rem; font-weight: 700; font-size: .9rem;
    }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

@include('client._sidebar', ['active' => 'reservations'])

<main class="main-content" id="main-content" tabindex="-1">
@include('components.form-errors')

  <div class="d-flex align-items-center gap-2 mb-4">
    <a href="{{ route('client.reservations.index') }}" class="btn-action"><i class="ti ti-arrow-left" aria-hidden="true"></i></a>
    <div>
      <h4 class="fw-bold mb-0">{{ $reservation->numero_reservation }}</h4>
      <p class="text-muted small mb-0">{{ $reservation->date_reservation->format('d/m/Y à H:i') }}</p>
    </div>
    <div class="ms-auto">
      @include('client._badge_statut', ['statut' => $reservation->statut])
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-8">

      <!-- Code de retrait -->
      @if(!in_array($reservation->statut, ['ANNULEE','EXPIREE']))
      <div class="code-box mb-3">
        <div class="code-lbl">Code de retrait à présenter en pharmacie</div>
        <div class="code-val">{{ $reservation->code_retrait }}</div>
        <div class="code-lbl mt-2">
          À retirer avant le <strong>{{ $reservation->date_limite_retrait->format('d/m/Y à H:i') }}</strong>
          ({{ $reservation->date_limite_retrait->diffForHumans() }})
        </div>
      </div>
      @endif

      <!-- Médicaments réservés -->
      <div class="info-section">
        <h6><i class="ti ti-pill" aria-hidden="true"></i> Médicaments réservés</h6>
        @foreach($reservation->details as $detail)
        <div class="detail-row">
          <div>
            <div class="med-name">{{ $detail->nom_medicament }}</div>
            <div class="med-meta">
              {{ $detail->quantite }} × {{ number_format($detail->prix_unitaire, 0, ',', ' ') }} FCFA
              @if($detail->necessite_ordonnance)
                <span style="background:#fef3c7;color:#92400e;padding:.1rem .4rem;border-radius:.3rem;font-size:.68rem;font-weight:700;">
                  Ordonnance requise
                </span>
              @endif
            </div>
          </div>
          <div class="fw-bold" style="white-space:nowrap;">
            {{ number_format($detail->sous_total, 0, ',', ' ') }} FCFA
          </div>
        </div>
        @endforeach
        <div class="detail-row">
          <div class="fw-bold">Total</div>
          <div class="fw-bold" style="font-size:1.1rem;color:#15803d;">
            {{ number_format($reservation->total, 0, ',', ' ') }} FCFA
          </div>
        </div>
      </div>

      <!-- Ordonnance -->
      @if($reservation->ordonnance)
      <div class="info-section">
        <h6><i class="ti ti-file-description" aria-hidden="true"></i> Ordonnance</h6>
        <div class="d-flex align-items-center justify-content-between">
          <div>
            @php $ord = $reservation->ordonnance; @endphp
            @if($ord->statut === 'EN_ATTENTE')
              <span class="badge-ordonnance badge-ord-attente"><i class="ti ti-clock" aria-hidden="true"></i> En vérification</span>
            @elseif($ord->statut === 'VALIDEE')
              <span class="badge-ordonnance badge-ord-validee"><i class="ti ti-check" aria-hidden="true"></i> Validée</span>
            @else
              <span class="badge-ordonnance badge-ord-refusee"><i class="ti ti-x" aria-hidden="true"></i> Refusée</span>
              @if($ord->motif_refus)
                <div class="text-muted" style="font-size:.8rem;margin-top:.3rem;">{{ $ord->motif_refus }}</div>
              @endif
            @endif
          </div>
          <a href="{{ route('documents.ordonnance', $reservation->ordonnance) }}"
             target="_blank" class="btn-action" title="Voir l'ordonnance" aria-label="Voir l'ordonnance">
            <i class="ti ti-external-link" aria-hidden="true"></i>
          </a>
        </div>
      </div>
      @endif

      <!-- Paiement KKiaPay (visible uniquement quand PRETE) -->
      @if($reservation->statut === 'PRETE')
      <div class="pay-card">
        <h6><i class="ti ti-credit-card" aria-hidden="true"></i> Paiement en ligne</h6>
        @if($reservation->estPayee())
          <div class="pay-done">
            <i class="ti ti-circle-check-filled" aria-hidden="true"></i>
            Payé via KKiaPay
          </div>
          <div style="font-size:.78rem;opacity:.8;margin-top:.5rem;">
            Transaction : {{ $reservation->kkiapay_transaction_id }}<br>
            le {{ $reservation->paiement_date?->format('d/m/Y à H:i') }}
          </div>
        @else
          <div class="pay-amount">{{ number_format($reservation->total, 0, ',', ' ') }} FCFA</div>
          <div class="pay-sub">Payez maintenant par Mobile Money (MTN, Moov) ou carte</div>
          <div class="mt-3">
            <button class="btn-pay" id="btnPay" onclick="lancerPaiement()">
              <i class="ti ti-brand-mastercard" aria-hidden="true"></i> Payer avec KKiaPay
            </button>
          </div>
          <div style="font-size:.72rem;opacity:.65;margin-top:.75rem;">
            Vous pouvez aussi payer directement à la pharmacie.
          </div>
        @endif
      </div>
      @endif

      @if(in_array($reservation->statut, ['EN_ATTENTE','CONFIRMEE']) && !$reservation->estExpiree())
      <div class="info-section"><h6>Ordonnance</h6><a href="{{ route('client.ordonnances', ['reservation' => $reservation->id]) }}">Transmettre une ordonnance ou consulter la décision</a></div>
      @endif
      <!-- Actions -->
      @if($reservation->peutEtreAnnulee())
      <div class="info-section">
        <h6><i class="ti ti-settings" aria-hidden="true"></i> Actions</h6>
        <form method="POST" action="{{ route('client.reservations.cancel', $reservation) }}"
              onsubmit="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ?')">
          @csrf
          <div class="mb-2">
            <label class="form-label small fw-semibold">Motif d'annulation (optionnel)</label>
            <input type="text" name="motif" class="form-control form-control-sm"
                   placeholder="Ex: Article trouvé ailleurs..." maxlength="200">
          </div>
          <button type="submit" class="btn btn-sm btn-outline-danger">
            <i class="ti ti-x me-1" aria-hidden="true"></i> Annuler la réservation
          </button>
        </form>
      </div>
      @endif

    </div>

    <div class="col-lg-4">

      <!-- Pharmacie -->
      <div class="info-section">
        <h6><i class="ti ti-building-store" aria-hidden="true"></i> Pharmacie</h6>
        <div class="fw-semibold">{{ $reservation->pharmacie->nom }}</div>
        <div class="text-muted small mt-1"><i class="ti ti-map-pin" aria-hidden="true"></i> {{ $reservation->pharmacie->adresse }}</div>
        <div class="text-muted small"><i class="ti ti-phone" aria-hidden="true"></i> {{ $reservation->pharmacie->telephone }}</div>
      </div>

      <!-- Progression -->
      <div class="info-section">
        <h6><i class="ti ti-list-check" aria-hidden="true"></i> Progression</h6>
        @php
          $statuts = ['EN_ATTENTE','CONFIRMEE','PRETE','RETIREE'];
          $currentIdx = array_search($reservation->statut, $statuts);
        @endphp
        <div class="timeline">
          @foreach(['EN_ATTENTE' => 'Réservation créée', 'CONFIRMEE' => 'Confirmée par la pharmacie', 'PRETE' => 'Médicaments prêts', 'RETIREE' => 'Retrait effectué'] as $s => $label)
          @php $idx = array_search($s, $statuts); @endphp
          <div class="timeline-item">
            <div class="tl-dot {{ $currentIdx > $idx ? 'done' : ($currentIdx === $idx ? 'active' : 'wait') }}">
              <i class="ti {{ $currentIdx > $idx ? 'ti-check' : ($currentIdx === $idx ? 'ti-circle' : 'ti-circle-dashed') }}" aria-hidden="true"></i>
            </div>
            <div style="padding-top:.3rem;">
              <div style="font-size:.82rem;font-weight:{{ $currentIdx === $idx ? '700' : '500' }};
                          color:{{ $currentIdx >= $idx ? '#111' : '#9ca3af' }};">{{ $label }}</div>
            </div>
          </div>
          @endforeach
        </div>

        @if(in_array($reservation->statut, ['ANNULEE','EXPIREE']))
          <div class="mt-2 p-2 rounded" style="background:#fef2f2;font-size:.8rem;color:#dc2626;">
            <i class="ti ti-alert-circle" aria-hidden="true"></i>
            Réservation {{ strtolower($reservation->labelStatut()) }}
            @if($reservation->motif_annulation) : {{ $reservation->motif_annulation }} @endif
          </div>
        @endif
      </div>

    </div>
  </div>

  @include('components.reservation-history', ['events' => $events])
</main>

@include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@if($reservation->statut === 'PRETE' && !$reservation->estPayee())
<script>
const KKIAPAY_PUBLIC_KEY = @js(config('services.kkiapay.public_key'));
const KKIAPAY_SANDBOX = @js((bool) config('services.kkiapay.sandbox'));
const PREPARE_URL = @js(route('client.reservations.payment.prepare', $reservation));
const PAYER_URL = @js(route('client.reservations.payer', $reservation));
const CSRF_TOKEN = @js(csrf_token());

function paymentMessage(message) {
  let box = document.getElementById('payment-message');
  if (!box) { box = document.createElement('p'); box.id = 'payment-message'; box.setAttribute('role', 'alert'); document.getElementById('btnPay').after(box); }
  box.textContent = message;
}
function resetBtn() {
  const btn = document.getElementById('btnPay');
  if (btn) { btn.disabled = false; btn.textContent = 'Payer avec KKiaPay'; }
}
async function paymentRequest(url, body = {}) {
  const response = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }, body: JSON.stringify(body) });
  const data = await response.json();
  if (!response.ok) throw new Error(data.message || 'Le paiement ne peut pas encore être confirmé.');
  return data;
}
async function lancerPaiement() {
  const btn = document.getElementById('btnPay');
  btn.disabled = true;
  btn.textContent = 'Ouverture…';
  paymentMessage('');
  try {
    if (!KKIAPAY_PUBLIC_KEY || typeof openKkiapayWidget !== 'function') throw new Error('Le paiement en ligne est momentanément indisponible.');
    const prepared = await paymentRequest(PREPARE_URL);
    openKkiapayWidget({ amount: prepared.amount, key: KKIAPAY_PUBLIC_KEY, sandbox: KKIAPAY_SANDBOX, name: @js($reservation->client->prenom.' '.$reservation->client->nom), data: prepared.data });
  } catch (error) { paymentMessage(error.message); resetBtn(); }
}
if (typeof addSuccessListener === 'function') addSuccessListener(async response => {
  try {
    const data = await paymentRequest(PAYER_URL, { transaction_id: response.transactionId });
    if (data.success) location.reload();
  } catch (error) { paymentMessage(error.message + ' Si vous avez été débité, ne payez pas une seconde fois et contactez la pharmacie.'); resetBtn(); }
});
if (typeof addFailedListener === 'function') addFailedListener(() => { paymentMessage('Le paiement n’a pas abouti.'); resetBtn(); });
if (typeof addCloseListener === 'function') addCloseListener(resetBtn);
</script>
@endif

</body>
</html>
