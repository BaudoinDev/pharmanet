<div class="pn-announcement"><div class="pn-container"><span>Votre santé mérite la proximité.</span><span><i class="ti ti-map-pin" aria-hidden="true"></i> Le réseau pharmacie au Bénin</span></div></div>
<header class="pn-public-header">
  <nav class="pn-container pn-public-nav" aria-label="Navigation principale">
    <a href="{{ route('home') }}" class="pn-brand-link" aria-label="PharmaNet, accueil">@include('components.brand')</a>
    <div class="pn-nav-links">
      <a href="{{ route('home') }}" @if(!$searchPage) aria-current="page" @endif>Accueil</a>
      <a href="{{ route('medicaments.search') }}" @if($searchPage) aria-current="page" @endif>Trouver un médicament</a>
      <a href="{{ route('home') }}#comment-ca-marche">Comment ça marche</a>
    </div>
    <div class="pn-nav-actions">
      <button type="button" class="nav-cart" onclick="toggleCart()" id="cartToggle" aria-controls="cartDrawer" aria-expanded="false" aria-label="Ma réservation en cours"><i class="ti ti-shopping-bag" aria-hidden="true"></i><span class="cart-badge" id="cartBadge" style="display:none;">0</span></button>
      @auth
        <a class="pn-button pn-button-primary pn-nav-account" href="{{ route('dashboard') }}"><i class="ti ti-user-circle" aria-hidden="true"></i> Mon espace</a>
      @else
        <a href="{{ route('login') }}" class="pn-nav-login">Connexion <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
      @endauth
    </div>
  </nav>
</header>
