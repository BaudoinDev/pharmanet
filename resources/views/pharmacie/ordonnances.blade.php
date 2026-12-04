<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <title>PharmaNet — Ordonnances</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  @include('pharmacie._styles')
  @include('components.ui-assets')
</head>
<body class="pn-workspace">

@include('pharmacie._sidebar', ['active' => 'ordonnances'])
@include('pharmacie._topbar', ['pageTitle' => 'Ordonnances'])

<main class="main-content" id="main-content" tabindex="-1">
  <h4 class="fw-bold mb-1">Ordonnances reçues</h4>
  <p class="text-muted mb-4">Documents liés aux réservations et décisions de la pharmacie.</p>
  @include('components.form-errors')
  <div class="d-flex flex-wrap gap-3 mb-4 small" aria-label="Résumé des ordonnances">
    <span>Total : <strong>{{ $counts->sum() }}</strong></span>
    <span>En attente : <strong>{{ $counts['EN_ATTENTE'] ?? 0 }}</strong></span>
    <span>Validées : <strong>{{ $counts['VALIDEE'] ?? 0 }}</strong></span>
    <span>Refusées : <strong>{{ $counts['REFUSEE'] ?? 0 }}</strong></span>
  </div>
  <nav class="d-flex gap-2 flex-wrap mb-3" aria-label="Filtrer les ordonnances">
    @foreach(['' => 'Toutes', 'EN_ATTENTE' => 'En attente', 'VALIDEE' => 'Validées', 'REFUSEE' => 'Refusées'] as $value => $label)
    <a class="btn {{ request('statut', '') === $value ? 'btn-success' : 'btn-outline-secondary' }}" style="min-height:44px;" href="{{ route('pharmacie.ordonnances', $value ? ['statut' => $value] : []) }}" @if(request('statut', '') === $value) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
  </nav>
  <section class="card-white" aria-label="Historique des ordonnances">
    @include('components.prescription-cards', ['pharmacyMode' => true])
  </section>
</main>
@include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
