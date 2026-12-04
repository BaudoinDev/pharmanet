<!DOCTYPE html>
<html lang="fr">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PharmaNet — Votre espace santé</title>
    <link rel="icon" href="{{ asset('pharmanet-icon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('components.ui-assets')
  </head>
  <body class="font-sans antialiased">
    <div class="pn-auth-utility">
      <a href="{{ route('home') }}" class="pn-brand-link" aria-label="PharmaNet, accueil">@include('components.brand')</a>
      <main class="pn-auth-utility-card" id="main-content">
        <h1 class="text-xl font-semibold mb-4">Votre espace santé</h1>
        {{ $slot }}
      </main>
      <a href="{{ route('login') }}" class="text-sm underline">Retour à la connexion</a>
    </div>
  </body>
</html>
