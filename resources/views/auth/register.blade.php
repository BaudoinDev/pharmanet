<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Inscription</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    html, body { height: 100%; margin: 0; font-family: system-ui, -apple-system, sans-serif; }

    .register-wrap { display: flex; min-height: 100vh; }

    /* ── Panneau gauche ── */
    .panel-left {
      width: 44%;
      background: linear-gradient(160deg, #14532d 0%, #166534 40%, #15803d 100%);
      display: flex; flex-direction: column; align-items: center;
      justify-content: space-between;
      padding: 2.5rem 2rem;
      position: sticky; top: 0; height: 100vh;
      overflow: hidden;
    }

    .panel-brand {
      display: flex; align-items: center; gap: .65rem;
      align-self: flex-start; position: relative; z-index: 2;
    }
    .panel-brand .brand-name { font-size: 1.3rem; font-weight: 800; color: #fff; }
    .panel-brand .brand-name span { color: #86efac; }

    .panel-illustration {
      flex: 1; display: flex; align-items: center; justify-content: center;
      width: 100%; position: relative; z-index: 2;
    }

    .panel-tagline { text-align: center; position: relative; z-index: 2; padding: 0 .5rem; }
    .panel-tagline h2 { color: #fff; font-size: 1.35rem; font-weight: 700; line-height: 1.3; margin-bottom: .4rem; }
    .panel-tagline p  { color: rgba(255,255,255,.6); font-size: .85rem; margin: 0; }

    /* Orb decorations */
    .panel-left::before {
      content: ''; position: absolute;
      width: 350px; height: 350px; border-radius: 50%;
      background: rgba(134,239,172,.06);
      top: -100px; left: -100px;
    }
    .panel-left::after {
      content: ''; position: absolute;
      width: 250px; height: 250px; border-radius: 50%;
      background: rgba(134,239,172,.05);
      bottom: -60px; right: -60px;
    }

    /* ── Panneau droit ── */
    .panel-right {
      width: 56%; background: #f5f6fa;
      display: flex; align-items: flex-start; justify-content: center;
      padding: 2.5rem 2rem; overflow-y: auto;
    }

    .form-card {
      background: #fff; border-radius: 1.25rem;
      padding: 2.25rem 2rem; width: 100%; max-width: 500px;
      box-shadow: 0 4px 24px rgba(0,0,0,.07);
      margin: auto 0;
    }
    .form-card h3 { font-size: 1.4rem; font-weight: 700; color: #111; margin-bottom: .25rem; }
    .form-card .subtitle { font-size: .85rem; color: #6c757d; margin-bottom: 1.6rem; }

    .form-label { font-size: .82rem; font-weight: 600; color: #374151; margin-bottom: .3rem; }
    .form-control, .form-select {
      border: 1.5px solid #e5e7eb; border-radius: .65rem;
      padding: .58rem .85rem; font-size: .875rem;
      transition: border-color .2s, box-shadow .2s; color: #111;
    }
    .form-control:focus, .form-select:focus {
      border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.15); outline: none;
    }
    .form-control.is-invalid, .form-select.is-invalid { border-color: #ef4444; }

    .input-icon-wrap { position: relative; }
    .input-icon-wrap i {
      position: absolute; right: .85rem; top: 50%;
      transform: translateY(-50%); color: #9ca3af; font-size: 1rem; pointer-events: none;
    }
    .input-icon-wrap .toggle-pwd { pointer-events: all; cursor: pointer; }

    .section-label {
      font-size: .7rem; font-weight: 700; text-transform: uppercase;
      letter-spacing: .07em; color: #9ca3af;
      margin-bottom: .65rem; margin-top: 1.1rem;
      display: flex; align-items: center; gap: .5rem;
    }
    .section-label::after { content: ''; flex: 1; height: 1px; background: #f0f0f0; }

    .btn-register {
      background: linear-gradient(135deg, #22c55e, #16a34a);
      color: #fff; border: none; border-radius: .65rem;
      padding: .75rem; font-size: .95rem; font-weight: 600;
      width: 100%; cursor: pointer; transition: opacity .2s, transform .1s;
    }
    .btn-register:hover  { opacity: .9; }
    .btn-register:active { transform: scale(.99); }

    .login-link { font-size: .82rem; color: #16a34a; text-decoration: none; font-weight: 600; }
    .login-link:hover { text-decoration: underline; }

    .error-text { font-size: .78rem; color: #ef4444; margin-top: .2rem; }
    .alert-error {
      background: #fef2f2; border: 1px solid #fecaca;
      border-radius: .65rem; padding: .65rem 1rem;
      font-size: .85rem; color: #dc2626; margin-bottom: 1.1rem;
      display: flex; align-items: center; gap: .5rem;
    }
    .divider { height: 1px; background: #f0f0f0; margin: 1.25rem 0; }

    @media (max-width: 768px) {
      .panel-left  { display: none; }
      .panel-right { width: 100%; }
    }
  </style>
  @include('components.ui-assets')
</head>
<body class="pn-auth">

<div class="register-wrap">

  <!-- ══ PANNEAU GAUCHE ══════════════════════════════════════════════ -->
  <div class="panel-left">

    <!-- Logo -->
    <div class="panel-brand">
      @include('components.brand')
    </div>

    <!-- Illustration -->
    <div class="panel-illustration">
      <div class="pn-auth-art">@include('components.pharmacy-illustration')</div>

    </div>

    <!-- Tagline -->
    <div class="panel-tagline">
      <h2>Rejoignez le réseau PharmaNet</h2>
      <p>Accédez à vos médicaments, suivez vos commandes<br>et gérez votre santé en quelques clics.</p>
    </div>

  </div>

  <!-- ══ PANNEAU DROIT ══════════════════════════════════════════════ -->
  <div class="panel-right">
    <div class="form-card">

      <h3>Créer un compte</h3>
      <p class="subtitle">Inscription client — tous les champs marqués * sont obligatoires.</p>

      @if ($errors->any())
        <div class="alert-error">
          <i class="ti ti-alert-circle" aria-hidden="true"></i> {{ $errors->first() }}
        </div>
      @endif

      <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- ─ Identité ─ -->
        <div class="section-label">Identité</div>
        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label">Prénom *</label>
            <input type="text" name="prenom" value="{{ old('prenom') }}"
              class="form-control @error('prenom') is-invalid @enderror"
              placeholder="Mohamed" required>
            @error('prenom')<div class="error-text">{{ $message }}</div>@enderror
          </div>
          <div class="col-6">
            <label class="form-label">Nom *</label>
            <input type="text" name="nom" value="{{ old('nom') }}"
              class="form-control @error('nom') is-invalid @enderror"
              placeholder="Benali" required>
            @error('nom')<div class="error-text">{{ $message }}</div>@enderror
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label">Date de naissance *</label>
            <div class="input-icon-wrap">
              <input type="date" name="date_naissance" value="{{ old('date_naissance') }}"
                class="form-control @error('date_naissance') is-invalid @enderror" required>
              <i class="ti ti-calendar" aria-hidden="true"></i>
            </div>
            @error('date_naissance')<div class="error-text">{{ $message }}</div>@enderror
          </div>
          <div class="col-6">
            <label class="form-label">Sexe *</label>
            <select name="sexe" class="form-select @error('sexe') is-invalid @enderror" required>
              <option value="" disabled {{ old('sexe') ? '' : 'selected' }}>Choisir…</option>
              <option value="homme" {{ old('sexe') === 'homme' ? 'selected' : '' }}>Homme</option>
              <option value="femme" {{ old('sexe') === 'femme' ? 'selected' : '' }}>Femme</option>
            </select>
            @error('sexe')<div class="error-text">{{ $message }}</div>@enderror
          </div>
        </div>

        <!-- ─ Contact ─ -->
        <div class="section-label">Contact</div>
        <div class="mb-2">
          <label class="form-label">Adresse e-mail *</label>
          <div class="input-icon-wrap">
            <input type="email" name="email" value="{{ old('email') }}"
              class="form-control @error('email') is-invalid @enderror"
              placeholder="exemple@email.com" required autocomplete="username">
            <i class="ti ti-mail" aria-hidden="true"></i>
          </div>
          @error('email')<div class="error-text">{{ $message }}</div>@enderror
        </div>

        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label">Téléphone *</label>
            <div class="input-icon-wrap">
              <input type="tel" name="telephone" value="{{ old('telephone') }}"
                class="form-control @error('telephone') is-invalid @enderror"
                placeholder="06 XX XX XX XX" required>
              <i class="ti ti-phone" aria-hidden="true"></i>
            </div>
            @error('telephone')<div class="error-text">{{ $message }}</div>@enderror
          </div>
          <div class="col-6">
            <label class="form-label">Adresse</label>
            <div class="input-icon-wrap">
              <input type="text" name="adresse" value="{{ old('adresse') }}"
                class="form-control @error('adresse') is-invalid @enderror"
                placeholder="Rue, Ville">
              <i class="ti ti-map-pin" aria-hidden="true"></i>
            </div>
            @error('adresse')<div class="error-text">{{ $message }}</div>@enderror
          </div>
        </div>

        <!-- ─ Sécurité ─ -->
        <div class="section-label">Sécurité</div>
        <div class="mb-2">
          <label class="form-label">Mot de passe *</label>
          <div class="input-icon-wrap">
            <input type="password" name="password" id="password"
              class="form-control @error('password') is-invalid @enderror"
              placeholder="Minimum 8 caractères" required autocomplete="new-password">
            <i class="ti ti-eye toggle-pwd" onclick="togglePwd('password', this)" aria-hidden="true"></i>
          </div>
          @error('password')<div class="error-text">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
          <label class="form-label">Confirmer le mot de passe *</label>
          <div class="input-icon-wrap">
            <input type="password" name="password_confirmation" id="password_confirmation"
              class="form-control" placeholder="Répétez le mot de passe"
              required autocomplete="new-password">
            <i class="ti ti-eye toggle-pwd" onclick="togglePwd('password_confirmation', this)" aria-hidden="true"></i>
          </div>
        </div>

        <button type="submit" class="btn-register">
          <i class="ti ti-user-plus me-1" aria-hidden="true"></i> Créer mon compte
        </button>

        <div class="divider"></div>

        <p class="text-center mb-0" style="font-size:.85rem;color:#6c757d;">
          Déjà inscrit ?
          <a href="{{ route('login') }}" class="login-link">Se connecter</a>
        </p>

      </form>
    </div>
  </div>

</div>

  @include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  function togglePwd(id, icon) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
      input.type = 'text';
      icon.classList.replace('ti-eye', 'ti-eye-off');
    } else {
      input.type = 'password';
      icon.classList.replace('ti-eye-off', 'ti-eye');
    }
  }
</script>
</body>
</html>
