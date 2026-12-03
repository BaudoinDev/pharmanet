<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Connexion Client</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
      height: 100%; margin: 0;
      font-family: system-ui, -apple-system, sans-serif;
      background: #eef2f7;
      display: flex; align-items: center; justify-content: center;
      min-height: 100vh;
    }

    .login-wrap {
      display: flex;
      width: 92%; max-width: 920px;
      min-height: 540px;
      border-radius: 1.5rem;
      overflow: hidden;
      box-shadow: 0 24px 64px rgba(0,0,0,.14);
    }

    /* ── Panneau gauche ── */
    .panel-left {
      width: 46%;
      background: linear-gradient(150deg, #14532d 0%, #166534 45%, #15803d 100%);
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      padding: 2.5rem 2rem; position: relative; overflow: hidden;
    }
    .panel-left::before {
      content:''; position:absolute; width:300px; height:300px; border-radius:50%;
      background:rgba(134,239,172,.08); top:-70px; left:-70px;
    }
    .panel-left::after {
      content:''; position:absolute; width:210px; height:210px; border-radius:50%;
      background:rgba(134,239,172,.07); bottom:-45px; right:-45px;
    }
    .panel-left .illus-wrap {
      position:relative; z-index:2; width:100%;
      display:flex; flex-direction:column; align-items:center; gap:1.5rem;
    }
    .panel-left img.illus {
      width:85%; border-radius:1rem;
      box-shadow:0 10px 36px rgba(0,0,0,.3);
    }
    .panel-left .tagline { text-align:center; }
    .panel-left .tagline h2 { color:#fff; font-size:1.15rem; font-weight:700; margin-bottom:.3rem; }
    .panel-left .tagline p  { color:rgba(255,255,255,.6); font-size:.82rem; margin:0; }

    /* ── Panneau droit ── */
    .panel-right {
      width: 54%; background: #fff;
      display: flex; align-items: center; justify-content: center;
      padding: 3rem 2.5rem;
    }
    .form-inner { width: 100%; max-width: 360px; }

    .form-logo {
      display: flex; align-items: center; justify-content: center;
      margin-bottom: 1.75rem;
    }

    .form-inner h3 { font-size: 1.7rem; font-weight: 800; color: #111; margin-bottom: .25rem; }
    .form-inner .subtitle { font-size: .875rem; color: #9ca3af; margin-bottom: 1.6rem; }

    .form-label { font-size: .82rem; font-weight: 600; color: #374151; margin-bottom: .3rem; }
    .form-control {
      border: 1.5px solid #e5e7eb; border-radius: .65rem;
      padding: .65rem .9rem; font-size: .9rem;
      transition: border-color .2s, box-shadow .2s; color: #111; background: #fafafa;
    }
    .form-control:focus {
      border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.15);
      outline: none; background: #fff;
    }
    .form-control.is-invalid { border-color: #ef4444; }

    .input-icon-wrap { position: relative; }
    .input-icon-wrap i {
      position: absolute; right: .85rem; top: 50%;
      transform: translateY(-50%); color: #9ca3af; font-size: 1.05rem; cursor: pointer;
    }

    .check-label { font-size: .83rem; color: #6c757d; cursor: pointer; user-select: none; }
    .form-check-input:checked { background-color: #16a34a; border-color: #16a34a; }
    .forgot-link { font-size: .83rem; color: #16a34a; text-decoration: none; font-weight: 600; }
    .forgot-link:hover { text-decoration: underline; }

    .btn-login {
      background: #16a34a; color: #fff; border: none; border-radius: .65rem;
      padding: .8rem; font-size: .95rem; font-weight: 700;
      width: 100%; cursor: pointer; transition: background .15s;
      display: flex; align-items: center; justify-content: center; gap: .4rem;
    }
    .btn-login:hover { background: #15803d; }

    .alert-error {
      background: #fef2f2; border: 1px solid #fecaca; border-radius: .65rem;
      padding: .7rem 1rem; font-size: .85rem; color: #dc2626;
      margin-bottom: 1rem; display: flex; align-items: center; gap: .5rem;
    }
    .error-text { font-size: .78rem; color: #ef4444; margin-top: .2rem; }
    .divider { height: 1px; background: #f3f4f6; margin: 1.5rem 0; }

    .client-badge {
      display: inline-flex; align-items: center; gap: .35rem;
      background: #f0fdf4; border: 1px solid #bbf7d0;
      border-radius: 2rem; padding: .2rem .75rem;
      font-size: .75rem; font-weight: 600; color: #16a34a;
      margin-bottom: 1rem;
    }

    @media (max-width: 768px) {
      body { align-items: flex-start; }
      .login-wrap { flex-direction: column; width: 100%; min-height: 100vh; border-radius: 0; }
      .panel-left { width: 100%; padding: 2rem; }
      .panel-left img.illus { width: 65%; }
      .panel-right { width: 100%; }
    }
  </style>
  @include('components.ui-assets')
</head>
<body>

<div class="login-wrap">

  <!-- Panneau gauche -->
  <div class="panel-left">
    <div class="illus-wrap">
      <img src="{{ asset('logo.png') }}" alt="PharmaNet"
           style="height:36px;filter:brightness(0) invert(1);mix-blend-mode:normal;">
      <img src="{{ asset('8274966_3850595.jpg') }}" alt="Pharmacie" class="illus">
      <div class="tagline">
        <h2>Votre espace santé connecté</h2>
        <p>Commandez, suivez vos ordonnances et trouvez<br>les pharmacies proches de vous.</p>
      </div>
    </div>
  </div>

  <!-- Panneau droit -->
  <div class="panel-right">
    <div class="form-inner">

      <div class="form-logo">
        <img src="{{ asset('logo.png') }}" alt="PharmaNet" style="height:40px;">
      </div>

      <div class="text-center mb-1">
        <span class="client-badge">
          <i class="ti ti-user" aria-hidden="true"></i> Espace Client
        </span>
      </div>

      <h3>Connexion</h3>
      <p class="subtitle">Bienvenue. Connectez-vous à votre compte patient.</p>

      <form method="POST" action="{{ route('client.connexion.store') }}">
        @csrf

        <div class="mb-3">
          <label for="email" class="form-label">Email <span style="color:#ef4444;">*</span></label>
          <div class="input-icon-wrap">
            <input id="email" type="email" name="email" value="{{ old('email') }}"
              class="form-control @error('email') is-invalid @enderror"
              placeholder="mon@email.com" required autofocus autocomplete="username">
            <i class="ti ti-mail" aria-hidden="true"></i>
          </div>
          @error('email')<div class="error-text">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
          <label for="password" class="form-label">Mot de passe <span style="color:#ef4444;">*</span></label>
          <div class="input-icon-wrap">
            <input id="password" type="password" name="password"
              class="form-control @error('password') is-invalid @enderror"
              placeholder="••••••••" required autocomplete="current-password">
            <i class="ti ti-eye" id="togglePwd" onclick="togglePassword()" aria-hidden="true"></i>
          </div>
          @error('password')<div class="error-text">{{ $message }}</div>@enderror
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember_me">
            <label class="check-label" for="remember_me">Se souvenir de moi</label>
          </div>
          @if(Route::has('password.request'))
          <a href="{{ route('password.request') }}" class="forgot-link">Mot de passe oublié ?</a>
          @endif
        </div>

        <button type="submit" class="btn-login">
          <i class="ti ti-login" aria-hidden="true"></i> Se connecter
        </button>

      </form>

      <div class="divider"></div>

      <p class="text-center mb-2" style="font-size:.875rem;color:#9ca3af;">
        Pas encore de compte ?
        <a href="{{ route('client.inscription') }}" class="forgot-link">Créer un compte</a>
      </p>
      <p class="text-center mb-0" style="font-size:.875rem;color:#9ca3af;">
        Vous êtes pharmacien ?
        <a href="{{ route('login') }}" class="forgot-link">Accès pharmacie / admin</a>
      </p>

    </div>
  </div>

</div>

  @include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassword() {
  const pwd = document.getElementById('password');
  const ico = document.getElementById('togglePwd');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
  ico.classList.toggle('ti-eye');
  ico.classList.toggle('ti-eye-off');
}
</script>
</body>
</html>
