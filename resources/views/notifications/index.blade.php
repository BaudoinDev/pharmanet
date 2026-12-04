<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PharmaNet — Notifications</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  @include($space.'._styles')
  @include('components.ui-assets')
</head>
<body class="pn-workspace">
@include($space.'._sidebar', ['active' => 'notifications'])
<main class="main-content" id="main-content" tabindex="-1">
  <header class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
      <h1 class="h4 fw-bold mb-2">Notifications</h1>
      <p class="text-muted mb-0">Les nouvelles étapes de vos réservations, au même endroit.</p>
    </div>
    @if($unread > 0)
      <form method="POST" action="{{ route($space.'.notifications.read-all') }}">
        @csrf
        <button type="submit" class="btn btn-outline-success pn-notification-action">Tout marquer comme lu</button>
      </form>
    @endif
  </header>
  <div class="pn-activity-card">
    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Filtrer les notifications">
      @foreach(['all' => 'Toutes', 'unread' => 'Non lues'] as $value => $label)
        <a class="btn {{ $filter === $value ? 'btn-success' : 'btn-outline-success' }} pn-notification-action" href="{{ route($space.'.notifications.index', ['filter' => $value]) }}" @if($filter === $value) aria-current="page" @endif>{{ $label }}@if($value === 'unread') ({{ $unread }})@endif</a>
      @endforeach
    </nav>
    <p class="small text-muted mb-3">Heures affichées en {{ config('app.timezone') }}. Ouvrez une notification pour la marquer comme lue.</p>
    @if($notifications->isEmpty())
      <div class="py-4" data-notifications-empty>
        <h2 class="h5">{{ $filter === 'unread' ? 'Vous êtes à jour' : 'Aucune notification pour le moment' }}</h2>
        <p class="text-muted">Les nouvelles étapes de vos réservations apparaîtront ici.</p>
        <a class="btn btn-outline-success pn-notification-action" href="{{ route($space.'.reservations.index') }}">Voir mes réservations</a>
      </div>
    @else
      <ol class="pn-notification-list" role="list">
        @foreach($notifications as $notification)
          <li class="pn-notification-item" data-notification-id="{{ $notification->id }}">
            <div>
              <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h2 class="h6 fw-bold mb-0">{{ $notification->event->label() }}</h2>
                @if(!$notification->read_at)<span class="pn-unread-label">Non lue</span>@endif
              </div>
              <p class="mb-1">{{ $notification->event->reservation->numero_reservation }}</p>
              <p class="small text-muted mb-1">{{ $notification->event->reservation->pharmacie->nom }}</p>
              <time class="small text-muted" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('d/m/Y à H:i') }}</time>
            </div>
            <form method="POST" action="{{ route($space.'.notifications.open', $notification) }}">
              @csrf
              <button class="btn btn-outline-success pn-notification-action" type="submit" aria-label="Voir la réservation {{ $notification->event->reservation->numero_reservation }}">Voir la réservation</button>
            </form>
          </li>
        @endforeach
      </ol>
      {{ $notifications->links() }}
    @endif
  </div>
</main>
@include('components.toast')
</body>
</html>
