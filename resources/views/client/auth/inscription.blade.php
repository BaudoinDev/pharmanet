<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Inscription Client</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    html, body { height: 100%; margin: 0; font-family: system-ui, -apple-system, sans-serif; }

    .wrap { display: flex; min-height: 100vh; }

    /* ── Panneau gauche ── */
    .panel-left {
      width: 40%;
      background: linear-gradient(155deg, #14532d 0%, #166534 50%, #15803d 100%);
      display: flex; flex-direction: column; justify-content: space-between;
      padding: 2.5rem 2.25rem; position: sticky; top: 0; height: 100vh;
      overflow: hidden;
    }
    .panel-left::before {
      content:''; position:absolute; width:340px; height:340px; border-radius:50%;
      background:rgba(134,239,172,.07); top:-80px; right:-80px;
    }
    .panel-left::after {
      content:''; position:absolute; width:240px; height:240px; border-radius:50%;
      background:rgba(134,239,172,.06); bottom:-60px; left:-60px;
    }

    .panel-brand { position:relative; z-index:2; }
    .panel-mid   { position:relative; z-index:2; }
    .panel-foot  { position:relative; z-index:2; color:rgba(255,255,255,.4); font-size:.75rem; }

    .panel-mid h2 { font-size:1.55rem; font-weight:800; color:#fff; line-height:1.3; margin-bottom:.75rem; }
    .panel-mid p  { color:rgba(255,255,255,.7); font-size:.875rem; line-height:1.7; margin-bottom:1.5rem; }

    .benefit-item {
      display:flex; align-items:center; gap:.65rem;
      color:rgba(255,255,255,.85); font-size:.83rem; margin-bottom:.75rem;
    }
    .benefit-icon {
      width:30px; height:30px; border-radius:.5rem;
      background:rgba(134,239,172,.18); display:flex; align-items:center; justify-content:center;
      color:#86efac; font-size:1rem; flex-shrink:0;
    }

    /* ── Panneau droit ── */
    .panel-right {
      flex:1; background:#f5f7fa;
      display:flex; align-items:flex-start; justify-content:center;
      padding:2.5rem 2rem; overflow-y:auto;
    }
    .form-card {
      background:#fff; border-radius:1.1rem; padding:2rem 2.25rem;
      width:100%; max-width:580px;
      box-shadow:0 2px 16px rgba(0,0,0,.07);
    }

    .form-title    { font-size:1.3rem; font-weight:800; color:#111827; margin-bottom:.2rem; }
    .form-subtitle { font-size:.85rem; color:#6b7280; margin-bottom:1.5rem; }

    .section-label {
      font-size:.68rem; font-weight:700; letter-spacing:.08em;
      text-transform:uppercase; color:#9ca3af;
      border-bottom:1px solid #f3f4f6; padding-bottom:.4rem; margin:1.4rem 0 .9rem;
    }
    .section-label:first-of-type { margin-top:0; }

    .form-label { font-size:.8rem; font-weight:600; color:#374151; margin-bottom:.3rem; }
    .form-control, .form-select {
      border:1.5px solid #e5e7eb; border-radius:.6rem;
      font-size:.875rem; padding:.6rem .85rem; color:#111;
      transition:border-color .2s, box-shadow .2s;
    }
    .form-control:focus, .form-select:focus {
      border-color:#16a34a; box-shadow:0 0 0 3px rgba(22,163,74,.12); outline:none;
    }
    .form-control.is-invalid { border-color:#f87171; }
    .invalid-feedback { font-size:.775rem; }

    .input-wrap { position:relative; }
    .input-wrap i.eye {
      position:absolute; right:.75rem; top:50%;
      transform:translateY(-50%); color:#9ca3af; cursor:pointer; font-size:1rem;
    }

    /* Map zone */
    .map-zone {
      border:1.5px solid #e5e7eb; border-radius:.75rem; overflow:hidden;
      margin-top:.65rem;
    }
    .map-hint {
      font-size:.75rem; color:#9ca3af; margin-top:.4rem;
      display:flex; align-items:center; gap:.3rem;
    }

    /* Submit */
    .btn-submit {
      background:#16a34a; color:#fff; border:none;
      border-radius:.65rem; padding:.8rem; font-weight:700;
      font-size:.95rem; width:100%; cursor:pointer;
      transition:background .15s; display:flex; align-items:center; justify-content:center; gap:.4rem;
    }
    .btn-submit:hover { background:#15803d; }

    .alert-error {
      background:#fef2f2; border:1px solid #fecaca; border-radius:.65rem;
      padding:.75rem 1rem; color:#dc2626; font-size:.875rem;
      display:flex; align-items:center; gap:.5rem; margin-bottom:1.25rem;
    }

    @media (max-width:768px) {
      .panel-left { display:none; }
      .panel-right { padding:1.5rem 1rem; }
    }
  </style>
  @include('components.ui-assets')
</head>
<body>
<div class="wrap">

  <!-- ═══ PANNEAU GAUCHE ═══ -->
  <div class="panel-left">

    <div class="panel-brand">
      <a href="{{ url('/') }}" class="text-decoration-none d-flex align-items-center gap-2">
        <img src="{{ asset('logo.png') }}" alt="PharmaNet"
             style="height:36px;filter:brightness(0) invert(1);mix-blend-mode:normal;">
      </a>
    </div>

    <div class="panel-mid">
      <h2>Accédez à vos médicaments en quelques clics</h2>
      <p>Rejoignez PharmaNet et commandez vos médicaments auprès des pharmacies de votre quartier, en ligne ou sur ordonnance.</p>

      <div class="benefit-item">
        <div class="benefit-icon"><i class="ti ti-map-pin" aria-hidden="true"></i></div>
        <span>Pharmacies proches géolocalisées en temps réel</span>
      </div>
      <div class="benefit-item">
        <div class="benefit-icon"><i class="ti ti-pill" aria-hidden="true"></i></div>
        <span>Recherche instantanée de médicaments et disponibilités</span>
      </div>
      <div class="benefit-item">
        <div class="benefit-icon"><i class="ti ti-file-description" aria-hidden="true"></i></div>
        <span>Envoi d'ordonnances directement depuis l'application</span>
      </div>
      <div class="benefit-item">
        <div class="benefit-icon"><i class="ti ti-shield-check" aria-hidden="true"></i></div>
        <span>Données sécurisées et confidentialité garantie</span>
      </div>
    </div>

    <div class="panel-foot">
      PharmaNet &copy; {{ date('Y') }} — Réseau pharmaceutique numérique
    </div>

  </div>

  <!-- ═══ PANNEAU DROIT ═══ -->
  <div class="panel-right">
    <div class="form-card">

      <h1 class="form-title">Créer un compte client</h1>
      <p class="form-subtitle">Tous les champs marqués <span style="color:#dc2626;">*</span> sont obligatoires.</p>

      <form method="POST" action="{{ route('client.inscription.store') }}">
        @csrf

        {{-- 1. Identité --}}
        <div class="section-label">Identité</div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Prénom <span style="color:#dc2626;">*</span></label>
            <input type="text" name="prenom" class="form-control @error('prenom') is-invalid @enderror"
              value="{{ old('prenom') }}" placeholder="Kouamé" required>
            @error('prenom')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-6">
            <label class="form-label">Nom <span style="color:#dc2626;">*</span></label>
            <input type="text" name="nom" class="form-control @error('nom') is-invalid @enderror"
              value="{{ old('nom') }}" placeholder="Jean" required>
            @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
        </div>

        <div class="row g-2 mb-1">
          <div class="col-6">
            <label class="form-label">Date de naissance <span style="color:#dc2626;">*</span></label>
            <input type="date" name="date_naissance" class="form-control @error('date_naissance') is-invalid @enderror"
              value="{{ old('date_naissance') }}" required>
            @error('date_naissance')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-6">
            <label class="form-label">Sexe <span style="color:#dc2626;">*</span></label>
            <select name="sexe" class="form-select @error('sexe') is-invalid @enderror" required>
              <option value="">— Choisir —</option>
              <option value="homme" {{ old('sexe') === 'homme' ? 'selected' : '' }}>Homme</option>
              <option value="femme" {{ old('sexe') === 'femme' ? 'selected' : '' }}>Femme</option>
            </select>
            @error('sexe')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
        </div>

        {{-- 2. Contact --}}
        <div class="section-label">Contact</div>

        <div class="row g-2 mb-3">
          <div class="col-12 col-sm-6">
            <label class="form-label">Adresse e-mail <span style="color:#dc2626;">*</span></label>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
              value="{{ old('email') }}" placeholder="mon@email.com" required autocomplete="username">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-12 col-sm-6">
            <label class="form-label">Téléphone <span style="color:#dc2626;">*</span></label>
            <input type="tel" name="telephone" class="form-control @error('telephone') is-invalid @enderror"
              value="{{ old('telephone') }}" placeholder="+225 07 00 00 00" required>
            @error('telephone')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
        </div>

        {{-- 3. Adresse + Google Maps --}}
        <div class="section-label">Adresse &amp; localisation</div>

        <div class="mb-1">
          <label class="form-label">
            <i class="ti ti-map-pin me-1" style="color:#16a34a;" aria-hidden="true"></i>Adresse
          </label>
          <input type="text" name="adresse" id="adresse"
            class="form-control @error('adresse') is-invalid @enderror"
            value="{{ old('adresse') }}"
            placeholder="Commencez à taper votre adresse…"
            autocomplete="off">
          <input type="hidden" name="latitude"  id="latitude"  value="{{ old('latitude') }}">
          <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
          @error('adresse')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          <div class="map-hint">
            <i class="ti ti-info-circle" aria-hidden="true"></i>
            Sélectionnez une suggestion pour placer votre position sur la carte.
          </div>
        </div>

        <div class="map-zone mb-1">
          <x-google-maps
            id="inscriptionMap"
            height="220px"
            :showSearch="true"
            inputId="adresse"
            latInputId="latitude"
            lngInputId="longitude"
          />
        </div>

        {{-- 4. Sécurité --}}
        <div class="section-label">Mot de passe</div>

        <div class="row g-2 mb-4">
          <div class="col-12 col-sm-6">
            <label class="form-label">Mot de passe <span style="color:#dc2626;">*</span></label>
            <div class="input-wrap">
              <input type="password" name="password" id="pwd"
                class="form-control @error('password') is-invalid @enderror"
                placeholder="••••••••" required autocomplete="new-password">
              <i class="ti ti-eye eye" onclick="togglePwd('pwd',this)" aria-hidden="true"></i>
            </div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          </div>
          <div class="col-12 col-sm-6">
            <label class="form-label">Confirmer <span style="color:#dc2626;">*</span></label>
            <div class="input-wrap">
              <input type="password" name="password_confirmation" id="pwd2"
                class="form-control"
                placeholder="••••••••" required autocomplete="new-password">
              <i class="ti ti-eye eye" onclick="togglePwd('pwd2',this)" aria-hidden="true"></i>
            </div>
          </div>
        </div>

        <button type="submit" class="btn-submit">
          <i class="ti ti-user-plus" aria-hidden="true"></i> Créer mon compte
        </button>

      </form>

      <hr style="margin:1.5rem 0;border-color:#f3f4f6;">

      <p class="text-center mb-1" style="font-size:.875rem;color:#6b7280;">
        Déjà inscrit ?
        <a href="{{ route('client.connexion') }}" style="color:#16a34a;font-weight:600;text-decoration:none;">Se connecter</a>
      </p>
      <p class="text-center mb-0" style="font-size:.875rem;color:#6b7280;">
        Vous êtes pharmacien ?
        <a href="{{ route('pharmacie.register') }}" style="color:#16a34a;font-weight:600;text-decoration:none;">Inscrire votre pharmacie</a>
      </p>

    </div>
  </div>

</div>

  @include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd(id, icon) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('ti-eye');
  icon.classList.toggle('ti-eye-off');
}
</script>
</body>
</html>
