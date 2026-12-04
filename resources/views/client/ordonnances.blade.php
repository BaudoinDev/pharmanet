<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <title>PharmaNet — Mes Ordonnances</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  @include('client._styles')
  <style>
    .upload-zone {
      border: 2px dashed #d1fae5; border-radius: 1rem;
      padding: 2.5rem; text-align: center; cursor: pointer;
      background: #f0fdf4; transition: all .2s;
    }
    .upload-zone:hover { border-color: var(--pn-accent); background: #e8ffe0; }
    .upload-zone i { font-size: 2.5rem; color: var(--pn-accent); margin-bottom: .75rem; display: block; }
    .upload-zone p { color: #6c757d; margin: 0; font-size: .875rem; }
    .upload-zone strong { color: var(--pn-accent-hover); }

    .ordo-card {
      border: 1.5px solid #e9ecef; border-radius: .85rem; padding: 1rem 1.25rem;
      display: flex; align-items: center; gap: 1rem; transition: all .15s;
    }
    .ordo-card:hover { border-color: var(--pn-accent); box-shadow: 0 2px 8px rgba(126,217,87,.15); }
    .ordo-icon {
      width: 44px; height: 44px; border-radius: .65rem;
      background: #faf5ff; display: flex; align-items: center;
      justify-content: center; color: #9333ea; font-size: 1.3rem; flex-shrink: 0;
    }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

@include('client._sidebar', ['active' => 'ordonnances'])

<main class="main-content" id="main-content" tabindex="-1">
  <h4 class="fw-bold mb-1">Mes ordonnances</h4>
  <p class="text-muted mb-4">Documents liés aux réservations et décisions de la pharmacie.</p>
  @include('components.form-errors')
  <div class="d-flex flex-wrap gap-3 mb-4 small" aria-label="Résumé des ordonnances">
    <span>Total : <strong>{{ $counts->sum() }}</strong></span>
    <span>En attente : <strong>{{ $counts['EN_ATTENTE'] ?? 0 }}</strong></span>
    <span>Validées : <strong>{{ $counts['VALIDEE'] ?? 0 }}</strong></span>
    <span>Refusées : <strong>{{ $counts['REFUSEE'] ?? 0 }}</strong></span>
  </div>
  <section class="card-white mb-4" aria-labelledby="upload-title">
    <h5 id="upload-title">Transmettre ou remplacer une ordonnance</h5>
    <p class="small text-muted">Choisissez une réservation en cours. Une ordonnance approuvée ne peut plus être remplacée.</p>
    @if($reservations->isEmpty())
      <p class="mb-0">Aucune réservation en cours ne permet l’envoi d’un document. <a href="{{ url('/') }}">Rechercher un médicament</a>.</p>
    @else
    <form method="POST" action="{{ route('client.ordonnances.upload') }}" enctype="multipart/form-data">
      @csrf
      <div class="mb-3"><label for="reservation_id" class="form-label">Réservation</label>
        <select id="reservation_id" name="reservation_id" class="form-select" required>
          <option value="">Choisir une réservation</option>
          @foreach($reservations as $reservation)<option value="{{ $reservation->id }}" @selected(old('reservation_id', request('reservation')) == $reservation->id)>{{ $reservation->numero_reservation }} · {{ $reservation->pharmacie->nom }}</option>@endforeach
        </select>
        @error('reservation_id')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
      </div>
      <div class="mb-3"><label for="prescription-file" class="form-label">Ordonnance (PDF, JPG ou PNG, 5 Mo maximum)</label>
        <input id="prescription-file" type="file" name="fichier" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required aria-describedby="file-help">
        <p id="file-help" class="small text-muted mt-1">Le document est accessible uniquement aux personnes autorisées.</p>
        @error('fichier')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
      </div>
      <button class="btn-green" style="min-height:44px;" type="submit">Transmettre à la pharmacie</button>
    </form>
    @endif
  </section>
  <section class="card-white" aria-label="Historique des ordonnances">
    @include('components.prescription-cards', ['pharmacyMode' => false])
  </section>
</main>
@include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
