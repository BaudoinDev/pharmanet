<aside class="sidebar" id="workspace-navigation" aria-label="Navigation principale">
  <button type="button" class="pn-icon-button pn-menu-close" data-pn-close aria-label="Fermer le menu"><i class="ti ti-x" aria-hidden="true"></i></button>
  <div class="sidebar-logo"><a href="{{ route('home') }}" class="pn-brand-link" aria-label="PharmaNet, accueil">@include('components.brand')</a></div>

  <nav class="sidebar-nav">
    <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#9ca3af;padding:.5rem .85rem .35rem;">Espace pharmacie</div>
    <ul class="list-unstyled mb-0">
      <li>
        <a href="{{ route('pharmacie.dashboard') }}" class="nav-link {{ ($active ?? '') === 'dashboard' ? 'active' : '' }}">
          <i class="ti ti-layout-dashboard" aria-hidden="true"></i> Tableau de bord
        </a>
      </li>
      <li>
        <a href="{{ route('pharmacie.reservations.index') }}" class="nav-link {{ ($active ?? '') === 'reservations' ? 'active' : '' }}">
          <i class="ti ti-calendar-check" aria-hidden="true"></i> Réservations
        </a>
      </li>
      <li>
        <a href="{{ route('pharmacie.notifications.index') }}" class="nav-link {{ ($active ?? '') === 'notifications' ? 'active' : '' }}" @if(($active ?? '') === 'notifications') aria-current="page" @endif>
          <i class="ti ti-bell" aria-hidden="true"></i> Notifications
          @if($reservationUnreadCount > 0)
            <span class="pn-unread-count">{{ $reservationUnreadCount > 99 ? '99+' : $reservationUnreadCount }}<span class="pn-sr-only"> non lues</span></span>
          @endif
        </a>
      </li>
      <li>
        <a href="{{ route('pharmacie.ordonnances') }}" class="nav-link {{ ($active ?? '') === 'ordonnances' ? 'active' : '' }}">
          <i class="ti ti-file-description" aria-hidden="true"></i> Ordonnances
        </a>
      </li>
      <li>
        <a href="{{ route('pharmacie.medicaments') }}" class="nav-link {{ ($active ?? '') === 'medicaments' ? 'active' : '' }}">
          <i class="ti ti-pill" aria-hidden="true"></i> Médicaments
        </a>
      </li>
      <li>
        <a href="{{ route('pharmacie.categories') }}" class="nav-link {{ ($active ?? '') === 'categories' ? 'active' : '' }}">
          <i class="ti ti-tag" aria-hidden="true"></i> Catégories
        </a>
      </li>
      <li>
        <a href="{{ route('pharmacie.parametres') }}" class="nav-link {{ ($active ?? '') === 'parametres' ? 'active' : '' }}">
          <i class="ti ti-settings" aria-hidden="true"></i> Paramètres
        </a>
      </li>
    </ul>
  </nav>

  <div class="sidebar-footer">
    <div class="d-flex align-items-center gap-2 px-2 mb-1">
      <div class="avatar-initials">
        {{ strtoupper(substr($pharmacie->nom ?? 'PH', 0, 2)) }}
      </div>
      <div style="min-width:0;">
        <div class="fw-semibold text-truncate" style="font-size:.8rem;">{{ $pharmacie->nom ?? '' }}</div>
        <div class="text-muted text-truncate" style="font-size:.72rem;">{{ Auth::user()->email }}</div>
      </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="btn-logout">
        <i class="ti ti-logout" aria-hidden="true"></i> Déconnexion
      </button>
    </form>
  </div>
</aside>

@include('components.workspace-shell')
