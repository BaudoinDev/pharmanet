<details class="pn-activity-card" @if(request()->integer('history_page') > 1) open @endif>
  <summary id="reservation-history-heading"><h2 class="h6 fw-bold d-inline">Historique de la réservation</h2> <span class="small text-muted">({{ $events->total() }} événements)</span></summary>
  <div class="mt-3">
  <p class="small text-muted">Changements les plus récents en premier · {{ config('app.timezone') }}</p>
  @if($events->isEmpty())
    <p class="mb-0">Aucun événement enregistré pour cette réservation.</p>
    <p class="small text-muted mt-2 mb-0">L’historique détaillé commence avec les changements effectués depuis l’activation du suivi.</p>
  @else
    <ol class="pn-activity-list" role="list">
      @foreach($events as $event)
        <li class="pn-activity-item">
          <p class="fw-semibold mb-1">{{ $event->label() }}</p>
          <p class="small text-muted mb-0">{{ $event->actorLabel() }} · <time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->format('d/m/Y à H:i') }}</time></p>
        </li>
      @endforeach
    </ol>
    {{ $events->fragment('reservation-history-heading')->links() }}
  @endif
  </div>
</details>
