<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>PharmaNet — Votre santé, notre priorité</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    html, body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #fff; color: #0f172a; }

    /* ══ NAVBAR ══════════════════════════════════════════════════════ */
    .navbar {
      position: sticky; top: 0; z-index: 100;
      background: rgba(255,255,255,.92);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid #f1f5f9;
      padding: .9rem 2rem;
      display: flex; align-items: center; justify-content: space-between;
    }
    .nav-logo {
      display: flex; align-items: center; gap: .5rem;
      text-decoration: none; font-weight: 800; font-size: 1.15rem; color: #0f172a;
    }
    .nav-logo .logo-icon {
      width: 36px; height: 36px; background: #16a34a;
      border-radius: .55rem; display: flex; align-items: center; justify-content: center;
    }
    .nav-logo .logo-icon i { color: #fff; font-size: 1.1rem; }
    .nav-logo span { color: #16a34a; }

    .nav-right { display: flex; align-items: center; gap: .75rem; }
    .nav-link-plain {
      font-size: .875rem; font-weight: 500; color: #475569;
      text-decoration: none; padding: .4rem .6rem; border-radius: .5rem;
      transition: color .15s, background .15s;
    }
    .nav-link-plain:hover { color: #0f172a; background: #f1f5f9; }
    .nav-cart {
      width: 36px; height: 36px; border-radius: .5rem;
      border: 1.5px solid #e2e8f0; background: #fff;
      display: flex; align-items: center; justify-content: center;
      color: #475569; cursor: pointer; transition: border-color .15s;
    }
    .nav-cart:hover { border-color: #94a3b8; color: #0f172a; }
    .btn-nav-login {
      font-size: .875rem; font-weight: 600; color: #0f172a;
      text-decoration: none; padding: .45rem 1rem;
      border: 1.5px solid #e2e8f0; border-radius: .6rem;
      transition: border-color .15s;
    }
    .btn-nav-login:hover { border-color: #94a3b8; }
    .btn-nav-register {
      font-size: .875rem; font-weight: 600; color: #fff;
      background: #16a34a; text-decoration: none;
      padding: .45rem 1.1rem; border-radius: .6rem;
      transition: background .15s;
    }
    .btn-nav-register:hover { background: #15803d; }
    .nav-user {
      display: flex; align-items: center; gap: .55rem;
      font-size: .875rem; font-weight: 600; color: #0f172a;
    }
    .nav-avatar {
      width: 34px; height: 34px; border-radius: 50%;
      background: linear-gradient(135deg, #16a34a, #15803d);
      color: #fff; font-size: .78rem; font-weight: 700;
      display: flex; align-items: center; justify-content: center;
    }

    /* ══ HERO ════════════════════════════════════════════════════════ */
    .hero {
      position: relative; overflow: hidden;
      background: linear-gradient(165deg, #eef4ff 0%, #f0f7ff 50%, #e8f4fd 100%);
      padding: 5rem 1.5rem 3.5rem;
      text-align: center;
      min-height: 560px;
      display: flex; flex-direction: column; align-items: center; justify-content: center;
    }

    /* Floating background shapes */
    .shape { position: absolute; pointer-events: none; }

    /* Hexagons */
    .hex {
      clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);
    }
    .s1 { width:80px; height:80px; top:8%; left:4%; background:linear-gradient(135deg,rgba(186,230,253,.55),rgba(147,197,253,.3)); transform:rotate(15deg); }
    .s2 { width:55px; height:55px; top:18%; left:12%; background:linear-gradient(135deg,rgba(147,197,253,.4),rgba(186,230,253,.2)); transform:rotate(-20deg); }
    .s3 { width:100px; height:100px; top:5%; right:6%; background:linear-gradient(135deg,rgba(186,230,253,.5),rgba(147,197,253,.25)); transform:rotate(10deg); }
    .s4 { width:60px; height:60px; top:30%; right:14%; background:linear-gradient(135deg,rgba(147,197,253,.35),rgba(186,230,253,.2)); transform:rotate(-15deg); }
    .s5 { width:70px; height:70px; bottom:18%; left:7%; background:linear-gradient(135deg,rgba(186,230,253,.45),rgba(147,197,253,.25)); transform:rotate(25deg); }
    .s6 { width:90px; height:90px; bottom:12%; right:5%; background:linear-gradient(135deg,rgba(147,197,253,.5),rgba(186,230,253,.3)); transform:rotate(-10deg); }

    /* Rings */
    .ring {
      border-radius: 50%;
      border: 8px solid rgba(147,197,253,.35);
      background: transparent;
    }
    .r1 { width:65px; height:65px; top:12%; left:22%; }
    .r2 { width:45px; height:45px; bottom:20%; right:22%; border-width:6px; }

    /* Pill shapes */
    .pill-shape { border-radius:50px; }
    .p1 { width:110px; height:42px; top:40%; left:2%; background:linear-gradient(90deg,rgba(186,230,253,.4),rgba(147,197,253,.2)); transform:rotate(-30deg); }
    .p2 { width:75px; height:30px; top:55%; right:3%; background:linear-gradient(90deg,rgba(147,197,253,.35),rgba(186,230,253,.15)); transform:rotate(20deg); }

    /* Plus shapes */
    .plus {
      display:grid; grid-template-columns:1fr 1fr 1fr; grid-template-rows:1fr 1fr 1fr;
    }
    .plus::before, .plus::after { content:''; background:rgba(147,197,253,.3); border-radius:2px; }
    .pl1 { width:36px; height:36px; top:25%; left:30%; opacity:.7; }
    .pl2 { width:28px; height:28px; bottom:30%; right:28%; opacity:.6; }

    /* ── Hero content ── */
    .hero-content { position: relative; z-index: 2; max-width: 640px; }

    .hero-badge {
      display: inline-flex; align-items: center; gap: .4rem;
      background: rgba(255,255,255,.8); border: 1px solid rgba(147,197,253,.5);
      border-radius: 2rem; padding: .3rem 1rem;
      font-size: .8rem; font-weight: 600; color: #16a34a;
      margin-bottom: 1.5rem; backdrop-filter: blur(4px);
    }
    .hero-badge i { font-size: .9rem; }

    .hero-title {
      font-size: clamp(2.2rem, 5vw, 3.2rem);
      font-weight: 900; line-height: 1.1; color: #0f172a; margin-bottom: .5rem;
    }
    .hero-title .accent { color: #16a34a; }

    .hero-sub {
      font-size: .975rem; color: #64748b; line-height: 1.7;
      margin-bottom: 2.25rem; max-width: 480px; margin-left: auto; margin-right: auto;
    }

    /* ── Search bar ── */
    .search-bar {
      background: #fff; border-radius: 1rem;
      box-shadow: 0 8px 40px rgba(37,99,235,.12), 0 2px 8px rgba(0,0,0,.06);
      display: flex; align-items: center;
      padding: .4rem .4rem .4rem .9rem;
      max-width: 620px; margin: 0 auto;
      gap: .5rem;
    }
    .search-input-wrap {
      flex: 1; display: flex; align-items: center; gap: .5rem; min-width: 0;
    }
    .search-input-wrap i { color: #94a3b8; font-size: 1.1rem; flex-shrink: 0; }
    .search-input-wrap input {
      border: none; outline: none; font-size: .9rem; color: #0f172a;
      background: transparent; width: 100%; min-width: 0;
    }
    .search-input-wrap input::placeholder { color: #94a3b8; }

    .search-divider { width: 1px; height: 28px; background: #e2e8f0; flex-shrink: 0; }

    .location-btn {
      display: flex; align-items: center; gap: .4rem;
      font-size: .85rem; font-weight: 500; color: #16a34a;
      background: none; border: none; cursor: pointer; white-space: nowrap;
      padding: .3rem .6rem; border-radius: .5rem; transition: background .15s;
    }
    .location-btn:hover { background: #f0fdf4; }
    .location-btn i { font-size: 1rem; }

    .btn-search {
      background: #16a34a; color: #fff; border: none;
      border-radius: .75rem; padding: .65rem 1.4rem;
      font-size: .9rem; font-weight: 700; cursor: pointer;
      transition: background .15s; white-space: nowrap; flex-shrink: 0;
    }
    .btn-search:hover { background: #15803d; }

    /* ── Features strip ── */
    .features-strip {
      display: flex; justify-content: center; gap: 3rem;
      margin-top: 3rem; flex-wrap: wrap;
    }
    .feature-item { display: flex; flex-direction: column; align-items: center; gap: .5rem; }
    .feature-icon {
      width: 44px; height: 44px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem;
    }
    .feature-icon.blue  { background: #dcfce7; color: #16a34a; }
    .feature-icon.green { background: #dcfce7; color: #16a34a; }
    .feature-item strong { font-size: .85rem; font-weight: 700; color: #0f172a; }
    .feature-item p { font-size: .75rem; color: #64748b; text-align: center; max-width: 140px; margin: 0; line-height: 1.5; }

    /* ══ RESULTS ══════════════════════════════════════════════════════ */
    .results-section {
      display: none; padding: 3rem 1.5rem;
      background: #f8fafc; min-height: 300px;
    }
    .results-section.visible { display: block; }
    .results-header { margin-bottom: 1.75rem; }
    .results-header h2 { font-size: 1.4rem; font-weight: 800; color: #0f172a; margin-bottom: .25rem; }
    .results-header p  { font-size: .875rem; color: #64748b; margin: 0; }

    .results-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
      gap: 1.25rem; max-width: 1100px; margin: 0 auto;
    }

    .result-card {
      background: #fff; border-radius: 1rem;
      box-shadow: 0 2px 12px rgba(0,0,0,.07);
      padding: 1.25rem; display: flex; flex-direction: column; gap: .9rem;
      transition: box-shadow .2s, transform .2s;
    }
    .result-card:hover { box-shadow: 0 6px 24px rgba(0,0,0,.1); transform: translateY(-2px); }

    .card-med { display: flex; align-items: flex-start; justify-content: space-between; gap: .5rem; }
    .card-med-name { font-size: 1rem; font-weight: 800; color: #0f172a; margin: 0; }
    .card-med-cat  { font-size: .775rem; color: #94a3b8; margin: .1rem 0 0; }

    .badge-prescription {
      display: inline-flex; align-items: center; gap: .3rem;
      background: #fef2f2; border: 1px solid #fecaca;
      border-radius: 2rem; padding: .2rem .65rem;
      font-size: .72rem; font-weight: 600; color: #dc2626; white-space: nowrap; flex-shrink: 0;
    }
    .badge-distance {
      display: inline-flex; align-items: center; gap: .3rem;
      background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 2rem;
      padding: .2rem .65rem; font-size: .72rem; font-weight: 600; color: #16a34a; white-space: nowrap;
    }
    .badge-garde {
      display: inline-flex; align-items: center; gap: .3rem;
      background: #16a34a; border-radius: 2rem;
      padding: .2rem .65rem; font-size: .72rem; font-weight: 600; color: #fff;
    }
    .badge-stock-ok {
      display: inline-flex; align-items: center; gap: .3rem;
      background: #f0fdf4; border: 1px solid #bbf7d0;
      border-radius: 2rem; padding: .2rem .65rem;
      font-size: .72rem; font-weight: 600; color: #16a34a;
    }
    .badge-stock-low {
      display: inline-flex; align-items: center; gap: .3rem;
      background: #fffbeb; border: 1px solid #fde68a;
      border-radius: 2rem; padding: .2rem .65rem;
      font-size: .72rem; font-weight: 600; color: #d97706;
    }
    .badge-rupture {
      display: inline-flex; align-items: center; gap: .3rem;
      background: #fef2f2; border: 1px solid #fecaca;
      border-radius: 2rem; padding: .2rem .65rem;
      font-size: .72rem; font-weight: 600; color: #dc2626;
    }

    .card-pharmacy {
      display: flex; align-items: center; justify-content: space-between; gap: .5rem;
    }
    .pharmacy-info { display: flex; align-items: center; gap: .5rem; }
    .pharmacy-logo {
      width: 36px; height: 36px; border-radius: .5rem;
      background: #f1f5f9; display: flex; align-items: center; justify-content: center;
      overflow: hidden; flex-shrink: 0;
    }
    .pharmacy-logo img { width: 100%; height: 100%; object-fit: cover; }
    .pharmacy-logo i { color: #94a3b8; font-size: 1rem; }
    .pharmacy-name { font-size: .875rem; font-weight: 700; color: #0f172a; }
    .pharmacy-addr { font-size: .75rem; color: #64748b; display: flex; align-items: center; gap: .2rem; }

    .card-meta { display: flex; align-items: center; gap: .4rem; font-size: .75rem; color: #64748b; }
    .card-meta i { font-size: .85rem; color: #94a3b8; }

    .card-footer-row { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
    .card-price { font-size: 1.15rem; font-weight: 800; color: #0f172a; }
    .card-price span { font-size: .75rem; font-weight: 500; color: #64748b; }

    .card-actions { display: flex; gap: .5rem; }
    .btn-itineraire {
      display: flex; align-items: center; gap: .35rem;
      border: 1.5px solid #e2e8f0; border-radius: .65rem;
      background: #fff; color: #475569;
      font-size: .8rem; font-weight: 600; padding: .4rem .8rem;
      cursor: pointer; transition: border-color .15s; text-decoration: none;
    }
    .btn-itineraire:hover { border-color: #94a3b8; color: #0f172a; }
    .btn-ajouter {
      display: flex; align-items: center; gap: .35rem;
      background: #16a34a; color: #fff; border: none;
      border-radius: .65rem; font-size: .8rem; font-weight: 600;
      padding: .4rem .9rem; cursor: pointer; transition: background .15s;
    }
    .btn-ajouter:hover { background: #15803d; }
    .btn-ajouter:disabled { background: #94a3b8; cursor: not-allowed; }

    .no-results {
      text-align: center; padding: 3rem 1rem;
      color: #64748b; font-size: .95rem;
    }
    .no-results i { font-size: 2.5rem; color: #cbd5e1; display: block; margin-bottom: .75rem; }

    /* ══ STATS ════════════════════════════════════════════════════════ */
    .stats-section {
      background: #fff; padding: 3rem 1.5rem;
      border-top: 1px solid #f1f5f9;
    }
    .stats-inner {
      max-width: 800px; margin: 0 auto;
      display: flex; justify-content: center; gap: 4rem; flex-wrap: wrap;
    }
    .stat-item { text-align: center; }
    .stat-num  { font-size: 2rem; font-weight: 900; color: #0f172a; line-height: 1; }
    .stat-num .unit { font-size: 1.1rem; color: #16a34a; }
    .stat-label { font-size: .8rem; color: #64748b; margin-top: .35rem; }

    /* ══ FOOTER ══════════════════════════════════════════════════════ */
    .site-footer {
      background: #0f172a; color: rgba(255,255,255,.5);
      text-align: center; padding: 1.5rem;
      font-size: .8rem;
    }
    .site-footer a { color: rgba(255,255,255,.7); text-decoration: none; }
    .site-footer a:hover { color: #fff; }

    /* ══ CART ════════════════════════════════════════════════════════ */
    .nav-cart {
      position: relative; cursor: pointer; background: none; border: none; padding: 0;
    }
    .cart-badge {
      position: absolute; top: -6px; right: -6px;
      background: #16a34a; color: #fff;
      font-size: .65rem; font-weight: 700;
      width: 18px; height: 18px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      border: 2px solid #fff;
    }

    /* Cart drawer */
    .cart-overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,.35);
      z-index: 200; display: none; backdrop-filter: blur(2px);
    }
    .cart-overlay.open { display: block; }
    .cart-drawer {
      position: fixed; top: 0; right: -420px; width: 420px; max-width: 100vw;
      height: 100vh; background: #fff;
      box-shadow: -4px 0 24px rgba(0,0,0,.12);
      z-index: 201; display: flex; flex-direction: column;
      transition: right .28s cubic-bezier(.4,0,.2,1);
    }
    .cart-drawer.open { right: 0; }
    .cart-header {
      padding: 1.25rem 1.25rem 1rem;
      border-bottom: 1px solid #f0f0f0;
      display: flex; align-items: center; justify-content: space-between;
    }
    .cart-header h5 { font-size: 1rem; font-weight: 700; margin: 0; }
    .cart-close {
      width: 32px; height: 32px; border-radius: .5rem;
      border: 1.5px solid #e5e7eb; background: none; cursor: pointer;
      display: flex; align-items: center; justify-content: center; color: #6b7280;
    }
    .cart-close:hover { background: #f3f4f6; }
    .cart-pharmacie {
      padding: .65rem 1.25rem;
      background: #f0fdf4; border-bottom: 1px solid #dcfce7;
      font-size: .8rem; color: #15803d; font-weight: 600;
      display: flex; align-items: center; gap: .4rem;
    }
    .cart-body { flex: 1; overflow-y: auto; padding: .75rem 1.25rem; }
    .cart-item {
      display: flex; align-items: center; gap: .75rem;
      padding: .85rem 0; border-bottom: 1px solid #f3f4f6;
    }
    .cart-item:last-child { border-bottom: none; }
    .cart-item-info { flex: 1; min-width: 0; }
    .cart-item-name { font-size: .875rem; font-weight: 600; color: #111; }
    .cart-item-prix { font-size: .78rem; color: #6b7280; }
    .qty-ctrl {
      display: flex; align-items: center; gap: .4rem; flex-shrink: 0;
    }
    .qty-btn {
      width: 28px; height: 28px; border-radius: .4rem;
      border: 1.5px solid #e5e7eb; background: #fff;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; font-size: .9rem; font-weight: 700; color: #374151;
    }
    .qty-btn:hover { border-color: #16a34a; color: #16a34a; }
    .qty-val { font-size: .875rem; font-weight: 700; min-width: 20px; text-align: center; }
    .cart-item-total { font-size: .875rem; font-weight: 700; min-width: 72px; text-align: right; }
    .cart-remove {
      background: none; border: none; color: #d1d5db; cursor: pointer;
      padding: .25rem; border-radius: .35rem;
    }
    .cart-remove:hover { color: #dc2626; background: #fef2f2; }

    .cart-empty {
      display: flex; flex-direction: column; align-items: center;
      justify-content: center; height: 100%; gap: .75rem;
      color: #9ca3af; padding: 2rem;
    }
    .cart-empty i { font-size: 3rem; color: #d1d5db; }
    .cart-empty p { font-size: .875rem; text-align: center; margin: 0; }

    .cart-footer {
      padding: 1rem 1.25rem;
      border-top: 1px solid #f0f0f0;
    }
    .cart-total-row {
      display: flex; justify-content: space-between;
      font-weight: 700; font-size: 1rem; margin-bottom: 1rem;
    }
    .cart-total-row .total-val { color: #16a34a; font-size: 1.1rem; }
    .btn-reserver {
      display: block; width: 100%;
      background: #16a34a; color: #fff; border: none;
      border-radius: .75rem; padding: .85rem;
      font-size: .95rem; font-weight: 700; cursor: pointer;
      transition: background .15s; text-align: center;
    }
    .btn-reserver:hover { background: #15803d; }
    .btn-reserver-login {
      display: block; width: 100%;
      background: none; color: #16a34a;
      border: 2px solid #16a34a;
      border-radius: .75rem; padding: .7rem;
      font-size: .875rem; font-weight: 700; cursor: pointer;
      transition: all .15s; text-align: center;
      text-decoration: none; margin-top: .5rem;
    }
    .btn-reserver-login:hover { background: #f0fdf4; }
    .cart-legal {
      font-size: .7rem; color: #9ca3af; text-align: center;
      margin-top: .65rem; line-height: 1.4;
    }

    /* ══ RESPONSIVE ══════════════════════════════════════════════════ */
    @media (max-width: 600px) {
      .search-bar { flex-wrap: wrap; padding: .75rem; }
      .location-btn { display: none; }
      .search-divider { display: none; }
      .features-strip { gap: 1.5rem; }
      .results-grid { grid-template-columns: 1fr; }
      .stats-inner { gap: 2rem; }
      .navbar { padding: .75rem 1rem; }
    }
  </style>
  @include('components.ui-assets')
</head>
<body>

{{-- ══ NAVBAR ══════════════════════════════════════════════════════════ --}}
<nav class="navbar">
  <a href="{{ url('/') }}" class="nav-logo">
    <div class="logo-icon"><i class="ti ti-pill" aria-hidden="true"></i></div>
    Pharma<span>Net</span>
  </a>

  <div class="nav-right">
    <a href="#recherche" class="nav-link-plain">Rechercher</a>
    <button class="nav-cart" onclick="toggleCart()" id="cartToggle" aria-controls="cartDrawer" aria-expanded="false" title="Ma réservation en cours" aria-label="Ma réservation en cours">
      <i class="ti ti-shopping-bag" style="font-size:1rem;color:#475569;" aria-hidden="true"></i>
      <span class="cart-badge" id="cartBadge" style="display:none;">0</span>
    </button>

    @auth
      @php $role = Auth::user()->role; @endphp
      <a href="@if($role === 'admin') {{ route('admin.dashboard') }} @elseif($role === 'pharmacie') {{ route('pharmacie.dashboard') }} @else {{ route('client.dashboard') }} @endif"
         class="nav-user text-decoration-none">
        <div class="nav-avatar">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</div>
        {{ Str::limit(Auth::user()->name, 12) }}
      </a>
    @else
      <a href="{{ route('login') }}" class="btn-nav-login">Connexion</a>
      <a href="{{ route('client.inscription') }}" class="btn-nav-register">S'inscrire</a>
    @endauth
  </div>
</nav>

{{-- ══ HERO ═════════════════════════════════════════════════════════════ --}}
<section class="hero" id="recherche">

  {{-- Floating shapes --}}
  <div class="shape hex s1"></div>
  <div class="shape hex s2"></div>
  <div class="shape hex s3"></div>
  <div class="shape hex s4"></div>
  <div class="shape hex s5"></div>
  <div class="shape hex s6"></div>
  <div class="shape ring r1"></div>
  <div class="shape ring r2"></div>
  <div class="shape pill-shape p1"></div>
  <div class="shape pill-shape p2"></div>
  <div class="shape" style="width:14px;height:14px;top:22%;left:28%;background:rgba(147,197,253,.5);border-radius:50%;"></div>
  <div class="shape" style="width:9px;height:9px;top:60%;right:30%;background:rgba(147,197,253,.6);border-radius:50%;"></div>
  <svg class="shape" style="top:28%;left:29%;width:26px;height:26px;opacity:.5;" viewBox="0 0 24 24"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83" stroke="rgba(59,130,246,.5)" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
  <svg class="shape" style="bottom:28%;right:26%;width:22px;height:22px;opacity:.45;" viewBox="0 0 24 24"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83" stroke="rgba(59,130,246,.5)" stroke-width="2" stroke-linecap="round" fill="none"/></svg>

  {{-- Hero content --}}
  <div class="hero-content">

    <div class="hero-badge">
      <i class="ti ti-sparkles" aria-hidden="true"></i>
      Trouvez vos médicaments en un clic
    </div>

    <h1 class="hero-title">
      Votre santé,<br>
      <span class="accent">notre priorité.</span>
    </h1>

    <p class="hero-sub">
      Localisez instantanément les médicaments dont vous avez besoin dans
      les pharmacies les plus proches, y compris celles de garde.
    </p>

    {{-- Search bar --}}
    <div class="search-bar">
      <div class="search-input-wrap">
        <i class="ti ti-search" aria-hidden="true"></i>
        <input type="text" id="searchInput" aria-label="Nom du médicament" maxlength="100" aria-describedby="search-feedback" placeholder="Nom du médicament…"
               autocomplete="off">
      </div>

      <div class="search-divider"></div>

      <button type="button" class="location-btn" id="locationButton" aria-describedby="location-feedback" onclick="useGeolocation()">
        <i class="ti ti-map-pin" aria-hidden="true"></i> Autour de moi
      </button>

      <button type="button" class="btn-search" onclick="doSearch()">
        Rechercher
      </button>
    </div>

    <p id="search-feedback" class="pn-search-feedback" role="status" aria-live="polite"></p>
    <p id="location-feedback" class="pn-search-feedback" role="status">La localisation est facultative ; la recherche fonctionne sans elle.</p>
    {{-- Features --}}
    <div class="features-strip">
      <div class="feature-item">
        <div class="feature-icon blue"><i class="ti ti-map-pin" aria-hidden="true"></i></div>
        <strong>Proximité</strong>
        <p>Résultats triés par distance de votre position actuelle.</p>
      </div>
      <div class="feature-item">
        <div class="feature-icon green"><i class="ti ti-clock" aria-hidden="true"></i></div>
        <strong>Temps Réel</strong>
        <p>Disponibilité des stocks et statut de garde mis à jour.</p>
      </div>
      <div class="feature-item">
        <div class="feature-icon green"><i class="ti ti-shield-check" aria-hidden="true"></i></div>
        <strong>Sécurisé</strong>
        <p>Validation d'ordonnance par des pharmaciens certifiés.</p>
      </div>
    </div>

  </div>
</section>

{{-- ══ RESULTS ══════════════════════════════════════════════════════════ --}}
<section class="results-section" id="resultsSection" aria-busy="false" aria-labelledby="resultsTitle">
  <div style="max-width:1100px;margin:0 auto;">
    <div class="results-header">
      <h2 id="resultsTitle">Résultats</h2>
      <p id="resultsSubtitle"></p>
    </div>
    <div class="results-grid" id="resultsGrid"></div>
  </div>
</section>

{{-- ══ STATS ════════════════════════════════════════════════════════════ --}}
<section class="stats-section">
  <div class="stats-inner">
    <div class="stat-item">
      <div class="stat-num">{{ $stats['pharmacies'] }}<span class="unit">+</span></div>
      <div class="stat-label">Pharmacies partenaires</div>
    </div>
    <div class="stat-item">
      <div class="stat-num">{{ $stats['medicaments'] }}<span class="unit">+</span></div>
      <div class="stat-label">Médicaments référencés</div>
    </div>
    <div class="stat-item">
      <div class="stat-num">{{ $stats['garde'] }}</div>
      <div class="stat-label">Pharmacies de garde</div>
    </div>
  </div>
</section>

{{-- ══ FOOTER ══════════════════════════════════════════════════════════ --}}
<footer class="site-footer">
  &copy; {{ date('Y') }} PharmaNet — Réseau pharmaceutique numérique du Bénin &nbsp;·&nbsp;
  <a href="{{ route('pharmacie.register') }}">Inscrire ma pharmacie</a> &nbsp;·&nbsp;
  <a href="{{ route('login') }}">Espace personnel</a>
</footer>

{{-- ══ CART DRAWER ══════════════════════════════════════════════════════ --}}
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
      La vente en ligne de médicaments est interdite au Bénin.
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

  @include('components.toast')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('components.safe-dom')
<script>
const SEARCH_URL = '{{ route('recherche') }}';

let userLat = null, userLng = null;

/* ── Geolocation ─────────────────────────────────────────────────── */
async function useGeolocation() {
  const button = document.getElementById('locationButton');
  const feedback = document.getElementById('location-feedback');
  button.disabled = true;
  feedback.textContent = 'Localisation en cours…';
  try {
    const position = await fetchPosition();
    userLat = position.coords.latitude;
    userLng = position.coords.longitude;
    feedback.textContent = 'Localisation activée. Les résultats sont triés par distance.';
    if (document.getElementById('searchInput').value.trim().length >= 2) await doSearch();
  } catch {
    feedback.textContent = 'Localisation indisponible ou refusée. Vous pouvez rechercher sans localisation.';
  } finally { button.disabled = false; }
}

/* ── Distance (Haversine) ────────────────────────────────────────── */
function haversine(lat1, lon1, lat2, lon2) {
  const R = 6371;
  const dLat = (lat2 - lat1) * Math.PI / 180;
  const dLon = (lon2 - lon1) * Math.PI / 180;
  const a = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180) * Math.cos(lat2*Math.PI/180) * Math.sin(dLon/2)**2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
}

/* ── Geolocation (promise wrapper) ───────────────────────────────── */
function fetchPosition(timeout = 5000) {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) return reject('unavailable');
    navigator.geolocation.getCurrentPosition(resolve, reject, {
      timeout, maximumAge: 120000, enableHighAccuracy: false
    });
  });
}

/* ── Search ──────────────────────────────────────────────────────── */
let searchSequence = 0;
let pendingSearch;
function searchMessage(message, error = false) {
  const feedback = document.getElementById('search-feedback');
  feedback.textContent = message;
  feedback.dataset.error = String(error);
}
async function doSearch() {
  const sequence = ++searchSequence;
  pendingSearch?.abort();
  const input = document.getElementById('searchInput');
  const query = input.value.trim();
  const button = document.querySelector('.btn-search');
  const section = document.getElementById('resultsSection');
  if (query.length < 2) {
    section.classList.remove('visible');
    section.setAttribute('aria-busy', 'false');
    button.textContent = 'Rechercher';
    button.disabled = false;
    searchMessage('Saisissez au moins deux caractères.');
    return;
  }
  pendingSearch = new AbortController();
  const controller = pendingSearch;
  const timeout = setTimeout(() => controller.abort(), 12000);
  button.textContent = 'Recherche…';
  section.classList.add('visible');
  section.setAttribute('aria-busy', 'true');
  searchMessage('Recherche en cours…');
  try {
    const response = await fetch(`${SEARCH_URL}?q=${encodeURIComponent(query)}`, { signal: controller.signal, headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error('search-unavailable');
    const data = await response.json();
    if (sequence !== searchSequence) return;
    if (!Array.isArray(data.results)) throw new Error('invalid-search-response');
    const results = data.results.map(result => {
      if (userLat !== null && Number.isFinite(result.lat) && Number.isFinite(result.lng)) result.distance = haversine(userLat, userLng, result.lat, result.lng);
      return result;
    });
    if (userLat !== null) results.sort((a, b) => (a.distance ?? Infinity) - (b.distance ?? Infinity));
    renderResults(query, results);
    searchMessage(data.truncated ? '40 résultats affichés au maximum. Précisez le nom pour affiner la recherche.' : `${results.length} résultat${results.length > 1 ? 's' : ''} affiché${results.length > 1 ? 's' : ''}.`);
  } catch (error) {
    if (sequence !== searchSequence) return;
    document.getElementById('resultsTitle').textContent = 'Recherche indisponible';
    document.getElementById('resultsSubtitle').textContent = 'Réessayez dans quelques instants. Votre panier est conservé.';
    document.getElementById('resultsGrid').innerHTML = '<button type="button" class="pn-search-retry" onclick="doSearch()">Réessayer la recherche</button>';
    searchMessage('La recherche n’a pas abouti. Vérifiez la connexion puis réessayez.', true);
  } finally {
    clearTimeout(timeout);
    if (sequence === searchSequence) {
      button.textContent = 'Rechercher';
      button.disabled = false;
      section.setAttribute('aria-busy', 'false');
    }
  }
}

/* ── Render ──────────────────────────────────────────────────────── */
function renderResults(q, results) {
  const section  = document.getElementById('resultsSection');
  const grid     = document.getElementById('resultsGrid');
  const title    = document.getElementById('resultsTitle');
  const subtitle = document.getElementById('resultsSubtitle');

  section.classList.add('visible');
  title.textContent   = `Résultats pour "${q}"`;
  subtitle.textContent = results.length > 0
    ? `${results.length} disponibilité${results.length > 1 ? 's' : ''} trouvée${results.length > 1 ? 's' : ''}${userLat === null ? ' dans les pharmacies' : ' près de chez vous'}`
    : '';

  if (results.length === 0) {
    grid.innerHTML = `<div class="no-results" style="grid-column:1/-1;">
      <i class="ti ti-mood-sad" aria-hidden="true"></i>
      Aucun médicament trouvé pour "<strong>${PNSafe.text(q)}</strong>".<br>
      <span style="font-size:.85rem;">Essayez un autre nom ou vérifiez l'orthographe.</span>
    </div>`;
    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    return;
  }

  grid.innerHTML = results.map(r => buildCard(r)).join('');
  section.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function buildCard(r) {
  r = { ...r, medicament_id: PNSafe.id(r.medicament_id), pharmacie_id: PNSafe.id(r.pharmacie_id), prix: Number.isFinite(Number(r.prix)) ? Number(r.prix) : 0 };
  const prescriptionBadge = r.prescription
    ? `<span class="badge-prescription"><i class="ti ti-alert-circle" aria-hidden="true"></i> Ordonnance</span>` : '';

  const gardeBadge = r.garde
    ? `<span class="badge-garde"><i class="ti ti-moon" aria-hidden="true"></i> De Garde</span>` : '';

  let stockBadge;
  if (!r.disponible) {
    stockBadge = `<span class="badge-rupture"><i class="ti ti-x" aria-hidden="true"></i> Rupture</span>`;
  } else if (r.stock <= 5) {
    stockBadge = `<span class="badge-stock-low"><i class="ti ti-alert-triangle" aria-hidden="true"></i> Stock Limité</span>`;
  } else {
    stockBadge = `<span class="badge-stock-ok"><i class="ti ti-circle-check" aria-hidden="true"></i> En Stock</span>`;
  }

  const logoHtml = r.logo
    ? `<img src="${PNSafe.text(PNSafe.url(r.logo))}" alt="${PNSafe.text(r.pharmacie_nom)}">`
    : `<i class="ti ti-building-store" aria-hidden="true"></i>`;

  let distanceBadge = '';
  if (r.distance != null) {
    const km = r.distance;
    const label = km < 1
      ? `${Math.round(km * 1000)} m`
      : `${km.toFixed(1)} km`;
    distanceBadge = `<span class="badge-distance"><i class="ti ti-map-pin" aria-hidden="true"></i> ${label}</span>`;
  }

  const prix = r.prix > 0
    ? `${Number(r.prix).toLocaleString('fr-FR')} <span>FCFA</span>`
    : `<span style="color:#94a3b8;">Prix non renseigné</span>`;

  const addBtn = r.disponible && r.medicament_id && r.pharmacie_id
    ? `<button class="btn-ajouter" data-add-med="${r.medicament_id}" data-pharmacie="${r.pharmacie_id}" data-med-name="${PNSafe.text(r.medicament_nom)}" data-pharm-name="${PNSafe.text(r.pharmacie_nom)}" data-prix="${r.prix}"><i class="ti ti-calendar-check" aria-hidden="true"></i> Réserver</button>`
    : `<button class="btn-ajouter" disabled><i class="ti ti-x" aria-hidden="true"></i> Indisponible</button>`;

  const mapsQuery = encodeURIComponent(r.pharmacie_nom + ' ' + r.adresse);
  const itineraireHref = `https://maps.google.com/?q=${mapsQuery}`;

  return `
  <div class="result-card">
    <div class="card-med">
      <div>
        <h3 class="card-med-name">${PNSafe.text(r.medicament_nom)}</h3>
        ${r.categorie ? `<p class="card-med-cat">${PNSafe.text(r.categorie)}</p>` : ''}
      </div>
      ${prescriptionBadge}
    </div>

    <div class="card-pharmacy">
      <div class="pharmacy-info">
        <div class="pharmacy-logo">${logoHtml}</div>
        <div>
          <div class="pharmacy-name">${PNSafe.text(r.pharmacie_nom)}</div>
          <div class="pharmacy-addr">
            <i class="ti ti-map-pin" style="font-size:.75rem;" aria-hidden="true"></i>
            ${PNSafe.text(r.adresse || 'Adresse non renseignée')}
          </div>
        </div>
      </div>
      <div style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;">
        ${gardeBadge}${distanceBadge}
      </div>
    </div>

    ${r.telephone ? `<div class="card-meta"><i class="ti ti-phone" aria-hidden="true"></i> ${PNSafe.text(r.telephone)}</div>` : ''}

    <div class="card-footer-row">
      ${stockBadge}
      <div class="card-price">${prix}</div>
    </div>

    <div class="card-footer-row">
      <div class="card-actions">
        <a href="${itineraireHref}" target="_blank" class="btn-itineraire">
          <i class="ti ti-map-pin" aria-hidden="true"></i> Itinéraire
        </a>
        ${addBtn}
      </div>
    </div>
  </div>`;
}

/* ── Search on Enter in navbar link ─────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  const input = document.getElementById('searchInput');
  input.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); doSearch(); } });
  input.addEventListener('input', () => { searchSequence++; pendingSearch?.abort(); document.querySelector('.btn-search').textContent = 'Rechercher'; document.getElementById('resultsSection').classList.remove('visible'); document.getElementById('resultsSection').setAttribute('aria-busy', 'false'); searchMessage('Appuyez sur Entrée ou Rechercher pour lancer la recherche.'); });
  renderCartUI();
  document.getElementById('resultsGrid').addEventListener('click', event => {
    const button = event.target.closest('[data-add-med]');
    if (!button) return;
    addToCart(PNSafe.id(button.dataset.addMed), PNSafe.id(button.dataset.pharmacie), button.dataset.medName, button.dataset.pharmName, Number(button.dataset.prix));
  });
});

/* ══ CART ═══════════════════════════════════════════════════════════ */
const CART_KEY = 'pharmanet_cart';
for (const id of ['checkout-prescription', 'checkout-comment']) document.getElementById(id)?.addEventListener('change', () => { const cart = getCart(); if (cart) saveCart(cart); });

function getCart() {
  try {
    const cart = JSON.parse(localStorage.getItem(CART_KEY));
    if (!cart || !PNSafe.id(cart.pharmacie_id) || !Array.isArray(cart.items)) return null;
    return {
      request_token: typeof cart.request_token === 'string' ? cart.request_token : null,
      pharmacie_id: PNSafe.id(cart.pharmacie_id), pharmacie_nom: String(cart.pharmacie_nom ?? '').slice(0, 255),
      items: cart.items.filter(item => item && PNSafe.id(item.id)).map(item => ({
        id: PNSafe.id(item.id), nom: String(item.nom ?? '').slice(0, 255),
        quantite: Math.max(1, Math.min(10, Math.trunc(Number(item.quantite) || 1))),
        prix: Number.isFinite(Number(item.prix)) && Number(item.prix) >= 0 ? Number(item.prix) : 0,
      })),
    };
  } catch { return null; }
}
function saveCart(cart) {
  delete cart.request_token;
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
}
function clearCart() {
  localStorage.removeItem(CART_KEY);
}

/* Ouvrir / fermer le tiroir */
function toggleCart() {
  const drawer  = document.getElementById('cartDrawer');
  const overlay = document.getElementById('cartOverlay');
  const isOpen  = drawer.classList.contains('open');
  drawer.classList.toggle('open', !isOpen);
  overlay.classList.toggle('open', !isOpen);
  document.body.style.overflow = isOpen ? '' : 'hidden';
}

/* Ajouter un article */
function addToCart(medId, pharmId, medNom, pharmNom, prix) {
  let cart = getCart();

  // Changement de pharmacie ?
  if (cart && cart.pharmacie_id !== pharmId && cart.items.length > 0) {
    if (!confirm(`Vous avez déjà des articles de "${cart.pharmacie_nom}".\nVider la réservation en cours et changer de pharmacie ?`)) return;
    cart = null;
  }

  if (!cart) {
    cart = { pharmacie_id: pharmId, pharmacie_nom: pharmNom, items: [] };
  }

  const existing = cart.items.find(i => i.id === medId);
  if (existing) {
    existing.quantite = Math.min(existing.quantite + 1, 10);
  } else {
    cart.items.push({ id: medId, nom: medNom, quantite: 1, prix: parseFloat(prix) || 0 });
  }

  saveCart(cart);
  renderCartUI();

  // Ouvrir le tiroir
  document.getElementById('cartDrawer').classList.add('open');
  document.getElementById('cartOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}

/* Modifier la quantité */
function updateQty(medId, delta) {
  const cart = getCart();
  if (!cart) return;
  const item = cart.items.find(i => i.id === medId);
  if (!item) return;
  item.quantite = Math.max(1, Math.min(10, item.quantite + delta));
  saveCart(cart);
  renderCartUI();
}

/* Supprimer un article */
function removeItem(medId) {
  const cart = getCart();
  if (!cart) return;
  cart.items = cart.items.filter(i => i.id !== medId);
  if (cart.items.length === 0) { clearCart(); renderCartUI(); return; }
  saveCart(cart);
  renderCartUI();
}

/* Mettre à jour l'UI */
function renderCartUI() {
  const cart      = getCart();
  const badge     = document.getElementById('cartBadge');
  const body      = document.getElementById('cartBody');
  const footer    = document.getElementById('cartFooter');
  const pharmBar  = document.getElementById('cartPharmacieBar');
  const pharmName = document.getElementById('cartPharmacieName');
  const total     = document.getElementById('cartTotal');

  const count = cart ? cart.items.reduce((s, i) => s + i.quantite, 0) : 0;

  /* Badge */
  badge.textContent = count;
  badge.style.display = count > 0 ? 'flex' : 'none';

  if (!cart || cart.items.length === 0) {
    pharmBar.style.display = 'none';
    footer.style.display   = 'none';
    body.innerHTML = `<div class="cart-empty">
      <i class="ti ti-calendar-off" aria-hidden="true"></i>
      <p>Votre réservation est vide.<br>Recherchez un médicament et cliquez sur <strong>Réserver</strong>.</p>
    </div>`;
    return;
  }

  /* Pharmacie */
  pharmBar.style.display = 'flex';
  pharmName.textContent  = cart.pharmacie_nom;
  footer.style.display   = 'block';

  /* Articles */
  body.innerHTML = cart.items.map(item => {
    const sousTotal = (item.prix * item.quantite).toLocaleString('fr-FR');
    const prixUnit  = item.prix > 0 ? `${Number(item.prix).toLocaleString('fr-FR')} FCFA × ${item.quantite}` : 'Prix à confirmer';
    return `<div class="cart-item">
      <div class="cart-item-info">
        <div class="cart-item-name">${PNSafe.text(item.nom)}</div>
        <div class="cart-item-prix">${prixUnit}</div>
      </div>
      <div class="qty-ctrl">
        <button class="qty-btn" aria-label="Diminuer la quantité de ${PNSafe.text(item.nom)}" onclick="updateQty(${item.id}, -1)">−</button>
        <span class="qty-val">${item.quantite}</span>
        <button class="qty-btn" aria-label="Augmenter la quantité de ${PNSafe.text(item.nom)}" onclick="updateQty(${item.id}, +1)">+</button>
      </div>
      <div class="cart-item-total">${sousTotal} FCFA</div>
      <button class="cart-remove" onclick="removeItem(${item.id})" title="Retirer" aria-label="Retirer ${PNSafe.text(item.nom)}" aria-label="Retirer">
        <i class="ti ti-trash" style="font-size:.9rem;" aria-hidden="true"></i>
      </button>
    </div>`;
  }).join('');

  /* Total */
  const totalVal = cart.items.reduce((s, i) => s + (i.prix * i.quantite), 0);
  total.textContent = totalVal > 0
    ? `${totalVal.toLocaleString('fr-FR')} FCFA`
    : 'À confirmer en pharmacie';
}

/* Soumettre la réservation */
async function submitReservation() {
  const cart = getCart();
  if (!cart || cart.items.length === 0) return;

  const form = document.getElementById('reservationForm');
  if (!form) {
    window.location.href = '{{ route("login") }}';
    return;
  }

  document.getElementById('formPharmacieId').value = cart.pharmacie_id;

  const container = document.getElementById('formMedicaments');
  container.innerHTML = cart.items.map((item, idx) => `
    <input type="hidden" name="medicaments[${idx}][id]"       value="${item.id}">
    <input type="hidden" name="medicaments[${idx}][quantite]" value="${item.quantite}">
  `).join('');

  const button = document.getElementById('reserve-button');
  if (button.disabled) return;
  button.disabled = true;
  const errorBox = document.getElementById('checkout-error');
  errorBox.textContent = '';
  button.textContent = 'Réservation en cours…';
  cart.request_token ||= crypto.randomUUID();
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
  const body = new FormData(form);
  body.set('request_token', cart.request_token);
  try {
    const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body });
    if (response.status >= 500) throw new Error('La réservation est momentanément indisponible. Votre panier est conservé.');
    const data = await response.json();
    if (!response.ok) throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Réservation indisponible. Réessayez.'));
    clearCart();
    window.location.assign(data.redirect);
  } catch (error) {
    errorBox.textContent = error instanceof TypeError || error instanceof SyntaxError ? 'Connexion interrompue ou session expirée. Votre panier est conservé.' : error.message;
    errorBox.focus();
    button.disabled = false;
    button.textContent = 'Confirmer la réservation';
  }
}
</script>
</body>
</html>
