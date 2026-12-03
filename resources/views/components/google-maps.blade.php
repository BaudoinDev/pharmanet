@props([
    'id'         => 'gmap',
    'height'     => '300px',
    'lat'        => null,
    'lng'        => null,
    'zoom'       => 12,
    'showSearch' => false,
    'inputId'    => null,
    'latInputId' => null,
    'lngInputId' => null,
])

@if(filled(config('googlemaps.api_key')))
<div id="{{ $id }}"
     style="width:100%;height:{{ $height }};border-radius:.75rem;overflow:hidden;background:#e8f5e9;">
</div>

<script>
(function() {
  var CFG = {
    id        : @js($id),
    lat       : @js((float) ($lat ?? config('googlemaps.default_lat'))),
    lng       : @js((float) ($lng ?? config('googlemaps.default_lng'))),
    zoom      : @js((int) $zoom),
    search    : @js((bool) $showSearch),
    inputId   : @js($inputId),
    latIn     : @js($latInputId),
    lngIn     : @js($lngInputId),
    hasMarker : @js($lat !== null && $lng !== null),
  };

  function initMap() {
    var el = document.getElementById(CFG.id);
    if (!el) return;

    var center = { lat: CFG.lat, lng: CFG.lng };
    var map    = new google.maps.Map(el, { zoom: CFG.zoom, center: center });
    var marker = CFG.hasMarker
      ? new google.maps.Marker({ position: center, map: map })
      : null;

    if (CFG.search && CFG.inputId) {
      var input = document.getElementById(CFG.inputId);
      if (!input) return;

      var ac = new google.maps.places.Autocomplete(input, {
        componentRestrictions: { country: @js(config('googlemaps.default_country')) },
        fields: ['geometry', 'formatted_address'],
      });

      ac.addListener('place_changed', function () {
        var place = ac.getPlace();
        if (!place.geometry) return;

        var loc = place.geometry.location;
        map.setCenter(loc);
        map.setZoom(15);

        if (marker) marker.setMap(null);
        marker = new google.maps.Marker({ position: loc, map: map });

        if (CFG.latIn) document.getElementById(CFG.latIn).value = loc.lat();
        if (CFG.lngIn) document.getElementById(CFG.lngIn).value = loc.lng();
        input.value = place.formatted_address;
      });
    }
  }

  if (typeof google !== 'undefined' && google.maps) {
    initMap();
  } else {
    window.__gmQueue = window.__gmQueue || [];
    window.__gmQueue.push(initMap);
  }
})();
</script>

@once
<script>
  function __gmInit() {
    (window.__gmQueue || []).forEach(function(fn) { fn(); });
    window.__gmQueue = [];
  }
</script>
<script async defer
  src="https://maps.googleapis.com/maps/api/js?key={{ config('googlemaps.api_key') }}&libraries=places&callback=__gmInit">
</script>
@endonce

@else
<p class="small text-muted mb-0" role="status">La carte est indisponible. Vous pouvez saisir votre adresse et poursuivre l’inscription.</p>
@endif
