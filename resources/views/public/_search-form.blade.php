<div class="pn-search-box" id="recherche">
  <form id="searchForm" class="search-bar" method="GET" action="{{ route('medicaments.search') }}" role="search">
    <div class="search-input-wrap"><i class="ti ti-search" aria-hidden="true"></i><div><label for="searchInput">Quel médicament recherchez-vous ?</label><input type="search" name="q" id="searchInput" maxlength="100" value="{{ $initialQuery }}" aria-describedby="search-feedback" placeholder="Saisissez le nom du médicament…" autocomplete="off" required></div></div>
    <button type="submit" class="btn-search">Rechercher</button>
  </form>
  <div class="pn-search-assistance"><button type="button" class="location-btn" id="locationButton" aria-describedby="location-feedback" onclick="useGeolocation()"><i class="ti ti-current-location" aria-hidden="true"></i> Autour de moi</button><span id="location-feedback" role="status">La localisation reste facultative.</span></div>
  <noscript><p class="pn-search-feedback">Activez JavaScript pour consulter les disponibilités et utiliser le panier de réservation.</p></noscript>
  <p id="search-feedback" class="pn-search-feedback" role="status" aria-live="polite"></p>
</div>
