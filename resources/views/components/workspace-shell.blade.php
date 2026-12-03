<a class="pn-skip-link" href="#main-content">Aller au contenu principal</a>
<header class="pn-mobile-bar">
  <button type="button" class="pn-icon-button" id="pn-menu-toggle" aria-controls="workspace-navigation" aria-expanded="false" aria-label="Ouvrir le menu">
    <i class="ti ti-menu-2" aria-hidden="true"></i>
  </button>
  <span class="pn-mobile-title">PharmaNet <span>{{ ['admin' => 'Administration', 'pharmacie' => 'Espace pharmacie', 'client' => 'Espace client'][Auth::user()->role] ?? '' }}</span></span>
</header>
<div class="pn-menu-backdrop" id="pn-menu-backdrop" hidden></div>
<noscript><style>@media(max-width:991.98px){.sidebar{position:static;transform:none;visibility:visible;width:100%;height:auto;max-height:none}.pn-mobile-bar{display:none}.main-content{padding-top:1.25rem!important}.topbar{position:static;padding-left:1rem}}</style></noscript>
