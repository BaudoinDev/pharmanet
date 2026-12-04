<aside class="sidebar" id="workspace-navigation" aria-label="Navigation principale">
  <button type="button" class="pn-icon-button pn-menu-close" data-pn-close aria-label="Fermer le menu"><i class="ti ti-x" aria-hidden="true"></i></button>
  <div class="sidebar-logo"><a href="{{ route('home') }}" class="pn-brand-link" aria-label="PharmaNet, accueil">@include('components.brand')</a></div>

  <nav class="sidebar-nav">
    <ul class="list-unstyled mb-0">
      <li><a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="ti ti-layout-dashboard" aria-hidden="true"></i> Vue Globale</a></li>
      <li><a href="{{ route('admin.pharmacies') }}" class="nav-link {{ request()->routeIs('admin.pharmacies') ? 'active' : '' }}"><i class="ti ti-pill" aria-hidden="true"></i> Pharmacies</a></li>
      <li><a href="{{ route('admin.demandes.pharmacies') }}" class="nav-link {{ request()->routeIs('admin.demandes.pharmacies') ? 'active' : '' }}"><i class="ti ti-clock-hour-4" aria-hidden="true"></i> Demandes</a></li>
      <li><a href="{{ route('admin.clients') }}" class="nav-link {{ request()->routeIs('admin.clients') ? 'active' : '' }}"><i class="ti ti-users" aria-hidden="true"></i> Clients</a></li>
      <li><a href="{{ route('admin.administrateurs') }}" class="nav-link {{ request()->routeIs('admin.administrateurs') ? 'active' : '' }}"><i class="ti ti-shield-check" aria-hidden="true"></i> Administrateurs</a></li>
    </ul>
  </nav>

  <div class="sidebar-footer">
    <div class="d-flex align-items-center gap-2 px-2 mb-1">
      <div class="d-flex align-items-center justify-content-center fw-bold text-white rounded-circle flex-shrink-0"
           style="width:38px;height:38px;background:var(--pn-accent);font-size:.82rem;">
        {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
      </div>
      <div style="min-width:0;">
        <div class="fw-semibold text-truncate" style="font-size:.8rem;">{{ Auth::user()->name }}</div>
        <div class="text-muted text-truncate" style="font-size:.72rem;">{{ Auth::user()->email }}</div>
      </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="btn-logout"><i class="ti ti-logout" aria-hidden="true"></i> Déconnexion</button>
    </form>
  </div>
</aside>

@include('components.workspace-shell')
