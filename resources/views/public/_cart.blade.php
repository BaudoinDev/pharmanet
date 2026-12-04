<div class="cart-overlay" id="cartOverlay" onclick="toggleCart()"></div>
<div class="cart-drawer" id="cartDrawer" aria-label="Réservation en cours">
  <div class="cart-header">
    <h5><i class="ti ti-calendar-check" style="color:#16a34a;" aria-hidden="true"></i> Réservation en cours</h5>
    <button type="button" class="cart-close" onclick="toggleCart()" aria-label="Fermer le panier"><i class="ti ti-x" aria-hidden="true"></i></button>
  </div>
  <div class="cart-pharmacie" id="cartPharmacieBar" style="display:none;">
    <i class="ti ti-building-store" aria-hidden="true"></i>
    <span id="cartPharmacieName"></span>
  </div>
  <div class="cart-body" id="cartBody"></div>
  <div class="cart-footer" id="cartFooter" style="display:none;">
    <div class="cart-total-row">
      <span>Total estimé</span>
      <span class="total-val" id="cartTotal">0 FCFA</span>
    </div>
    @auth
      @if(Auth::user()->role === 'client')
        <label for="checkout-prescription" style="font-size:.85rem;">Ordonnance si nécessaire (PDF, JPG, PNG · 5 Mo max.)</label>
        <input id="checkout-prescription" type="file" name="ordonnance" form="reservationForm" accept=".pdf,.jpg,.jpeg,.png" class="form-control mb-2">
        <label for="checkout-comment" style="font-size:.85rem;">Commentaire (facultatif)</label>
        <textarea id="checkout-comment" name="commentaire" form="reservationForm" maxlength="500" class="form-control mb-2" rows="2"></textarea>
        <p id="checkout-error" role="alert" tabindex="-1" style="color:#b91c1c;font-size:.85rem;"></p>
        <button id="reserve-button" class="btn-reserver" onclick="submitReservation()">
          <i class="ti ti-check" aria-hidden="true"></i> Confirmer la réservation
        </button>
      @else
        <p style="font-size:.8rem;color:#6b7280;text-align:center;margin-bottom:.5rem;">
          Connectez-vous avec un compte client pour réserver.
        </p>
      @endif
    @else
      <a href="{{ route('login') }}" class="btn-reserver" style="display:block;text-align:center;text-decoration:none;">
        <i class="ti ti-login" aria-hidden="true"></i> Se connecter pour réserver
      </a>
    @endauth
    <p class="cart-legal">
      <i class="ti ti-info-circle" aria-hidden="true"></i>
      Réservation uniquement — retrait obligatoire en pharmacie sous 24–48h.
      Le retrait et la délivrance ont lieu en pharmacie.
    </p>
  </div>
</div>

{{-- Formulaire caché pour soumission --}}
@auth
  @if(Auth::user()->role === 'client')
  <form method="POST" action="{{ route('client.reservations.store') }}" id="reservationForm" style="display:none;">
    @csrf
    <input type="hidden" name="pharmacie_id" id="formPharmacieId">
    <div id="formMedicaments"></div>
  </form>
  @endif
@endauth
