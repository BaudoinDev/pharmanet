<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Trouvez vos médicaments dans les pharmacies du réseau PharmaNet au Bénin, consultez les disponibilités et réservez pour un retrait en pharmacie.">
  <title>PharmaNet — {{ $searchPage ? 'Trouver un médicament' : 'Votre pharmacie, plus proche' }}</title>
  <link rel="icon" href="{{ asset('pharmanet-icon.svg') }}" type="image/svg+xml">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  @include('components.ui-assets')
</head>
<body class="pn-public {{ $searchPage ? 'pn-search-page' : 'pn-home-page' }}">
<a href="#main-content" class="pn-skip-link">Aller au contenu principal</a>
@include('public._header')
<main id="main-content" tabindex="-1">
@if(!$searchPage)
  <section class="pn-hero"><div class="pn-container pn-hero-grid">
    <div class="pn-hero-copy" data-pn-reveal>
      <p class="pn-eyebrow"><span></span> La santé, plus proche de vous</p>
      <h1>La bonne pharmacie.<br>Le bon médicament.<br><em>Tout simplement.</em></h1>
      <p class="pn-hero-description">Moins de déplacements, plus de sérénité. Trouvez les médicaments disponibles et préparez votre retrait auprès d’une pharmacie du réseau.</p>
      @include('public._search-form')
      <div class="pn-hero-trust"><span><i class="ti ti-shield-check" aria-hidden="true"></i> Documents privés</span><span><i class="ti ti-building-store" aria-hidden="true"></i> Retrait en pharmacie</span></div>
    </div>
    <div class="pn-hero-art" data-pn-reveal>
      <div class="pn-hero-art-frame">@include('components.pharmacy-illustration')</div>
      <div class="pn-hero-stamp"><span><i class="ti ti-heart-handshake" aria-hidden="true"></i></span><div><strong>Un lien de confiance</strong><small>Entre vous et votre pharmacie</small></div></div>
      <span class="pn-art-caption">LE SOIN COMMENCE PAR LA PROXIMITÉ</span>
    </div>
  </div></section>
@else
  <section class="pn-search-intro"><div class="pn-container">
    <a href="{{ route('home') }}" class="pn-breadcrumb"><i class="ti ti-arrow-left" aria-hidden="true"></i> Retour à l’accueil</a>
    <p class="pn-eyebrow">Votre recherche, en toute simplicité</p>
    <h1>Le médicament qu’il vous faut.<br><em>La pharmacie pour vous accompagner.</em></h1>
    <p>Consultez les disponibilités, comparez les prix affichés et réservez votre retrait.</p>
    @include('public._search-form')
  </div></section>
  <section id="searchStart" class="pn-container pn-search-start" @if(mb_strlen($initialQuery) >= 2) hidden @endif><span class="pn-empty-icon"><i class="ti ti-pill" aria-hidden="true"></i></span><h2>Votre recherche commence ici</h2><p>Entrez au moins deux caractères du nom de votre médicament.<br>Vous pourrez ensuite affiner les disponibilités affichées.</p><div class="pn-search-hints"><span><i class="ti ti-check" aria-hidden="true"></i> Disponibilité du stock</span><span><i class="ti ti-moon" aria-hidden="true"></i> Pharmacies de garde</span><span><i class="ti ti-receipt" aria-hidden="true"></i> Prix en FCFA</span></div></section>
@endif
  <section class="results-section" id="resultsSection" aria-busy="false" aria-labelledby="resultsTitle"><div class="pn-container">
    <div class="results-header"><div><p class="pn-eyebrow">Les disponibilités du réseau</p><h2 id="resultsTitle">Résultats</h2><p id="resultsSubtitle"></p></div><a href="{{ $searchPage ? '#recherche' : route('medicaments.search') }}" class="pn-text-link">{{ $searchPage ? 'Modifier la recherche' : 'Espace de recherche' }} <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></div>
    <div class="pn-results-tools" id="resultsTools" hidden><fieldset><legend class="pn-sr-only">Filtrer les disponibilités affichées</legend><label><input id="availableOnly" type="checkbox"> En stock uniquement</label><label><input id="gardeOnly" type="checkbox"> Pharmacies de garde</label></fieldset><div><label for="resultSort">Trier par</label><select id="resultSort"><option value="relevance">Pertinence</option><option value="price">Prix croissant</option><option value="distance" id="distanceSort" disabled>Distance</option></select></div></div>
    <div class="results-grid" id="resultsGrid"></div>
  </div></section>
@if(!$searchPage)
  <section class="pn-network-strip"><div class="pn-container pn-network-grid"><div><p class="pn-eyebrow">Un réseau à vos côtés</p><h2>La proximité fait<br>toute la différence.</h2></div>@foreach(['pharmacies' => 'Pharmacies partenaires', 'medicaments' => 'Médicaments référencés', 'garde' => 'Pharmacies de garde'] as $key => $label)<div class="pn-network-stat" data-pn-reveal><strong>{{ number_format($stats[$key], 0, ',', ' ') }}<span>{{ $key === 'garde' ? '' : '.' }}</span></strong><span>{{ $label }}</span></div>@endforeach</div></section>
  <section class="pn-section" id="comment-ca-marche"><div class="pn-container"><div class="pn-section-heading" data-pn-reveal><p class="pn-eyebrow">Votre parcours, simplifié</p><h2>Trois étapes.<br><em>Un souci en moins.</em></h2><p>De la recherche au retrait, gardez le fil de votre réservation.</p></div><div class="pn-steps-grid">
    @foreach([['01','ti-search','Trouvez votre médicament','Recherchez son nom et consultez les disponibilités dans les pharmacies du réseau.'], ['02','ti-calendar-check','Réservez sereinement','Choisissez votre pharmacie et transmettez votre ordonnance si elle est nécessaire.'], ['03','ti-building-store','Retirez en pharmacie','Suivez la préparation et présentez votre code de retrait pour récupérer votre réservation.']] as [$step,$icon,$title,$text])<article class="pn-step-card" data-pn-reveal><div class="pn-step-top"><span class="pn-service-icon"><i class="ti {{ $icon }}" aria-hidden="true"></i></span><span>{{ $step }}</span></div><h3>{{ $title }}</h3><p>{{ $text }}</p></article>@endforeach
  </div></div></section>
  <section class="pn-care-section"><div class="pn-container pn-care-grid"><div class="pn-care-visual" aria-hidden="true"><span class="pn-care-cross">+</span><div class="pn-care-note"><i class="ti ti-file-check"></i><span>Vos documents restent privés.<small>Accessibles aux comptes autorisés.</small></span></div></div><div data-pn-reveal><p class="pn-eyebrow">La confiance, à chaque étape</p><h2>Le numérique vous rapproche.<br><em>Votre pharmacie vous accompagne.</em></h2><p>Retrouvez vos réservations, vos ordonnances et vos notifications dans un espace personnel pensé pour vous.</p><ul><li><i class="ti ti-check" aria-hidden="true"></i> Un suivi clair de vos réservations</li><li><i class="ti ti-check" aria-hidden="true"></i> Vos ordonnances examinées par la pharmacie</li><li><i class="ti ti-check" aria-hidden="true"></i> Vos documents protégés par un accès contrôlé</li></ul><a class="pn-button pn-button-primary" href="{{ route('client.inscription') }}">Créer mon espace <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></div></div></section>
  <section class="pn-section pn-faq-section"><div class="pn-container pn-faq-grid"><div data-pn-reveal><p class="pn-eyebrow">Quelques réponses utiles</p><h2>On vous<br><em>éclaire.</em></h2><p>Les essentiels pour préparer votre première réservation.</p></div><div class="pn-faq-list">
    @foreach([['Comment fonctionne une réservation ?','Choisissez un médicament disponible, ajoutez-le à votre réservation et connectez-vous avec votre compte client. La pharmacie prend ensuite en charge sa préparation.'], ['Une ordonnance est-elle nécessaire ?','Certains médicaments nécessitent une ordonnance. Cette information est indiquée dans les résultats. La pharmacie doit examiner et valider le document avant la mise à disposition des médicaments concernés.'], ['Dois-je partager ma localisation ?','Non. La recherche fonctionne sans localisation. Vous pouvez activer « Autour de moi » pour trier les résultats affichés par distance lorsque les coordonnées sont disponibles.'], ['Où récupérer mes médicaments ?','Le retrait a lieu dans la pharmacie choisie. Consultez le statut et le délai indiqués dans votre réservation, puis présentez votre code de retrait.']] as [$question,$answer])<details><summary>{{ $question }}<i class="ti ti-plus" aria-hidden="true"></i></summary><p>{{ $answer }}</p></details>@endforeach
  </div></div></section>
  <section class="pn-partner-section"><div class="pn-container pn-partner-card" data-pn-reveal><div><p class="pn-eyebrow">Professionnels de santé</p><h2>Votre pharmacie a toute sa place ici.</h2><p>Rendez votre catalogue plus accessible et accompagnez vos clients dans leurs réservations.</p></div><a class="pn-button pn-button-light" href="{{ route('pharmacie.register') }}">Rejoindre le réseau <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></div></section>
@endif
</main>
@include('public._footer')
@include('public._cart')
@include('components.toast')
@include('public._search-script')
</body>
</html>
