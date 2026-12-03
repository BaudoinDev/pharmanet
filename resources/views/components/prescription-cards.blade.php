@forelse($ordonnances as $ordonnance)
<article class="border rounded-3 p-3 mb-3" style="overflow-wrap:anywhere;">
  <div class="d-flex justify-content-between gap-3 flex-wrap align-items-start">
    <div>
      <h6 class="fw-bold mb-1">{{ $ordonnance->reservation->numero_reservation }}</h6>
      <p class="small text-muted mb-1">{{ $pharmacyMode ? $ordonnance->client->prenom.' '.$ordonnance->client->nom : $ordonnance->reservation->pharmacie->nom }}</p>
      <p class="small mb-1">Statut : <strong>{{ ['EN_ATTENTE' => 'En attente', 'VALIDEE' => 'Validée', 'REFUSEE' => 'Refusée'][$ordonnance->statut] ?? $ordonnance->statut }}</strong></p>
      @if($ordonnance->date_validation)<p class="small text-muted mb-1">Décision du {{ $ordonnance->date_validation->format('d/m/Y à H:i') }}</p>@endif
      @if($ordonnance->date_prescription)<p class="small mb-1">Prescription du {{ $ordonnance->date_prescription->format('d/m/Y') }} · Validité : {{ $ordonnance->validite_jours }} jours</p>@endif
      @if($ordonnance->motif_refus)<p class="small text-danger mb-1">Motif : {{ $ordonnance->motif_refus }}</p>@endif
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-secondary" style="min-height:44px;" href="{{ route('documents.ordonnance', $ordonnance) }}">Télécharger</a>
      <a class="btn btn-outline-success" style="min-height:44px;" href="{{ route(($pharmacyMode ? 'pharmacie' : 'client').'.reservations.show', $ordonnance->reservation) }}">Réservation</a>
    </div>
  </div>
  @if($pharmacyMode && ($ordonnance->statut === 'EN_ATTENTE' || ($ordonnance->statut === 'VALIDEE' && !$ordonnance->estValide())) && in_array($ordonnance->reservation->statut, ['EN_ATTENTE','CONFIRMEE']) && !$ordonnance->reservation->estExpiree())
    <details class="mt-3">
      <summary class="fw-semibold py-2">Examiner et enregistrer une décision</summary>
      <p class="small text-muted">Consultez le document et vérifiez sa conformité avant toute validation.</p>
      <form method="POST" action="{{ route('pharmacie.ordonnances.review', $ordonnance) }}">
        @csrf
        <div class="row g-3">
          <div class="col-sm-6"><label class="form-label" for="doctor-{{ $ordonnance->id }}">Médecin prescripteur</label><input id="doctor-{{ $ordonnance->id }}" name="nom_medecin" class="form-control" maxlength="150" value="{{ old('nom_medecin') }}"></div>
          <div class="col-sm-6"><label class="form-label" for="date-{{ $ordonnance->id }}">Date de prescription</label><input id="date-{{ $ordonnance->id }}" type="date" name="date_prescription" class="form-control" max="{{ today()->toDateString() }}" value="{{ old('date_prescription') }}"></div>
          <div class="col-sm-6"><label class="form-label" for="validity-{{ $ordonnance->id }}">Validité vérifiée (jours)</label><input id="validity-{{ $ordonnance->id }}" type="number" name="validite_jours" class="form-control" min="1" max="365" value="{{ old('validite_jours', 90) }}"></div>
          <div class="col-12"><label class="form-label" for="reason-{{ $ordonnance->id }}">Motif du refus (obligatoire en cas de refus)</label><textarea id="reason-{{ $ordonnance->id }}" name="motif_refus" class="form-control" maxlength="1000" rows="2">{{ old('motif_refus') }}</textarea></div>
        </div>
        <div class="d-flex gap-2 flex-wrap mt-3">
          <button class="btn btn-success" style="min-height:44px;" name="statut" value="VALIDEE">Valider l’ordonnance</button>
          <button class="btn btn-outline-danger" style="min-height:44px;" name="statut" value="REFUSEE">Refuser avec motif</button>
        </div>
      </form>
    </details>
  @endif
</article>
@empty
<p class="text-muted text-center py-4">Aucune ordonnance dans cette liste.</p>
@endforelse
{{ $ordonnances->links() }}
